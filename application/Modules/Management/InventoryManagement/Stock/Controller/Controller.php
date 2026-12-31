<?php

namespace Modules\Management\InventoryManagement\Stock\Controller;

use App\Http\Controllers\Controller as BaseController;
use App\Support\Pager;
use App\Support\Stock;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Modules\Management\InventoryManagement\Stock\Database\Models\MovementModel as Movement;
use Modules\Management\OrderManagement\Order\Database\Models\Model as Order;
use Modules\Management\OrderManagement\SaleReturn\Database\Models\ItemModel as ReturnItem;
use Modules\Management\OrderManagement\SaleReturn\Database\Models\Model as SaleReturn;
use Modules\Management\OrderManagement\Order\Database\Models\OrderItemModel as Item;
use Modules\Management\ProductManagement\Product\Database\Models\Model as Product;
use Modules\Management\ProductManagement\Product\Database\Models\VariantModel as Variant;
use Modules\Management\UserManagement\User\Database\Models\Model as User;

/** What is in the shop, how it got there and what it earned (admin panel → Inventory & stock) */
class Controller extends BaseController
{
    private const TIMEZONE = 'Asia/Dhaka';
    /** A product without a limit of its own counts as running low from here */
    private const LOW = 5;

    public function stock(Request $request)
    {
        $data  = $request->validate(['q' => 'nullable|string|max:100', 'show' => 'nullable|in:all,low,out', 'page' => 'nullable|integer|min:1']);
        $q     = trim((string) ($data['q'] ?? ''));
        $show  = $data['show'] ?? 'all';
        $limit = 'COALESCE(NULLIF(products.low_stock, 0), ' . self::LOW . ')';

        $query = Product::active()->with(['variants' => fn ($v) => $v->active()]);
        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $query->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('sku', 'like', $like)->orWhere('code', 'like', $like)
                ->orWhereHas('variants', fn ($v) => $v->where('sku', 'like', $like)->orWhere('code', 'like', $like)));
        }
        if ($show !== 'all') {
            // a product is also shown when only one of its sizes runs out
            $test = $show === 'out' ? 'quantity <= 0' : "quantity > 0 AND %s.quantity <= $limit";
            $query->where(fn ($w) => $w->where(fn ($x) => $x->where('has_variant', 0)->whereRaw('products.' . sprintf($test, 'products')))
                ->orWhereHas('variants', fn ($v) => $v->active()->whereRaw('product_combinations.' . sprintf($test, 'product_combinations'))));
        }
        $page = $query->orderByRaw('quantity IS NULL')->orderBy('quantity')->orderBy('id')->paginate(Pager::size($request));

        return $this->ok([
            'items' => $page->getCollection()->map(fn (Product $p) => [
                'id' => $p->id, 'name' => $p->name, 'sku' => $p->sku, 'image' => $p->images()[0] ?? null, 'stock' => $p->quantity, 'low' => (int) $p->low_stock ?: self::LOW,
                'price' => $p->priceFrom(), 'price_to' => $p->has_variant ? (float) $p->price_to : null, 'cost' => Stock::cost($p),
                'variants' => $p->has_variant ? $p->variants->map(fn ($v) => ['id' => $v->id, 'name' => $v->label(), 'sku' => $v->sku, 'stock' => $v->quantity, 'price' => $v->finalPrice($p), 'cost' => Stock::cost($p, $v)])->values() : [],
            ]),
            ...Pager::info($page),
        ] + $this->worth());
    }

    /** A person corrects a number: counted again, damaged, lost or found */
    public function adjust(Request $request)
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', tenant_exists('products')],
            'variant_id' => ['nullable', 'integer', tenant_exists('product_combinations')],
            'reason'     => ['required', Rule::in(Stock::BY_HAND)],
            'quantity'   => 'required|integer|min:0|max:99999999',
            'note'       => 'nullable|string|max:500',
        ]);
        $product = Product::findOrFail($data['product_id']);
        $variant = !empty($data['variant_id']) ? Variant::where('product_id', $product->id)->findOrFail($data['variant_id']) : null;
        if ($product->has_variant && !$variant) {
            return response()->json(['status' => 'error', 'message' => 'Choose the size or colour first.'], 422);
        }
        $more = ['note' => $data['note'] ?? null];
        if ($data['reason'] === 'count') {
            Stock::set($product->id, $variant?->id, (int) $data['quantity'], 'count', $more);
        } else {
            $change = $data['reason'] === 'found' ? (int) $data['quantity'] : -(int) $data['quantity'];
            try {
                if (Stock::move($product->id, $variant?->id, $change, $data['reason'], $more, true) === null) {
                    return response()->json(['status' => 'error', 'message' => 'The stock of this product is not counted. Choose "Counted again" first.'], 422);
                }
            } catch (\App\Support\StockShort $e) {
                return response()->json(['status' => 'error', 'message' => $e->getMessage()], 422);
            }
        }

        return $this->ok(['stock' => ($variant ?? $product)->fresh()->quantity]);
    }

    public function movements(Request $request)
    {
        $data = $request->validate([
            'q' => 'nullable|string|max:100', 'product_id' => 'nullable|integer', 'variant_id' => 'nullable|integer', 'reason' => ['nullable', Rule::in(Stock::REASONS)],
            'from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d', 'page' => 'nullable|integer|min:1',
        ]);
        $like = '%' . addcslashes(trim((string) ($data['q'] ?? '')), '%_\\') . '%';
        $page = Movement::query()
            ->when($like !== '%%', fn ($w) => $w->where(fn ($x) => $x->whereIn('product_id', Product::withTrashed()->where(fn ($p) => $p->where('name', 'like', $like)->orWhere('sku', 'like', $like))->select('id'))
                ->orWhereIn('variant_id', Variant::withTrashed()->where('sku', 'like', $like)->select('id'))))
            ->when($data['product_id'] ?? null, fn ($q, $id) => $q->where('product_id', $id))
            ->when($data['variant_id'] ?? null, fn ($q, $id) => $q->where('variant_id', $id))
            ->when($data['reason'] ?? null, fn ($q, $reason) => $q->where('reason', $reason))
            ->when($data['from'] ?? null, fn ($q, $day) => $q->where('created_at', '>=', $this->start($day)))
            ->when($data['to'] ?? null, fn ($q, $day) => $q->where('created_at', '<', $this->start($day)->addDay()))
            ->latest('id')->paginate(Pager::size($request));
        $rows     = $page->getCollection();
        $products = Product::withTrashed()->whereIn('id', $rows->pluck('product_id')->unique())->pluck('name', 'id');
        $variants = Variant::withTrashed()->whereIn('id', $rows->pluck('variant_id')->filter()->unique())->get()->keyBy('id');
        $orders   = Order::withTrashed()->whereIn('id', $rows->pluck('order_id')->filter()->unique())->pluck('order_number', 'id');
        $people   = User::whereIn('id', $rows->pluck('user_id')->filter()->unique())->pluck('name', 'id');

        return $this->ok([
            'items' => $rows->map(fn ($m) => [
                'id' => $m->id, 'time' => $m->created_at->toIso8601String(), 'product' => $products[$m->product_id] ?? '—', 'variant' => $m->variant_id ? $variants->get($m->variant_id)?->label() : null,
                'change' => (int) $m->change, 'balance' => (int) $m->balance, 'reason' => $m->reason, 'cost' => $m->unit_cost, 'note' => $m->note,
                'order' => $orders[$m->order_id] ?? null, 'purchase' => $m->purchase_id, 'by' => $people[$m->user_id] ?? null,
            ]),
            ...Pager::info($page),
        ]);
    }

    /** Sales, what the goods had cost and what is left of it; cancelled and returned orders do not count */
    public function report(Request $request)
    {
        $data   = $request->validate(['from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d|after_or_equal:from']);
        $to     = $data['to'] ?? now(self::TIMEZONE)->toDateString();
        $from   = $data['from'] ?? Carbon::parse($to)->subDays(29)->toDateString();
        $orders = Order::whereNotIn('order_status', ['cancelled', 'returned'])->where('created_at', '>=', $this->start($from))->where('created_at', '<', $this->start($to)->addDay());
        $lines  = Item::whereIn('order_id', (clone $orders)->select('id'));

        $sum = (clone $lines)->selectRaw('SUM(quantity) as pieces, SUM(total_price) as sales, SUM(quantity * unit_cost) as cost, SUM(IF(unit_cost IS NULL, total_price, 0)) as unknown')->first();
        $off = (float) (clone $orders)->sum('discount_amount');
        // orders of which a part came back
        $back = ['money' => (float) SaleReturn::whereIn('order_id', (clone $orders)->select('id'))->whereNull('undone_at')->sum('amount'), 'pieces' => 0, 'cost' => 0.0];
        $came = ReturnItem::whereIn('sale_return_id', SaleReturn::whereIn('order_id', (clone $orders)->select('id'))->whereNull('undone_at')->select('id'))->get();
        $of   = Item::whereIn('id', $came->pluck('order_item_id'))->pluck('unit_cost', 'id');
        foreach ($came as $row) {
            $back['pieces'] += $row->quantity;
            $back['cost']   += $row->condition === 'good' ? $row->quantity * (float) ($of[$row->order_item_id] ?? 0) : 0;
        }
        $top = (clone $lines)->selectRaw('product_id, variant_id, MAX(product_name) as name, SUM(quantity) as pieces, SUM(total_price) as sales, SUM(quantity * unit_cost) as cost, SUM(unit_cost IS NULL) as blanks')
            ->groupBy('product_id', 'variant_id')->orderByDesc('pieces')->orderByDesc('sales')->limit(25)->get();
        $variants = Variant::withTrashed()->whereIn('id', $top->pluck('variant_id')->filter())->get()->keyBy('id');

        return $this->ok([
            'from' => $from, 'to' => $to, 'orders' => (clone $orders)->count(), 'pieces' => (int) $sum->pieces - $back['pieces'], 'returned' => round($back['money'], 2),
            'sales' => round((float) $sum->sales, 2), 'discount' => round($off, 2), 'cost' => round($sum->cost - $back['cost'], 2),
            // goods sold without a known cost price are left out of the profit
            'unknown' => round((float) $sum->unknown, 2),
            'profit'  => round($sum->sales - $sum->unknown - $off - $back['money'] - ($sum->cost - $back['cost']), 2),
            'top'     => $top->map(fn ($t) => ['name' => $t->name, 'variant' => $t->variant_id ? $variants->get($t->variant_id)?->label() : null, 'pieces' => (int) $t->pieces, 'sales' => round((float) $t->sales, 2),
                'profit' => $t->blanks > 0 ? null : round($t->sales - $t->cost, 2)]),
        ] + $this->worth());
    }

    /* ───────────── helpers ───────────── */

    /** What everything in the shop has cost and would sell for */
    private function worth(): array
    {
        $cost   = 'COALESCE(products.avg_cost_price, products.last_purchase_price, 0)';
        $single = Product::active()->where('has_variant', 0)->where('quantity', '>', 0)
            ->selectRaw("SUM(quantity) as pieces, SUM(quantity * $cost) as cost, SUM(quantity * " . Product::FINAL_PRICE_SQL . ') as price')->toBase()->first();
        $price  = 'COALESCE(product_combinations.regular_price, products.regular_price, 0)';
        $sale   = 'COALESCE(product_combinations.sales_price, IF(product_combinations.regular_price IS NULL, products.sales_price, 0), 0)';
        $many   = Variant::where('product_combinations.status', 'active')->join('products', 'products.id', '=', 'product_combinations.product_id')->where('products.status', 'active')->whereNull('products.deleted_at')->where('products.has_variant', 1)->where('product_combinations.quantity', '>', 0)
            ->selectRaw("SUM(product_combinations.quantity) as pieces, SUM(product_combinations.quantity * COALESCE(product_combinations.cost, $cost)) as cost, SUM(product_combinations.quantity * IF($sale > 0 AND $sale < $price, $sale, $price)) as price")->toBase()->first();

        return ['worth' => ['pieces' => (int) ($single->pieces + $many->pieces), 'cost' => round($single->cost + $many->cost, 2), 'price' => round($single->price + $many->price, 2)]];
    }

    private function start(string $day): Carbon
    {
        return Carbon::parse($day, self::TIMEZONE)->startOfDay()->utc();
    }

    private function ok(array $data)
    {
        return response()->json(['status' => 'success', 'data' => $data]);
    }
}
