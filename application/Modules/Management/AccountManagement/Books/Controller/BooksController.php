<?php

namespace Modules\Management\AccountManagement\Books\Controller;

use App\Http\Controllers\Controller as BaseController;
use App\Support\Accounts\Books;
use App\Support\Accounts\Chart;
use App\Support\Accounts\Posting;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Modules\Management\AccountManagement\Books\Database\Models\AccountModel as Account;
use Modules\Management\AccountManagement\Books\Database\Models\LineModel as Line;
use Modules\Management\AccountManagement\Books\Database\Models\MonthlyCostModel as MonthlyCost;
use Modules\Management\InventoryManagement\ProductPurchaseOrder\Database\Models\Model as Purchase;
use Modules\Management\InventoryManagement\ProductSupplier\Database\Models\Model as Supplier;
use Modules\Management\OrderManagement\Order\Database\Models\Model as Order;
use Modules\Management\OrderManagement\Order\Database\Models\OrderItemModel as Item;

/** Accounts: the opening day, the dashboard, the list of accounts and the reports */
class BooksController extends BaseController
{
    /* ───────────── the opening day ───────────── */

    public function opening()
    {
        $book  = Books::book();
        $known = collect($book?->opening['known'] ?? Posting::knownAtOpening());
        // what is not paid of the purchases that are here: a start for the list of suppliers
        $owed  = $book ? collect() : Purchase::where('order_status', 'received')->whereIn('payment_status', ['due', 'partial'])->whereNotNull('product_supplier_id')
            ->groupBy('product_supplier_id')->selectRaw('product_supplier_id as id, SUM(total - COALESCE(paid_amount, 0)) as amount')->toBase()->pluck('amount', 'id');

        return entityResponse([
            'opened_at' => $book?->opened_at?->toIso8601String(), 'typed' => $book?->opening['typed'] ?? null, 'money' => $this->moneyAccounts(),
            'stock' => $known->where('0', 'stock')->sum('2'), 'customers' => $known->where('0', 'customer_due')->sum('2'), 'advance' => $known->where('0', 'supplier_due')->sum('2'),
            'suppliers' => Supplier::active()->orderBy('name')->get(['id', 'name'])->map(fn ($s) => ['id' => $s->id, 'name' => $s->name, 'amount' => (float) ($owed[$s->id] ?? 0) ?: null]),
            'without_cost' => $book ? 0 : $this->withoutCost(),
        ]);
    }

    public function open(Request $request)
    {
        $money = 'nullable|numeric|min:0|max:9999999999';
        $data  = $request->validate([
            'money' => 'nullable|array', 'money.*' => 'nullable|numeric|min:-9999999999|max:9999999999', 'courier' => $money, 'decoration' => $money, 'years' => 'nullable|integer|min:1|max:50', 'loan' => $money,
            'suppliers' => 'nullable|array|max:500', 'suppliers.*.id' => ['required', 'integer', tenant_exists('product_suppliers')], 'suppliers.*.amount' => $money,
            'costs' => 'nullable|array|max:30', 'costs.*.key' => ['required', Rule::in(array_keys(Chart::ACCOUNTS))], 'costs.*.amount' => $money,
        ]);
        $data['money']     = array_intersect_key($data['money'] ?? [], array_flip(Chart::MONEY));
        $data['suppliers'] = collect($data['suppliers'] ?? [])->filter(fn ($s) => (float) ($s['amount'] ?? 0) > 0)->unique('id')->values()->all();
        $costs = $data['costs'] ?? [];
        unset($data['costs']);

        DB::transaction(function () use ($data, $costs) {
            $first = !Books::book();
            Posting::open($data);
            if (!$first) {
                return;
            }
            // the first month to pay is this one; the wear of the decoration goes the same way
            $ids  = Chart::ids();
            $wear = (float) ($data['decoration'] ?? 0) / (12 * (int) ($data['years'] ?? 5));
            foreach ([...$costs, ['key' => 'wear', 'amount' => round($wear)]] as $cost) {
                if ((float) ($cost['amount'] ?? 0) > 0) {
                    MonthlyCost::create(['account_id' => $ids[$cost['key']], 'name' => Chart::ACCOUNTS[$cost['key']][1], 'amount' => $cost['amount'], 'day' => $cost['key'] === 'wear' ? 28 : 5]);
                }
            }
        });

        return $this->home();
    }

    /* ───────────── dashboard ───────────── */

    public function home()
    {
        $book = Books::book();
        if (!$book) {
            return entityResponse(['open' => false]);
        }
        $today    = Books::today();
        $accounts = Account::orderBy('code')->get();
        $total    = Books::totals();
        $of       = fn (string $key) => $total[$accounts->firstWhere('key', $key)?->id] ?? 0.0;
        $month    = $this->result($accounts, Books::totals(substr($today, 0, 8) . '01'));
        $day      = $this->result($accounts, Books::totals($today, $today));
        $past     = Carbon::parse($today)->startOfMonth()->subMonth();
        $last     = $this->result($accounts, Books::totals($past->toDateString(), $past->copy()->endOfMonth()->toDateString()));

        // delivered orders of this month with goods nobody knows the buying price of: their profit is too high
        $blank = Item::whereNull('unit_cost')->whereIn('order_id', Order::where('order_status', 'delivered')->where('created_at', '>=', Carbon::parse(substr($today, 0, 8) . '01', Books::TIMEZONE)->utc())->select('id'));

        return entityResponse([
            'open' => true, 'opened_at' => $book->opened_at->toIso8601String(), 'today' => $today,
            'money' => $accounts->where('is_money', true)->filter(fn ($a) => $a->status === 'active' || ($total[$a->id] ?? 0))->map(fn ($a) => ['id' => $a->id, 'key' => $a->key, 'name' => $a->name, 'amount' => $total[$a->id] ?? 0.0])->values(),
            'day' => ['sales' => $day['net_sales'], 'costs' => $day['costs_total'], 'profit' => $day['profit']],
            'month' => ['sales' => $month['net_sales'], 'gross' => $month['gross'], 'costs' => $month['costs_total'], 'profit' => $month['profit']], 'last_month' => ['profit' => $last['profit'], 'any' => $last['net_sales'] != 0 || $last['costs_total'] != 0],
            'stock' => $of('stock'), 'courier' => $of('courier_due'), 'customers' => $of('customer_due'), 'suppliers' => -$of('supplier_due'), 'loan' => -$of('loan'),
            'monthly_due' => MonthlyCost::where('status', 'active')->where(fn ($w) => $w->whereNull('last_month')->orWhere('last_month', '<', substr($today, 0, 7)))->count(),
            'without_cost' => ['products' => $this->withoutCost(), 'sold' => (float) $blank->sum('total_price')],
        ]);
    }

    private function withoutCost(): int
    {
        return \Modules\Management\ProductManagement\Product\Database\Models\Model::active()->where('quantity', '>', 0)->whereRaw('COALESCE(NULLIF(avg_cost_price, 0), NULLIF(last_purchase_price, 0)) IS NULL')
            ->where(fn ($w) => $w->where('has_variant', 0)->orWhereHas('variants', fn ($v) => $v->active()->where('quantity', '>', 0)->whereRaw('COALESCE(cost, 0) = 0')))->count();
    }

    /* ───────────── accounts ───────────── */

    public function accounts()
    {
        Books::book() && Chart::ids();
        $total = Books::totals();

        return entityResponse(['accounts' => Account::orderBy('code')->get()->map(fn ($a) => $a->only(['id', 'key', 'code', 'name', 'type', 'is_money', 'status']) + [
            'cost' => $a->type === 'expense' && $a->code >= Chart::COST_FROM && $a->code <= Chart::COST_TO, 'total' => $total[$a->id] ?? 0.0]),
            // both should be the same; stock of long ago or a deleted product can make a difference
            'stock' => Books::book() ? ['books' => Books::balance('stock'), 'shop' => Posting::stockWorth()] : null]);
    }

    public function addAccount(Request $request)
    {
        $this->mustBeOpen();
        $data = $request->validate(['name' => 'required|string|max:100', 'kind' => 'required|in:money,cost,asset,liability,income']);

        return entityResponse(Chart::add(trim($data['name']), $data['kind']), 201);
    }

    public function changeAccount(Request $request, int $id)
    {
        $data    = $request->validate(['name' => 'sometimes|required|string|max:100', 'status' => 'sometimes|in:active,inactive']);
        $account = Account::findOrFail($id);
        abort_if($account->key && isset($data['status']) && $data['status'] === 'inactive' && !in_array($account->key, ['bkash', 'nagad', 'rocket', 'bank'], true) && !($account->code >= Chart::COST_FROM && $account->code <= Chart::COST_TO), 422, 'The system needs this account.');
        $account->update($data);

        return entityResponse($account);
    }

    /** The goods in the books get the value of the goods in the shop */
    public function matchStock()
    {
        $this->mustBeOpen();
        $gap = round(Posting::stockWorth() - Books::balance('stock'), 2);
        $gap && Books::write('stock_change', [['stock', null, $gap], ['stock_loss', null, -$gap]], Books::today(), ['memo' => 'Stock in the books corrected']);

        return entityResponse(['changed' => $gap]);
    }

    /* ───────────── reports ───────────── */

    public function profit(Request $request)
    {
        [$from, $to] = $this->days($request);
        $accounts = Account::orderBy('code')->get();

        return entityResponse(['from' => $from, 'to' => $to] + $this->result($accounts, Books::totals($from, $to)));
    }

    /** Sales, what the goods had cost, the costs of the shop and what is left */
    private function result(Collection $accounts, array $total): array
    {
        $rows = fn (Collection $list, int $sign) => $list->map(fn ($a) => ['id' => $a->id, 'key' => $a->key, 'name' => $a->name, 'amount' => round($sign * ($total[$a->id] ?? 0), 2) + 0.0])->filter(fn ($r) => $r['amount'] != 0)->values();
        $in    = $accounts->where('type', 'income');
        $out   = $accounts->where('type', 'expense');
        $sales = $rows($in->where('code', '<', '4900'), -1);
        $goods = $rows($out->where('code', '<', '6000'), 1);
        $costs = $rows($out->where('code', '>=', '6000'), 1);
        $other = $rows($in->where('code', '>=', '4900'), -1);
        $net   = round($sales->sum('amount'), 2);
        $gross = round($net - $goods->sum('amount'), 2);

        return ['sales' => $sales, 'net_sales' => $net, 'goods' => $goods, 'gross' => $gross, 'costs' => $costs, 'costs_total' => round($costs->sum('amount'), 2), 'other' => $other,
            'profit' => round($gross - $costs->sum('amount') + $other->sum('amount'), 2)];
    }

    /** What the shop has, what it owes and what is the owner's, at the end of a day */
    public function balance(Request $request)
    {
        $to       = $request->validate(['to' => 'nullable|date_format:Y-m-d'])['to'] ?? Books::today();
        $accounts = Account::orderBy('code')->get();
        $total    = Books::totals(null, $to);
        $rows     = fn (string $type, int $sign) => $accounts->where('type', $type)->map(fn ($a) => ['id' => $a->id, 'name' => $a->name, 'amount' => round($sign * ($total[$a->id] ?? 0), 2) + 0.0])->filter(fn ($r) => $r['amount'] != 0)->values();
        [$have, $owe, $own] = [$rows('asset', 1), $rows('liability', -1), $rows('equity', -1)];
        $profit   = $this->result($accounts, $total)['profit'];

        return entityResponse(['to' => $to, 'have' => $have, 'have_total' => round($have->sum('amount'), 2), 'owe' => $owe, 'owe_total' => round($owe->sum('amount'), 2), 'own' => $own, 'profit' => $profit, 'own_total' => round($own->sum('amount') + $profit, 2)]);
    }

    /** The balance of every account at the end of a day: both columns are the same, or something is wrong */
    public function trial(Request $request)
    {
        $to    = $request->validate(['to' => 'nullable|date_format:Y-m-d'])['to'] ?? Books::today();
        $total = Books::totals(null, $to);
        $rows  = Account::orderBy('code')->get()->filter(fn ($a) => ($total[$a->id] ?? 0) != 0)
            ->map(fn ($a) => $a->only(['id', 'code', 'name', 'type']) + ['debit' => max(0.0, $total[$a->id]), 'credit' => max(0.0, -$total[$a->id])])->values();

        return entityResponse(['to' => $to, 'rows' => $rows, 'debit' => round($rows->sum('debit'), 2), 'credit' => round($rows->sum('credit'), 2)]);
    }

    /** Where the money (cash, mobile, bank) came from and went to; moving it between two of them is neither */
    public function cashFlow(Request $request)
    {
        [$from, $to] = $this->days($request);
        $money  = Account::where('is_money', true)->pluck('id');
        $sum    = fn (array $total) => round(collect($total)->only($money)->sum(), 2);
        $rows   = Line::join('ledger_entries', 'ledger_entries.id', '=', 'ledger_lines.entry_id')->whereIn('account_id', $money)->whereBetween('ledger_entries.date', [$from, $to])
            ->groupBy('kind')->selectRaw('kind, SUM(debit - credit) as total')->toBase()->pluck('total', 'kind')->map(fn ($v) => round((float) $v, 2))->filter();
        $groups = ['investing' => ['furniture'], 'financing' => ['owner_in', 'owner_out', 'loan_in', 'loan_back', 'opening']];
        $kinds  = fn (array $only) => $rows->only($only)->map(fn ($v, $k) => ['kind' => $k, 'amount' => $v])->values();
        $parts  = array_map($kinds, $groups);
        $before = $sum(Books::totals(null, Carbon::parse($from)->subDay()->toDateString()));

        return entityResponse(['from' => $from, 'to' => $to, 'before' => $before, 'operating' => $kinds($rows->keys()->diff(array_merge(...array_values($groups)))->all())] + $parts + ['change' => round($rows->sum(), 2), 'after' => round($before + $rows->sum(), 2)]);
    }

    /** Every line of one account, with the balance after it */
    public function ledger(Request $request)
    {
        [$from, $to] = $this->days($request);
        $account = Account::findOrFail((int) $request->validate(['account' => 'required|integer'])['account']);
        $before  = Books::totals(null, Carbon::parse($from)->subDay()->toDateString())[$account->id] ?? 0.0;
        $lines   = Line::join('ledger_entries', 'ledger_entries.id', '=', 'ledger_lines.entry_id')->where('account_id', $account->id)->whereBetween('ledger_entries.date', [$from, $to])
            ->orderBy('ledger_entries.date')->orderBy('ledger_entries.id')->orderBy('ledger_lines.id')->limit(3001)
            ->toBase()->get(['ledger_entries.id', 'ledger_entries.date', 'kind', 'series', 'number', 'source', 'person', 'memo', 'undo_of', 'debit', 'credit']);
        // the other side of each entry: "rent" in the cash book, "cash" under rent
        $names   = Account::pluck('name', 'id');
        $others  = Line::whereIn('entry_id', $lines->pluck('id')->unique())->where('account_id', '!=', $account->id)->toBase()->get(['entry_id', 'account_id'])->groupBy('entry_id')->map(fn ($l) => $l->pluck('account_id')->unique()->map(fn ($id) => $names[$id] ?? null)->filter()->values());
        $balance = $before;

        return entityResponse(['from' => $from, 'to' => $to, 'account' => $account->only(['id', 'key', 'code', 'name', 'type']), 'before' => $before, 'cut' => $lines->count() > 3000,
            'lines' => $lines->take(3000)->map(function ($l) use (&$balance, $others) {
                $balance = round($balance + $l->debit - $l->credit, 2);

                return ['id' => $l->id, 'voucher' => "$l->series-$l->number", 'against' => $others[$l->id] ?? [], 'date' => $l->date, 'kind' => $l->kind, 'source' => $l->source, 'person' => $l->person, 'memo' => $l->memo, 'undo' => (bool) $l->undo_of, 'debit' => (float) $l->debit, 'credit' => (float) $l->credit, 'balance' => $balance];
            }), 'after' => $balance]);
    }

    /* ───────────── helpers ───────────── */

    private function days(Request $request): array
    {
        $data = $request->validate(['from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d|after_or_equal:from']);
        $to   = $data['to'] ?? Books::today();

        return [$data['from'] ?? substr($to, 0, 8) . '01', $to];
    }

    private function moneyAccounts(): array
    {
        return array_map(fn ($key) => ['key' => $key, 'name' => Chart::ACCOUNTS[$key][1]], Chart::MONEY);
    }

    private function mustBeOpen(): void
    {
        abort_unless((bool) Books::book(), 409, 'Start the accounts first.');
    }
}
