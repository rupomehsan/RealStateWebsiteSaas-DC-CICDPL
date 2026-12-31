<?php

namespace Modules\Management\InventoryManagement\Stock\Controller;

use App\Http\Controllers\Controller as BaseController;
use App\Support\Accounts\Books;
use App\Support\Pager;
use App\Support\Stock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Management\InventoryManagement\ProductPurchaseOrder\Database\Models\Model as Purchase;
use Modules\Management\InventoryManagement\ProductPurchaseOrder\Database\Models\ProductPurchaseOrderProductModel as Line;
use Modules\Management\InventoryManagement\ProductSupplier\Database\Models\Model as Supplier;
use Modules\Management\ProductManagement\Product\Database\Models\Model as Product;
use Modules\Management\ProductManagement\Product\Database\Models\VariantModel as Variant;

/** Buying goods: a list of products and sizes with their cost; "received" puts them into the stock, once */
class PurchaseController extends BaseController
{
    public function index(Request $request)
    {
        $data = $request->validate(['q' => 'nullable|string|max:100', 'state' => 'nullable|in:pending,received,cancelled', 'page' => 'nullable|integer|min:1']);
        $q    = trim((string) ($data['q'] ?? ''));
        $page = Purchase::query()
            ->when($data['state'] ?? null, fn ($w, $state) => $w->where('order_status', $state))
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('code', 'like', "%$q%")->orWhere('reference', 'like', "%$q%")->orWhereIn('product_supplier_id', Supplier::where('name', 'like', "%$q%")->select('id'))))
            ->latest('id')->paginate(Pager::size($request));
        $names  = Supplier::withTrashed()->whereIn('id', $page->pluck('product_supplier_id')->filter())->pluck('name', 'id');
        $left   = $this->unpaid($page->pluck('product_supplier_id')->map(fn ($id) => (int) $id)->unique()->all());
        $pieces = Line::whereIn('product_purchase_order_id', $page->pluck('id'))->selectRaw('product_purchase_order_id as id, SUM(qty) as n')->groupBy('product_purchase_order_id')->pluck('n', 'id');

        return $this->ok([
            'items' => $page->getCollection()->map(fn ($p) => ['id' => $p->id, 'code' => $p->code, 'date' => (string) $p->date, 'supplier' => $names[$p->product_supplier_id] ?? null, 'reference' => $p->reference,
                'state' => $p->order_status, 'left' => $left[$p->id] ?? $this->leftAtFirst($p), 'pieces' => (int) ($pieces[$p->id] ?? 0), 'total' => (float) $p->total]),
            ...Pager::info($page),
            'suppliers' => Supplier::active()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function show(int $id)
    {
        return $this->ok($this->one(Purchase::findOrFail($id)));
    }

    /** Products and sizes to choose from; an exact SKU or barcode comes first */
    public function items(Request $request)
    {
        $q    = trim((string) $request->validate(['q' => 'required|string|max:100'])['q']);
        $like = '%' . addcslashes($q, '%_\\') . '%';
        $same = fn ($row) => strcasecmp($q, (string) $row->sku) === 0 || strcasecmp($q, (string) $row->code) === 0;
        $rows = Product::active()->with(['variants' => fn ($v) => $v->active()])
            ->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('sku', 'like', $like)->orWhere('code', 'like', $like)->orWhereHas('variants', fn ($v) => $v->where('sku', 'like', $like)->orWhere('code', 'like', $like)))
            ->latest('id')->limit(12)->get()
            ->map(fn ($p) => ['id' => $p->id, 'name' => $p->name, 'image' => $p->images()[0] ?? null, 'stock' => $p->quantity, 'cost' => $p->last_purchase_price ?? $p->avg_cost_price,
                'price' => $p->priceFrom(), 'exact' => $same($p) || $p->variants->contains($same),
                'variants' => $p->has_variant ? $p->variants->map(fn ($v) => ['id' => $v->id, 'name' => $v->label(), 'stock' => $v->quantity, 'cost' => $v->cost, 'price' => $v->finalPrice($p), 'exact' => $same($v)])->values() : []]);

        return $this->ok($rows->sortByDesc('exact')->values()->all());
    }

    public function store(Request $request)
    {
        return $this->ok($this->one($this->save(new Purchase(), $request)), 201);
    }

    public function update(Request $request, int $id)
    {
        return $this->ok($this->one($this->save($this->open($id), $request)));
    }

    public function receive(int $id)
    {
        return $this->ok($this->one(DB::transaction(function () use ($id) {
            $purchase = Purchase::whereKey($id)->lockForUpdate()->firstOrFail();
            $this->mustBeOpen($purchase);
            foreach (Line::where('product_purchase_order_id', $id)->orderBy('product_id')->orderBy('variant_id')->get() as $line) {
                Stock::receive((int) $line->product_id, $line->variant_id ? (int) $line->variant_id : null, (int) $line->qty, (float) $line->purchase_price, ['purchase_id' => $id]);
            }
            $purchase->update(['order_status' => 'received', 'received_at' => now()]);

            return $purchase;
        })));
    }

    public function cancel(int $id)
    {
        $purchase = $this->open($id);
        $purchase->update(['order_status' => 'cancelled']);

        return $this->ok($this->one($purchase));
    }

    /* ───────────── helpers ───────────── */

    private function leftAtFirst(Purchase $p): float
    {
        return $p->order_status === 'cancelled' || $p->payment_status === 'paid' ? 0.0 : round($p->total - (float) $p->paid_amount, 2);
    }

    /** With the books open, later payments to a supplier settle the oldest purchases first. @return array<int, float> purchase id => still to pay */
    private function unpaid(array $suppliers): array
    {
        if (!Books::book()) {
            return [];
        }
        $left = [];
        foreach ($suppliers as $id) {
            $due = -Books::balance('supplier_due', "supplier:$id");
            foreach (Purchase::where('order_status', 'received')->whereRaw('COALESCE(product_supplier_id, 0) = ?', [$id])->latest('received_at')->latest('id')->get() as $p) {
                $left[$p->id] = max(0, min($due, $this->leftAtFirst($p)));
                $due -= $left[$p->id];
            }
        }

        return $left;
    }

    private function save(Purchase $purchase, Request $request): Purchase
    {
        $data = $request->validate([
            'date'               => 'required|date_format:Y-m-d',
            'supplier_id'        => ['nullable', tenant_exists('product_suppliers')],
            'reference'          => 'nullable|string|max:255',
            'note'               => 'nullable|string|max:1000',
            'paid'               => 'nullable|boolean',
            'paid_amount'        => 'nullable|numeric|min:0|max:9999999999',
            'paid_from'          => ['nullable', \Illuminate\Validation\Rule::in(\App\Support\Accounts\Chart::MONEY)],
            'discount'           => 'nullable|numeric|min:0|max:9999999999',
            'extra'              => 'nullable|numeric|min:0|max:9999999999',
            'lines'              => 'required|array|min:1|max:500',
            'lines.*.product_id' => 'required|integer',
            'lines.*.variant_id' => 'nullable|integer',
            'lines.*.quantity'   => 'required|integer|min:1|max:1000000',
            'lines.*.cost'       => 'required|numeric|min:0|max:9999999999',
        ]);
        $products = Product::whereIn('id', array_column($data['lines'], 'product_id'))->get()->keyBy('id');
        $variants = Variant::whereIn('id', array_filter(array_column($data['lines'], 'variant_id')))->get()->keyBy('id');

        $lines = collect($data['lines'])->map(function ($line) use ($products, $variants) {
            $product = $products->get($line['product_id']);
            $variant = empty($line['variant_id']) ? null : $variants->get($line['variant_id']);
            if (!$product || ($product->has_variant ? $variant?->product_id !== $product->id : !empty($line['variant_id']))) {
                throw ValidationException::withMessages(['lines' => ($product->name ?? 'A product') . ': choose the size or colour again.']);
            }

            return ['product_id' => $product->id, 'variant_id' => $variant?->id, 'product_name' => $product->name . ($variant ? ' (' . $variant->label() . ')' : ''), 'qty' => (int) $line['quantity'], 'purchase_price' => (float) $line['cost'], 'product_price' => (float) $line['cost']];
        });

        return DB::transaction(function () use ($purchase, $data, $lines) {
            if ($purchase->exists) {
                $this->mustBeOpen(Purchase::whereKey($purchase->id)->lockForUpdate()->first());
            }
            $subtotal = round($lines->sum(fn ($l) => $l['qty'] * $l['purchase_price']), 2);
            $discount = min($subtotal, (float) ($data['discount'] ?? 0));
            $extra    = (float) ($data['extra'] ?? 0);
            $total    = round($subtotal - $discount + $extra, 2);
            $paid     = min($total, round((float) ($data['paid_amount'] ?? (!empty($data['paid']) ? $total : 0)), 2));
            // the day of the payment stays when only the goods are changed
            $paid_at  = $paid > 0 ? ((float) $purchase->paid_amount === $paid ? $purchase->paid_at : null) ?? now() : ($purchase->paid_at ?: null);
            $purchase->fill([
                'paid_amount' => $paid, 'paid_from' => $data['paid_from'] ?? 'cash', 'paid_at' => $paid_at,
                'date' => $data['date'], 'product_supplier_id' => $data['supplier_id'] ?? null, 'reference' => $data['reference'] ?? null, 'note' => $data['note'] ?? null,
                'payment_status' => $paid <= 0 ? 'due' : ($paid >= $total ? 'paid' : 'partial'), 'order_status' => 'pending', 'subtotal' => $subtotal,
                'discount_amount' => $discount, 'calculated_discount_amount' => $discount, 'other_charge_amount' => $extra, 'total' => $total,
            ])->save();
            $purchase->code ?: $purchase->update(['code' => 'PO-' . now('Asia/Dhaka')->format('ymd') . '-' . $purchase->id]);
            Line::where('product_purchase_order_id', $purchase->id)->delete();
            $lines->each(fn ($line) => Line::create($line + ['product_purchase_order_id' => $purchase->id, 'product_supplier_id' => $purchase->product_supplier_id]));

            return $purchase;
        });
    }

    private function open(int $id): Purchase
    {
        return tap(Purchase::findOrFail($id), fn ($purchase) => $this->mustBeOpen($purchase));
    }

    private function mustBeOpen(Purchase $purchase): void
    {
        if ($purchase->order_status !== 'pending') {
            throw ValidationException::withMessages(['state' => $purchase->order_status === 'received' ? 'These goods are already in the stock.' : 'This purchase was cancelled.']);
        }
    }

    private function one(Purchase $purchase): array
    {
        $lines    = Line::where('product_purchase_order_id', $purchase->id)->orderBy('id')->get();
        $supplier = Supplier::withTrashed()->find($purchase->product_supplier_id);

        return [
            'id' => $purchase->id, 'code' => $purchase->code, 'date' => (string) $purchase->date, 'state' => $purchase->order_status, 'received_at' => $purchase->received_at ? \Illuminate\Support\Carbon::parse($purchase->received_at)->toIso8601String() : null,
            'supplier_id' => $purchase->product_supplier_id, 'supplier' => $supplier?->name, 'reference' => $purchase->reference, 'note' => $purchase->note, 'paid' => $purchase->payment_status === 'paid',
            'paid_amount' => (float) ($purchase->paid_amount ?? ($purchase->payment_status === 'paid' ? $purchase->total : 0)), 'paid_from' => $purchase->paid_from ?? 'cash',
            'subtotal' => (float) $purchase->subtotal, 'discount' => (float) $purchase->discount_amount, 'extra' => (float) $purchase->other_charge_amount, 'total' => (float) $purchase->total,
            'lines' => $lines->map(fn ($l) => ['product_id' => $l->product_id, 'variant_id' => $l->variant_id, 'name' => $l->product_name, 'quantity' => (int) $l->qty, 'cost' => (float) $l->purchase_price]),
        ];
    }

    private function ok(array $data, int $status = 200)
    {
        return response()->json(['status' => 'success', 'data' => $data], $status);
    }
}
