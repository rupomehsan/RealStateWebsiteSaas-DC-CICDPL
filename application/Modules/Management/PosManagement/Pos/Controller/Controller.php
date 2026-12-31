<?php

namespace Modules\Management\PosManagement\Pos\Controller;

use App\Http\Controllers\Controller as BaseController;
use App\Support\PosService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Modules\Management\OrderManagement\Order\Database\Models\Model as Order;
use Modules\Management\OrderManagement\Order\Database\Models\OrderPaymentModel as Payment;
use Modules\Management\PosManagement\Pos\Database\Models\PosSessionModel as Session;
use Modules\Management\ProductManagement\Product\Database\Models\Model as Product;
use Modules\Management\ProductManagement\ProductCategory\Database\Models\Model as Category;
use Modules\Management\SettingManagement\WebsiteSettings\Database\Models\Model as SettingTitle;
use Modules\Management\UserManagement\User\Database\Models\Model as User;
use Modules\Management\WebsiteManagement\Outlet\Database\Models\Model as Outlet;

/** The counter of the shop (admin panel → POS) */
class Controller extends BaseController
{
    public function start()
    {
        $session = PosService::session(auth('api')->id());

        return $this->ok([
            'session'    => $session ? $session->only(['id', 'opening_cash', 'opened_at', 'outlet_id']) + PosService::summary($session) : null,
            'categories' => Category::active()->orderBy('display_order')->orderBy('id')->get(['id', 'category_name', 'parent_category_id'])->makeHidden('parent_category_name'),
            'outlets'    => Outlet::active()->whereNotNull('title')->get(['id', 'title']),
            'methods'    => PosService::METHODS,
            'shop'       => $this->shop(),
        ]);
    }

    public function open(Request $request)
    {
        $data = $request->validate(['opening_cash' => 'required|numeric|min:0|max:9999999', 'outlet_id' => ['nullable', tenant_exists('outlets')]]);
        if (!PosService::session(auth('api')->id())) {
            Session::create($data + ['user_id' => auth('api')->id(), 'opened_at' => now()]);
        }

        return $this->start();
    }

    public function close(Request $request)
    {
        $data    = $request->validate(['closing_cash' => 'required|numeric|min:0|max:99999999', 'note' => 'nullable|string|max:500']);
        $session = $this->session();
        $summary = PosService::summary($session);
        $session->update($data + ['expected_cash' => $summary['expected_cash'], 'closed_at' => now()]);

        return $this->ok($summary + ['closing_cash' => (float) $data['closing_cash'], 'difference' => round($data['closing_cash'] - $summary['expected_cash'], 2)]);
    }

    /** Name, SKU or code; a scanned barcode is an exact SKU or code and comes first */
    public function products(Request $request)
    {
        $data  = $request->validate(['q' => 'nullable|string|max:100', 'category_id' => 'nullable|integer', 'page' => 'nullable|integer|min:1']);
        $q     = trim((string) ($data['q'] ?? ''));
        $query = Product::active()->with(['attributeOptions.attribute', 'variants' => fn ($v) => $v->active()]);

        if (!empty($data['category_id'])) {
            $query->whereIn('category_id', $this->withSubcategories((int) $data['category_id']));
        }
        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $query->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('sku', 'like', $like)->orWhere('code', 'like', $like)
                    ->orWhereHas('variants', fn ($v) => $v->active()->where(fn ($x) => $x->where('sku', 'like', $like)->orWhere('code', 'like', $like))))
                ->orderByRaw('CASE WHEN sku = ? OR code = ? OR id IN (SELECT product_id FROM product_combinations WHERE deleted_at IS NULL AND tenant_id = ? AND (sku = ? OR code = ?)) THEN 0 ELSE 1 END', [$q, $q, tenancy()->id(), $q, $q]);
        }
        $page = $query->latest('id')->paginate(40);

        return $this->ok([
            'more'  => $page->hasMorePages(),
            'items' => $page->getCollection()->map(fn (Product $p) => [
                'id' => $p->id, 'name' => $p->name, 'sku' => $p->sku, 'price' => $p->priceFrom(), 'price_to' => $p->has_variant ? (float) $p->price_to : null, 'old' => !$p->has_variant && $p->regular_price > $p->finalPrice() ? (float) $p->regular_price : null,
                'stock' => $p->quantity, 'image' => $p->images()[0] ?? null, 'exact' => $q !== '' && (strcasecmp($q, (string) $p->sku) === 0 || strcasecmp($q, (string) $p->code) === 0),
                'variants' => $p->has_variant ? $p->variants->map(fn ($v) => $v->forSale($p))->values() : [],
                // a scanned label of one size and colour
                'scanned' => $q === '' || !$p->has_variant ? null : $p->variants->first(fn ($v) => strcasecmp($q, (string) $v->sku) === 0 || strcasecmp($q, (string) $v->code) === 0)?->id,
                'options' => $p->attributeOptions->filter(fn ($o) => $o->attribute)->groupBy(fn ($o) => $o->attribute->name)
                    ->map(fn ($list, $name) => ['name' => $name, 'values' => $list->map(fn ($o) => ['value' => $o->option_value, 'color' => $o->color_code])->values()])->values(),
            ])->values(),
        ]);
    }

    /** People who bought before, in the shop or online */
    public function customers(Request $request)
    {
        $q = trim((string) $request->validate(['q' => 'required|string|min:3|max:50'])['q']);
        $like = '%' . addcslashes($q, '%_\\') . '%';

        return $this->ok(Order::whereNotNull('customer_phone')->where('customer_phone', '!=', '')
            ->where(fn ($w) => $w->where('customer_phone', 'like', $like)->orWhere('customer_name', 'like', $like))
            ->latest('id')->limit(60)->get(['customer_name', 'customer_phone'])->unique('customer_phone')->take(6)->values());
    }

    public function sell(Request $request)
    {
        $data = $request->validate([
            'token'              => 'required|uuid',
            'items'              => 'required|array|min:1|max:200',
            'items.*.product_id' => 'required|integer',
            'items.*.quantity'   => 'required|integer|min:1|max:10000',
            'items.*.options'    => 'nullable|array|max:20',
            'items.*.options.*'  => 'string|max:100',
            'discount_type'      => 'nullable|in:flat,percent',
            'discount'           => 'nullable|numeric|min:0',
            'vat_percent'        => 'nullable|numeric|min:0|max:100',
            'customer_name'      => 'nullable|string|max:255',
            'customer_phone'     => 'nullable|string|max:20',
            'note'               => 'nullable|string|max:500',
            'payments'           => 'nullable|array|max:5',
            'payments.*.method'  => ['required', Rule::in(PosService::METHODS)],
            'payments.*.amount'  => 'required|numeric|min:0|max:99999999',
            'payments.*.trx'     => 'nullable|string|max:100',
        ]);

        return $this->ok($this->sale(PosService::sell($data, $this->session())), 201);
    }

    public function receipt(int $id)
    {
        return $this->ok($this->sale($this->find($id)));
    }

    public function payDue(Request $request, int $id)
    {
        $data = $request->validate(['method' => ['required', Rule::in(PosService::METHODS)], 'amount' => 'required|numeric|min:1', 'trx' => 'nullable|string|max:100']);

        return $this->ok($this->sale(PosService::payDue($this->find($id), $data['method'], (float) $data['amount'], $this->session(), $data['trx'] ?? null)));
    }

    public function takeBack(Request $request, int $id)
    {
        $data = $request->validate(['method' => ['required', Rule::in(PosService::METHODS)]]);

        return $this->ok($this->sale(PosService::takeBack($this->find($id), $data['method'], $this->session())));
    }

    /** Counter sales of one day (Bangladesh time) with what they add up to */
    public function sales(Request $request)
    {
        $data = $request->validate(['date' => 'nullable|date_format:Y-m-d', 'q' => 'nullable|string|max:50']);
        $day  = Carbon::parse($data['date'] ?? now(PosService::TIMEZONE)->toDateString(), PosService::TIMEZONE);
        $q    = trim((string) ($data['q'] ?? ''));

        $orders = Order::where('source', 'pos')->with('order_items')
            // a number or a phone is looked for on every day
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('order_number', 'like', "%$q%")->orWhere('customer_phone', 'like', "%$q%")->orWhere('customer_name', 'like', "%$q%")),
                fn ($w) => $w->whereBetween('created_at', [$day->copy()->utc(), $day->copy()->endOfDay()->utc()]))
            ->latest('id')->limit(300)->get();
        $paid  = Payment::whereIn('order_id', $orders->pluck('id'))->selectRaw('order_id, SUM(amount) as total')->groupBy('order_id')->pluck('total', 'order_id');
        $back  = \App\Support\SaleReturns::sums($orders->pluck('id')->all());
        $due   = fn ($o) => $o->order_status === 'returned' && !isset($back[$o->id]) ? 0 : max(0, round($o->total_amount - (float) ($back[$o->id] ?? 0) - (float) ($paid[$o->id] ?? 0), 2));
        $names = User::whereIn('id', $orders->pluck('creator')->filter()->unique())->pluck('name', 'id');
        $good  = $orders->where('order_status', '!=', 'returned');

        return $this->ok([
            'date'  => $day->toDateString(),
            'sales' => $orders->map(fn ($o) => [
                'id' => $o->id, 'number' => $o->order_number, 'time' => $o->created_at->toIso8601String(), 'customer' => $o->customer_name, 'phone' => $o->customer_phone,
                'items' => (int) $o->order_items->sum('quantity'), 'total' => $o->total_amount, 'method' => $o->payment_method, 'returned' => $o->order_status === 'returned',
                'due' => $due($o), 'back' => (float) ($back[$o->id] ?? 0), 'by' => $names[$o->creator] ?? null,
            ])->values(),
            'total' => round($good->sum('total_amount') - $good->sum(fn ($o) => (float) ($back[$o->id] ?? 0)), 2),
            'count' => $good->count(),
            'due'   => round($good->sum($due), 2),
        ]);
    }

    /* ───────────── helpers ───────────── */

    private function session(): Session
    {
        return PosService::session(auth('api')->id()) ?? abort(response()->json(['status' => 'error', 'message' => __('আগে ক্যাশ খুলুন।')], 409));
    }

    private function find(int $id): Order
    {
        return Order::where('source', 'pos')->findOrFail($id);
    }

    /** All a receipt shows */
    private function sale(Order $order): array
    {
        $order    = $order->fresh('order_items');
        $payments = Payment::where('order_id', $order->id)->orderBy('id')->get();
        $cash     = $payments->firstWhere('payment_through', 'cash');

        return [
            'id' => $order->id, 'number' => $order->order_number, 'time' => $order->created_at->toIso8601String(),
            'customer' => $order->customer_name, 'phone' => $order->customer_phone, 'note' => $order->special_notes,
            'items' => $order->order_items->map(fn ($i) => ['name' => $i->product_name, 'quantity' => $i->quantity, 'price' => $i->unit_price, 'total' => $i->total_price, 'options' => $i->selected_attributes ?: null]),
            'subtotal' => $order->subtotal, 'discount' => $order->discount_amount, 'vat' => (float) $order->vat, 'round_off' => (float) $order->round_off, 'total' => $order->total_amount,
            'payments' => $payments->map(fn ($p) => ['method' => $p->payment_through, 'amount' => (float) $p->amount, 'trx' => $p->tran_id]),
            'change' => $cash && $cash->amount > 0 ? round($cash->store_amount - $cash->amount, 2) : 0,
            'due' => PosService::due($order), 'returned' => $order->order_status === 'returned',
            'by' => User::whereKey($order->creator)->value('name'),
            'outlet' => $order->outlet_id ? Outlet::whereKey($order->outlet_id)->first(['title', 'address', 'contact_number_1']) : null,
        ];
    }

    private function shop(): array
    {
        $values = SettingTitle::whereIn('title', ['site_name', 'address', 'phone_number', 'phone_numbers'])->with('setting_values')->get()
            ->groupBy('title')->map(fn ($rows) => $rows->flatMap(fn ($row) => $row->setting_values->pluck('value'))->first(fn ($v) => trim((string) $v) !== ''));

        return ['name' => $values['site_name'] ?? tenant()?->name, 'address' => $values['address'] ?? null, 'phone' => $values['phone_number'] ?? $values['phone_numbers'] ?? null];
    }

    private function withSubcategories(int $id): array
    {
        $parents = Category::active()->pluck('parent_category_id', 'id');
        for ($ids = [$id], $i = 0; $i < count($ids); $i++) {
            $ids = array_values(array_unique([...$ids, ...$parents->filter(fn ($parent) => (int) $parent === $ids[$i])->keys()->all()]));
        }

        return $ids;
    }

    private function ok(mixed $data, int $status = 200)
    {
        return response()->json(['status' => 'success', 'data' => $data], $status);
    }
}
