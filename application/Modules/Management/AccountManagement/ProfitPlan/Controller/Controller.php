<?php

namespace Modules\Management\AccountManagement\ProfitPlan\Controller;

use App\Http\Controllers\Controller as BaseController;
use App\Support\Accounts\Books;
use App\Support\Accounts\Chart;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Modules\Management\AccountManagement\Books\Database\Models\AccountModel as Account;
use Modules\Management\AccountManagement\Books\Database\Models\MonthlyCostModel as MonthlyCost;
use Modules\Management\AccountManagement\ProfitPlan\Database\Models\Model as Plan;
use Modules\Management\OrderManagement\Order\Database\Models\Model as Order;
use Modules\Management\OrderManagement\Order\Database\Models\OrderItemModel as Item;
use Modules\Management\ProductManagement\Product\Database\Models\Model as Product;
use Modules\Management\ProductManagement\ProductCategory\Database\Models\Model as Category;

/** Profit calculator: the sums are made in the browser (ProfitPlan/plan.js); here the typed numbers are kept. */
class Controller extends BaseController
{
    private const ROWS = 60;

    public function show()
    {
        $plan = Plan::first();

        return entityResponse(['plan' => $plan?->data, 'saved_at' => $plan?->updated_at?->toIso8601String()]);
    }

    public function save(Request $request)
    {
        $money = 'nullable|numeric|min:0|max:9999999999';
        $data  = $request->validate([
            'setup' => 'present|array|max:' . self::ROWS, 'setup.*.name' => 'nullable|string|max:100', 'setup.*.amount' => $money,
            'monthly' => 'present|array|max:' . self::ROWS, 'monthly.*.key' => 'nullable|string|max:20', 'monthly.*.name' => 'nullable|string|max:100', 'monthly.*.amount' => $money,
            'products' => 'present|array|max:' . self::ROWS, 'products.*.name' => 'nullable|string|max:150',
            'products.*.stock' => $money, 'products.*.cost' => $money, 'products.*.price' => $money, 'products.*.sold' => $money,
            'years' => 'nullable|numeric|min:0|max:50', 'extra' => $money, 'target' => $money, 'discount' => 'nullable|numeric|min:0|max:90',
        ]);
        $plan = Plan::firstOrNew([]);
        $plan->data = $data;
        $plan->save();

        return entityResponse(['saved_at' => $plan->updated_at->toIso8601String()]);
    }

    /** The shop's own goods, one line per category: pieces, average buying and selling price, sold in the last 30 days */
    public function fromShop()
    {
        $sold = Item::whereIn('order_id', Order::whereNotIn('order_status', ['cancelled', 'returned'])->where('created_at', '>=', now()->subDays(30))->select('id'))
            ->groupBy('product_id')->selectRaw('product_id, SUM(quantity) as pieces')->toBase()->pluck('pieces', 'product_id');
        $products = Product::active()->selectRaw('id, category_id, GREATEST(COALESCE(quantity, 0), 0) as stock, NULLIF(COALESCE(avg_cost_price, last_purchase_price), 0) as cost, ' . Product::FINAL_PRICE_SQL . ' as price')->toBase()->get();
        $names    = Category::whereIn('id', $products->pluck('category_id')->filter()->unique())->pluck('category_name', 'id');

        // an average counts every piece; goods without stock count by what was sold
        $average = function ($list, string $key) use ($sold) {
            $list   = $list->filter(fn ($p) => $p->$key > 0);
            $weight = fn ($p) => max(1, (int) $p->stock + (int) ($sold[$p->id] ?? 0));

            return $list->isEmpty() ? null : round($list->sum(fn ($p) => $p->$key * $weight($p)) / $list->sum($weight));
        };
        $rows = $products->groupBy(fn ($p) => $names[$p->category_id] ?? '')->map(fn ($list, $name) => [
            'name' => $name ?: null, 'stock' => (int) $list->sum('stock'), 'cost' => $average($list, 'cost'), 'price' => $average($list, 'price'),
            'sold' => (int) $list->sum(fn ($p) => $sold[$p->id] ?? 0),
        ])->filter(fn ($r) => $r['stock'] || $r['sold'])->sortByDesc(fn ($r) => $r['stock'] * ($r['price'] ?? 0))->take(self::ROWS)->values();

        return entityResponse(['products' => $rows, 'without_cost' => $products->filter(fn ($p) => $p->stock > 0 && !$p->cost)->count()]);
    }

    /** One line per cost: what it is every month, or else what was spent in the last 30 days */
    public function fromBooks()
    {
        if (!Books::book()) {
            return entityResponse(['costs' => []]);
        }
        $spent  = Books::totals(Carbon::parse(Books::today())->subDays(29)->toDateString());
        $fixed  = MonthlyCost::where('status', 'active')->groupBy('account_id')->selectRaw('account_id, SUM(amount) as total')->toBase()->pluck('total', 'account_id');
        $costs  = Account::where('type', 'expense')->whereBetween('code', [Chart::COST_FROM, Chart::COST_TO])->orderBy('code')->get()
            ->map(fn ($a) => ['key' => $a->key, 'name' => $a->name, 'amount' => round((float) ($fixed[$a->id] ?? $spent[$a->id] ?? 0))])->filter(fn ($c) => $c['amount'] > 0)->values();

        return entityResponse(['costs' => $costs]);
    }
}
