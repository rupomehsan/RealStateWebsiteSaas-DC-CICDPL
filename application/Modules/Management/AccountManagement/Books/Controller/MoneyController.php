<?php

namespace Modules\Management\AccountManagement\Books\Controller;

use App\Http\Controllers\Controller as BaseController;
use App\Support\Accounts\Books;
use App\Support\Accounts\Chart;
use App\Support\Accounts\Posting;
use App\Support\Pager;
use App\Support\PosService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Modules\Management\AccountManagement\Books\Database\Models\AccountModel as Account;
use Modules\Management\AccountManagement\Books\Database\Models\BookModel as Book;
use Modules\Management\AccountManagement\Books\Database\Models\EntryModel as Entry;
use Modules\Management\AccountManagement\Books\Database\Models\MonthlyCostModel as MonthlyCost;
use Modules\Management\InventoryManagement\ProductSupplier\Database\Models\Model as Supplier;
use Modules\Management\OrderManagement\Order\Database\Models\Model as Order;
use Modules\Management\UserManagement\User\Database\Models\Model as User;

/** Accounts: what a person writes down (costs, transfers, dues, money of the courier). Sales and purchases come by themselves. */
class MoneyController extends BaseController
{
    private const MONEY = 'required|numeric|min:0.01|max:9999999999';

    /* ───────────── entries ───────────── */

    public function entries(Request $request)
    {
        $data = $request->validate(['kinds' => 'nullable|string|max:300', 'account' => 'nullable|integer', 'q' => 'nullable|string|max:100', 'from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d', 'page' => 'nullable|integer|min:1']);
        $role = auth('api')->user()->role()->first();
        $all  = $role && ($role->serial_no == 1 || $role->hasPermission('account-transaction-view'));
        $q    = trim((string) ($data['q'] ?? ''));
        $page = Entry::with('lines')->when(!$all, fn ($w) => $w->where('kind', 'expense'))
            ->when($data['kinds'] ?? null, fn ($w, $kinds) => $w->whereIn('kind', explode(',', $kinds)))
            ->when($data['account'] ?? null, fn ($w, $id) => $w->whereHas('lines', fn ($l) => $l->where('account_id', $id)))
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('person', 'like', "%$q%")->orWhere('memo', 'like', "%$q%")->when(preg_match('/^([a-z]{2,3})-?(\d{1,9})$/i', $q, $no), fn ($v) => $v->orWhere(fn ($n) => $n->where('series', strtoupper($no[1]))->where('number', $no[2])))))
            ->when($data['from'] ?? null, fn ($w, $day) => $w->where('date', '>=', $day))->when($data['to'] ?? null, fn ($w, $day) => $w->where('date', '<=', $day))
            ->latest('date')->latest('id')->paginate(Pager::size($request));
        $people = User::whereIn('id', $page->pluck('user_id')->filter())->pluck('name', 'id');
        $orders = Order::withTrashed()->whereIn('id', $this->numbers($page->pluck('source'), 'order'))->pluck('slug', 'id');

        return entityResponse([
            'items' => $page->getCollection()->map(fn ($e) => [
                'id' => $e->id, 'voucher' => $e->voucher(), 'date' => $e->date->toDateString(), 'kind' => $e->kind, 'person' => $e->person, 'memo' => $e->memo, 'amount' => $e->amount, 'by' => $people[$e->user_id] ?? null,
                'auto' => (bool) $e->source, 'order' => str_starts_with((string) $e->source, 'order:') ? $orders[(int) substr($e->source, 6)] ?? null : null, 'undone' => (bool) $e->undone_by, 'undo' => (bool) $e->undo_of,
                'lines' => $e->lines->map(fn ($l) => ['account' => $l->account_id, 'debit' => $l->debit, 'credit' => $l->credit]),
            ]),
            ...Pager::info($page), 'open' => (bool) Books::book(), 'today' => Books::today(), 'first' => $this->firstDay(),
            'accounts' => Account::orderBy('code')->get()->map(fn ($a) => $a->only(['id', 'key', 'code', 'name', 'type', 'is_money', 'status']) + ['cost' => $a->type === 'expense' && $a->code >= Chart::COST_FROM && $a->code <= Chart::COST_TO]),
        ]);
    }

    /** A cost of the shop: what for, how much, paid from where */
    public function expense(Request $request)
    {
        $data = $request->validate(['account' => 'required|integer', 'from' => 'required|integer', 'amount' => self::MONEY] + $this->common());
        $cost = $this->account($data['account'], 'cost');

        return $this->made(Books::write('expense', [[$cost->id, null, $data['amount']], [$this->account($data['from'], 'money')->id, null, -$data['amount']]], $data['date'], $this->words($data)));
    }

    /** Money that is no cost and no sale: between two places, from or to the owner, a loan, furniture, other income */
    public function store(Request $request)
    {
        $data = $request->validate([
            'kind' => 'required|in:transfer,owner_in,owner_out,loan_in,loan_back,furniture,other_income', 'amount' => self::MONEY, 'charge' => 'nullable|numeric|min:0|max:99999999',
            'from' => 'nullable|required_if:kind,transfer,owner_out,loan_back,furniture|integer', 'to' => 'nullable|required_if:kind,transfer,owner_in,loan_in,other_income|integer',
        ] + $this->common());
        $amount = (float) $data['amount'];
        $from   = in_array($data['kind'], ['transfer', 'owner_out', 'loan_back', 'furniture'], true) ? $this->account($data['from'], 'money')->id : null;
        $to     = in_array($data['kind'], ['transfer', 'owner_in', 'loan_in', 'other_income'], true) ? $this->account($data['to'], 'money')->id : null;
        if ($from && $from === $to) {
            throw ValidationException::withMessages(['to' => 'Choose two different places.']);
        }
        $charge = $data['kind'] === 'transfer' ? (float) ($data['charge'] ?? 0) : 0;
        $lines  = match ($data['kind']) {
            'transfer'     => [[$to, null, $amount], ['other_cost', null, $charge], [$from, null, -$amount - $charge]],
            'owner_in'     => [[$to, null, $amount], ['capital', null, -$amount]],
            'owner_out'    => [['drawings', null, $amount], [$from, null, -$amount]],
            'loan_in'      => [[$to, null, $amount], ['loan', null, -$amount]],
            'loan_back'    => [['loan', null, $amount], [$from, null, -$amount]],
            'furniture'    => [['decoration', null, $amount], [$from, null, -$amount]],
            'other_income' => [[$to, null, $amount], ['other_income', null, -$amount]],
        };

        return $this->made(Books::write($data['kind'], $lines, $data['date'], $this->words($data)));
    }

    /** For an accountant: any entry, as long as both sides are the same */
    public function journal(Request $request)
    {
        $data  = $request->validate(['lines' => 'required|array|min:2|max:50', 'lines.*.account' => 'required|integer', 'lines.*.debit' => 'nullable|numeric|min:0|max:9999999999', 'lines.*.credit' => 'nullable|numeric|min:0|max:9999999999'] + $this->common());
        $known = Account::whereIn('id', array_column($data['lines'], 'account'))->get()->keyBy('id');
        $lines = array_map(function ($l) use ($known) {
            $account = $known[$l['account']] ?? abort(404);
            // dues are kept per person, a line without one would never be settled
            if (in_array($account->key, ['customer_due', 'courier_due', 'supplier_due', 'stock'], true)) {
                throw ValidationException::withMessages(['lines' => "\"$account->name\" is kept by the system. Use Dues, Courier payments or Inventory for it."]);
            }

            return [$account->id, null, (float) ($l['debit'] ?? 0) - (float) ($l['credit'] ?? 0)];
        }, $data['lines']);

        return $this->made(Books::write('journal', $lines, $data['date'], $this->words($data)));
    }

    public function undo(int $id)
    {
        return DB::transaction(function () use ($id) {
            $entry = Entry::findOrFail($id);
            $back  = Books::undo($entry);
            // the month is open again, and the courier has not paid these orders
            MonthlyCost::where('last_entry_id', $id)->update(['last_month' => null, 'last_entry_id' => null]);
            if ($entry->kind === 'courier') {
                Order::whereIn('id', $this->numbers($entry->lines()->pluck('party'), 'order'))->where('order_status', 'delivered')->get()->each->update(['payment_status' => 'pending']);
            }

            return $this->made($back);
        });
    }

    /** The money was counted: a difference with the books is written down */
    public function count(Request $request)
    {
        $data    = $request->validate(['account' => 'required|integer', 'counted' => 'required|numeric|min:0|max:9999999999', 'memo' => 'nullable|string|max:500']);
        $account = $this->account($data['account'], 'money');
        $gap     = round($data['counted'] - (Books::totals()[$account->id] ?? 0), 2);
        $gap && Books::write('cash_count', [[$account->id, null, $gap], ['cash_short', null, -$gap]], Books::today(), ['memo' => $data['memo'] ?? null]);

        return entityResponse(['difference' => $gap]);
    }

    /* ───────────── costs that come back every month ───────────── */

    public function monthly()
    {
        $month = substr(Books::today(), 0, 7);

        return entityResponse(['month' => $month, 'items' => MonthlyCost::where('status', 'active')->orderBy('day')->orderBy('id')->get()
            ->map(fn ($c) => $c->only(['id', 'account_id', 'name', 'amount', 'day']) + ['done' => $c->last_month !== null && $c->last_month >= $month, 'wear' => $this->isWear($c)])]);
    }

    public function saveMonthly(Request $request)
    {
        $data = $request->validate(['id' => 'nullable|integer', 'account' => 'required_without:id|nullable|integer', 'name' => 'nullable|string|max:100', 'amount' => self::MONEY, 'day' => 'nullable|integer|min:1|max:28']);
        $cost = !empty($data['id']) ? MonthlyCost::findOrFail($data['id']) : new MonthlyCost(['account_id' => $this->account($data['account'], 'cost')->id]);
        $cost->fill(['name' => trim((string) ($data['name'] ?? '')) ?: ($cost->name ?: Account::whereKey($cost->account_id)->value('name')), 'amount' => $data['amount'], 'day' => $data['day'] ?? $cost->day ?? 5])->save();

        return $this->monthly();
    }

    public function stopMonthly(int $id)
    {
        MonthlyCost::findOrFail($id)->update(['status' => 'inactive']);

        return $this->monthly();
    }

    public function payMonthly(Request $request, int $id)
    {
        $data = $request->validate(['from' => 'nullable|integer', 'amount' => self::MONEY] + $this->common());
        DB::transaction(function () use ($data, $id) {
            $cost = MonthlyCost::whereKey($id)->where('status', 'active')->lockForUpdate()->firstOrFail();
            if ($cost->last_month !== null && $cost->last_month >= substr(Books::today(), 0, 7)) {
                throw ValidationException::withMessages(['id' => 'This is already written down for this month.']);
            }
            // wear is no payment: the decoration is worth a bit less every month
            $from  = $this->isWear($cost) ? 'decoration' : $this->account((int) ($data['from'] ?? 0), 'money')->id;
            $entry = Books::write('expense', [[$cost->account_id, null, $data['amount']], [$from, null, -$data['amount']]], $data['date'], $this->words($data) + ['memo' => $cost->name]);
            $cost->update(['last_month' => substr(Books::today(), 0, 7), 'last_entry_id' => $entry->id]);
        });

        return $this->monthly();
    }

    private function isWear(MonthlyCost $cost): bool
    {
        return $cost->account_id === Chart::ids()['wear'];
    }

    /* ───────────── dues ───────────── */

    public function dues()
    {
        if (!Books::book()) {
            return entityResponse(['open' => false]);
        }
        $customers = Books::open('customer_due');
        $courier   = Books::open('courier_due');
        $orders    = Order::withTrashed()->whereIn('id', $this->numbers($customers->pluck('party')->merge($courier->where('total', '<', 0)->pluck('party')), 'order'))->get(['id', 'slug', 'order_number', 'customer_name', 'customer_phone'])->keyBy('id');
        $suppliers = Books::open('supplier_due');
        $names     = Supplier::withTrashed()->whereIn('id', $this->numbers($suppliers->pluck('party'), 'supplier'))->get(['id', 'name', 'phone'])->keyBy('id');
        $row       = function ($d) use ($orders) {
            $order = $orders[(int) substr($d->party, 6)] ?? null;

            return ['party' => $d->party, 'name' => $order?->customer_name, 'phone' => $order?->customer_phone, 'order' => $order?->order_number, 'amount' => abs($d->total), 'since' => $d->since];
        };

        return entityResponse([
            'open' => true, 'today' => Books::today(), 'first' => $this->firstDay(), 'money' => Account::where('is_money', true)->where('status', 'active')->orderBy('code')->get(['id', 'key', 'name']),
            'customers' => $customers->where('total', '>', 0)->map($row)->values(),
            // money taken for an order that came back and is not given back yet
            'give_back' => $customers->where('total', '<', 0)->merge($courier->where('total', '<', 0)->where('party', '!=', ''))->map($row)->values(),
            'suppliers' => $suppliers->map(fn ($d) => ['party' => $d->party, 'name' => $names[(int) substr($d->party, 9)]->name ?? null, 'phone' => $names[(int) substr($d->party, 9)]->phone ?? null, 'amount' => -$d->total, 'since' => $d->since])->values(),
            'courier' => round($courier->where('total', '>', 0)->sum('total'), 2), 'loan' => -Books::balance('loan'),
        ]);
    }

    /** A due is paid, or it will never be */
    public function settle(Request $request)
    {
        $data = $request->validate(['party' => ['required', 'regex:/^(order|supplier):\d+$/'], 'action' => 'required|in:pay,forget', 'amount' => self::MONEY, 'account' => 'required_if:action,pay|nullable|integer'] + $this->common());
        [$type, $id] = explode(':', $data['party']);
        $amount = (float) $data['amount'];

        return DB::transaction(function () use ($data, $type, $id, $amount) {
            Book::lockForUpdate()->first();
            $order   = $type === 'order' ? Order::withTrashed()->findOrFail($id) : null;
            $account = $order ? Posting::dueAccount($order) : 'supplier_due';
            $open    = Books::balance($account, $data['party']);
            if ($amount > abs($open)) {
                throw ValidationException::withMessages(['amount' => 'Only ৳' . number_format(abs($open), fmod(abs($open), 1) ? 2 : 0) . ' is open here.']);
            }
            $side  = $open > 0 ? 1 : -1;                    // 1 = they owe the shop
            $words = ['person' => $order ? $order->customer_name : Supplier::withTrashed()->whereKey($id)->value('name'), 'memo' => $data['memo'] ?? $order?->order_number];
            if ($data['action'] === 'forget') {
                return $this->made(Books::write('write_off', [['bad_debt', null, $side * $amount], [$account, $data['party'], -$side * $amount]], $data['date'], $words));
            }
            $money = $this->account((int) $data['account'], 'money');
            if ($order?->source === 'pos' && $money->key && $side > 0 && $order->order_status === 'delivered') {
                // the counter keeps its own list of payments; the books follow it
                PosService::payDue($order, $money->key, $amount, $money->key === 'cash' ? PosService::session((int) auth('api')->id()) : null);

                return entityResponse(['done' => true], 201);
            }

            return $this->made(Books::write($order ? ($side > 0 ? 'customer_payment' : 'refund') : 'supplier_payment', [[$money->id, null, $side * $amount], [$account, $data['party'], -$side * $amount]], $data['date'], $words));
        });
    }

    /* ───────────── money of the courier ───────────── */

    /** Delivered orders of which the money has not come yet */
    public function courier()
    {
        if (!Books::book()) {
            return entityResponse(['open' => false]);
        }
        $open   = Books::open('courier_due');
        $orders = Order::withTrashed()->whereIn('id', $this->numbers($open->pluck('party'), 'order'))->get()->keyBy('id');
        $month  = Carbon::parse(substr(Books::today(), 0, 8) . '01', Books::TIMEZONE)->utc();

        return entityResponse([
            'open' => true, 'today' => Books::today(), 'first' => $this->firstDay(), 'money' => Account::where('is_money', true)->where('status', 'active')->orderBy('code')->get(['id', 'key', 'name']),
            'old' => max(0, $open->firstWhere('party', '')->total ?? 0),
            'orders' => $open->where('total', '>', 0)->where('party', '!=', '')->map(function ($d) use ($orders) {
                $order = $orders[(int) substr($d->party, 6)] ?? null;

                return ['id' => (int) substr($d->party, 6), 'number' => $order?->order_number, 'customer' => $order?->customer_name, 'phone' => $order?->customer_phone, 'courier' => $order?->courier, 'parcel' => $order?->courier_tracking_code, 'amount' => $d->total, 'since' => $d->since];
            })->values(),
            'returned' => Order::where('source', '!=', 'pos')->where('order_status', 'returned')->where('updated_at', '>=', $month)->count(),
        ]);
    }

    /** The courier paid a number of orders at once and kept its charge */
    public function courierPaid(Request $request)
    {
        $money = 'nullable|numeric|min:0|max:9999999999';
        $data  = $request->validate(['orders' => 'nullable|array|max:1000', 'orders.*' => 'integer', 'old' => $money, 'charge' => $money, 'return_charge' => $money, 'account' => 'required|integer'] + $this->common());

        return DB::transaction(function () use ($data) {
            Book::lockForUpdate()->first();
            $open  = Books::open('courier_due')->where('total', '>', 0)->pluck('total', 'party');
            $old   = (float) ($data['old'] ?? 0);
            $lines = [];
            $sum   = 0.0;
            foreach (array_unique($data['orders'] ?? []) as $id) {
                $due = $open["order:$id"] ?? throw ValidationException::withMessages(['orders' => 'One of these orders is already paid. Load the page again.']);
                $lines[] = ['courier_due', "order:$id", -$due];
                $sum += $due;
            }
            if ($old > ($open[''] ?? 0)) {
                throw ValidationException::withMessages(['old' => 'Less than that is open from before.']);
            }
            $old && $lines[] = ['courier_due', null, -$old];
            [$charge, $back] = [(float) ($data['charge'] ?? 0), (float) ($data['return_charge'] ?? 0)];
            if (!$lines && !$charge && !$back) {
                throw ValidationException::withMessages(['orders' => 'Tick the orders the courier paid for.']);
            }
            $got   = round($sum + $old - $charge - $back, 2);
            $entry = Books::write('courier', [...$lines, ['courier_charge', null, $charge], ['return_charge', null, $back], [$this->account($data['account'], 'money')->id, null, $got]], $data['date'], $this->words($data));
            Order::whereIn('id', $data['orders'] ?? [])->where('payment_status', '!=', 'completed')->get()->each->update(['payment_status' => 'completed']);

            return $this->made($entry);
        });
    }

    /* ───────────── helpers ───────────── */

    private function common(): array
    {
        abort_unless((bool) Books::book(), 409, 'Start the accounts first.');

        return ['date' => ['required', 'date_format:Y-m-d', 'before_or_equal:' . Books::today(), 'after_or_equal:' . $this->firstDay()], 'person' => 'nullable|string|max:150', 'memo' => 'nullable|string|max:500'];
    }

    private function firstDay(): ?string
    {
        return Books::book()?->opened_at->copy()->timezone(Books::TIMEZONE)->toDateString();
    }

    private function words(array $data): array
    {
        return array_filter(['person' => trim((string) ($data['person'] ?? '')), 'memo' => trim((string) ($data['memo'] ?? ''))]);
    }

    private function account(int $id, string $use): Account
    {
        $account = Account::where('status', 'active')->find($id);
        $fits    = $account && ($use === 'money' ? $account->is_money : $account->type === 'expense' && $account->code >= Chart::COST_FROM && $account->code <= Chart::COST_TO);

        return $fits ? $account : throw ValidationException::withMessages(['account' => $use === 'money' ? 'Choose cash, bKash or a bank.' : 'Choose what the money was spent on.']);
    }

    /** @return int[] ids out of "order:12" */
    private function numbers($parties, string $type): array
    {
        return $parties->filter(fn ($p) => str_starts_with((string) $p, "$type:"))->map(fn ($p) => (int) substr($p, strlen($type) + 1))->unique()->values()->all();
    }

    private function made(Entry $entry)
    {
        return entityResponse(['id' => $entry->id, 'voucher' => $entry->voucher(), 'amount' => $entry->amount], 201);
    }
}
