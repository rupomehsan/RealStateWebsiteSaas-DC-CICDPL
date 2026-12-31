<?php

namespace Tests\Feature\Saas;

use App\Support\Accounts\Books;
use App\Support\Accounts\Posting;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Modules\Management\AccountManagement\Books\Database\Models\AccountModel as Account;
use Modules\Management\AccountManagement\Books\Database\Models\EntryModel as Entry;
use Modules\Management\AccountManagement\Books\Database\Models\LineModel as Line;
use Modules\Management\InventoryManagement\ProductSupplier\Database\Models\Model as Supplier;
use Modules\Management\OrderManagement\Order\Database\Models\Model as Order;
use Modules\Management\ProductManagement\Product\Database\Models\Model as Product;
use Tests\TenancyTestCase;

/** Sales, purchases and returns go into the books by themselves, once, and both sides always match */
class BooksTest extends TenancyTestCase
{
    private $shop;
    private string $token;
    private Product $abaya;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function shop(string $slug): void
    {
        $this->shop = $this->makeTenant($slug, 'active', 'pro');
        $this->makeOwner($this->shop);
        $this->token = $this->loginToken($this->shop);
        $this->abaya = $this->in(fn () => Product::create(['name' => 'Normal', 'regular_price' => 2700, 'quantity' => 63, 'avg_cost_price' => 1500, 'status' => 'active']));
    }

    private function in(\Closure $job): mixed
    {
        return tenancy()->runAs($this->shop, $job);
    }

    private function api(string $method, string $path, array $data = [])
    {
        return $this->freshAuth()->withToken($this->token)->json($method, $this->shopUrl($this->shop, "api/v1/$path"), $data);
    }

    /** Opens the books a minute ago, so what follows is after it */
    private function open(array $data = []): void
    {
        Carbon::setTestNow(now()->subMinute());
        $this->api('POST', 'books/opening', $data)->assertOk()->assertJsonPath('data.open', true);
        Carbon::setTestNow();
    }

    /** Balances (plus = debit) of the named accounts; checks the two sides on the way */
    private function has(array $want, string $why = ''): void
    {
        $this->in(function () use ($want, $why) {
            $this->assertSame(0.0, round((float) Line::selectRaw('SUM(debit - credit) as t')->value('t'), 2), 'both sides');
            $this->assertEquals($want, array_combine(array_keys($want), array_map(fn ($key) => Books::balance($key), array_keys($want))), $why);
        });
    }

    private function profit(): float
    {
        return (float) $this->api('GET', 'books/reports/profit')->assertOk()->json('data.profit');
    }

    private function order(int $n = 1, bool $charge = false): Order
    {
        $this->postJson($this->shopUrl($this->shop, 'api/v1/public/place-order'), ['customer_name' => 'Rina', 'customer_phone' => '01712345678', 'delivery_address' => 'Dhaka', 'shipping_charge' => 60, 'items' => [['product_id' => $this->abaya->id, 'quantity' => $n]]])->assertCreated();

        return $this->in(fn () => tap(Order::latest('id')->first(), fn ($o) => $charge || $o->update(['shipping_charge' => 0, 'total_amount' => $o->subtotal])));
    }

    private function move(Order $order, string $to)
    {
        return $this->api('POST', "orders/update/$order->slug", ['order_status' => $to]);
    }

    private function sell(int $n, array $payments, array $more = []): array
    {
        return $this->api('POST', 'pos/sales', $more + ['token' => (string) Str::uuid(), 'items' => [['product_id' => $this->abaya->id, 'quantity' => $n]], 'payments' => $payments])->assertCreated()->json('data');
    }

    private function id(string $key): int
    {
        return $this->in(fn () => Account::where('key', $key)->value('id'));
    }

    private function left(): int
    {
        return $this->in(fn () => (int) Product::find($this->abaya->id)->quantity);
    }

    public function test_nothing_is_written_before_the_books_are_opened(): void
    {
        $this->shop('bk-a');
        $this->move($this->order(), 'delivered')->assertSuccessful();
        $this->api('GET', 'books')->assertOk()->assertJsonPath('data.open', false);
        $this->api('GET', 'books/dues')->assertOk()->assertJsonPath('data.open', false);
        $this->api('GET', 'books/courier')->assertOk()->assertJsonPath('data.open', false);
        $this->api('POST', 'books/expenses', ['account' => 1, 'from' => 1, 'amount' => 5, 'date' => Books::today()])->assertStatus(409);
        $this->assertSame(0, $this->in(fn () => Entry::count()));
    }

    public function test_the_opening_day(): void
    {
        $this->shop('bk-b');
        $supplier = $this->in(fn () => Supplier::create(['name' => 'Karim', 'status' => 'active']));
        $waiting  = $this->order(2);                       // ordered before, delivered after
        $gone     = $this->order(1);
        $this->move($gone, 'delivered')->assertSuccessful();
        $this->api('GET', 'books/opening')->assertOk()->assertJsonPath('data.stock', 62 * 1500);

        Carbon::setTestNow(now()->addMinutes(5));
        $data = ['money' => ['cash' => 20000, 'bank' => 50000], 'decoration' => 400000, 'years' => 5, 'suppliers' => [['id' => $supplier->id, 'amount' => 30000]], 'costs' => [['key' => 'rent', 'amount' => 9000], ['key' => 'staff', 'amount' => 12000]]];
        $this->api('POST', 'books/opening', $data)->assertOk();
        $this->has(['cash' => 20000, 'bank' => 50000, 'stock' => 93000, 'decoration' => 400000, 'supplier_due' => -30000, 'capital' => -533000, 'sales' => 0]);
        $this->api('GET', 'books/monthly')->assertJsonCount(3, 'data.items')->assertJsonPath('data.items.2.amount', 6667);

        // a wrong number is put right; the monthly costs are not made twice
        $this->api('POST', 'books/opening', ['money' => ['cash' => 25000, 'bank' => 50000]] + $data)->assertOk();
        $this->has(['cash' => 25000, 'capital' => -538000, 'stock' => 93000]);
        $this->api('GET', 'books/monthly')->assertJsonCount(3, 'data.items');

        // the waiting one is a sale now; the one of before is not, until it comes back
        Carbon::setTestNow(now()->addMinutes(5));
        $this->move($waiting, 'delivered')->assertSuccessful();
        $this->has(['sales' => -5400, 'cogs' => 3000, 'stock' => 90000, 'courier_due' => 5400]);
        $this->move($gone, 'returned')->assertSuccessful();
        $this->has(['sales' => -2700, 'cogs' => 1500, 'stock' => 91500, 'courier_due' => 2700]);
        $this->move($gone, 'delivered')->assertSuccessful();
        $this->has(['sales' => -5400, 'cogs' => 3000, 'stock' => 90000, 'courier_due' => 5400]);
    }

    public function test_website_orders_and_the_courier(): void
    {
        $this->shop('bk-c');
        $this->open();
        $order = $this->order();
        $this->has(['sales' => 0, 'courier_due' => 0], 'an order is no sale yet');

        $this->move($order, 'delivered')->assertSuccessful();
        $this->has(['sales' => -2700, 'courier_due' => 2700, 'cogs' => 1500, 'stock' => 62 * 1500]);
        $this->assertSame(1200.0, $this->profit());
        $this->api('GET', 'books/entries?kinds=web_sale')->assertJsonPath('data.items.0.amount', 2700);

        // back and forth, saved again, gone over again: it counts once
        $this->move($order, 'shipped')->assertSuccessful();
        $this->has(['sales' => 0, 'courier_due' => 0, 'stock' => 63 * 1500]);
        $this->move($order, 'delivered')->assertSuccessful();
        $this->move($order, 'delivered')->assertSuccessful();
        $this->in(fn () => Posting::catchUp(now()->subDay()));
        $this->artisan('saas:books-catch-up')->assertSuccessful();
        $this->has(['sales' => -2700, 'courier_due' => 2700, 'cogs' => 1500, 'stock' => 62 * 1500]);

        // cancelled before delivery: nothing
        $this->move($this->order(), 'cancelled')->assertSuccessful();
        $this->assertSame(1200.0, $this->profit());

        // the courier keeps 100
        $this->api('GET', 'books/courier')->assertJsonCount(1, 'data.orders')->assertJsonPath('data.orders.0.amount', 2700);
        $pay = ['orders' => [$order->id], 'charge' => 100, 'account' => $this->id('bank'), 'date' => Books::today()];
        $id  = $this->api('POST', 'books/courier', $pay)->assertCreated()->json('data.id');
        $this->api('POST', 'books/courier', $pay)->assertStatus(422);
        $this->has(['bank' => 2600, 'courier_due' => 0, 'courier_charge' => 100]);
        $this->assertSame(1100.0, $this->profit());
        $this->assertSame('completed', $this->in(fn () => Order::find($order->id)->payment_status));

        // written down by mistake
        $this->api('POST', "books/entries/$id/undo")->assertCreated();
        $this->api('POST', "books/entries/$id/undo")->assertStatus(422);
        $this->has(['bank' => 0, 'courier_due' => 2700, 'courier_charge' => 0]);

        // the delivery charge of the buyer is not part of the sales
        $this->move($this->order(1, true), 'delivered')->assertSuccessful();
        $this->has(['sales' => -5400, 'delivery_income' => -60, 'courier_due' => 5460]);
    }

    public function test_the_counter_dues_and_the_drawer(): void
    {
        $this->shop('bk-d');
        $this->open(['money' => ['cash' => 1000]]);
        $this->api('POST', 'pos/open', ['opening_cash' => 1000])->assertOk();
        $this->sell(1, [['method' => 'cash', 'amount' => 3000]]);                                   // 300 change
        $this->has(['cash' => 3700, 'sales' => -2700, 'customer_due' => 0]);
        $sale = $this->sell(2, [['method' => 'bkash', 'amount' => 2000]], ['discount' => 400, 'customer_name' => 'Mina', 'customer_phone' => '01811111111']);
        $this->has(['bkash' => 2000, 'customer_due' => 3000, 'sales' => -8100, 'discount' => 400]);

        $this->api('GET', 'books/dues')->assertJsonPath('data.customers.0.name', 'Mina')->assertJsonPath('data.customers.0.amount', 3000);
        $pay = ['party' => 'order:' . $sale['id'], 'action' => 'pay', 'amount' => 1000, 'account' => $this->id('cash'), 'date' => Books::today()];
        $this->api('POST', 'books/dues', ['amount' => 9000] + $pay)->assertStatus(422);
        $this->api('POST', 'books/dues', $pay)->assertCreated();
        $this->has(['customer_due' => 2000, 'cash' => 4700]);
        $this->api('GET', 'pos/sales/' . $sale['id'])->assertJsonPath('data.due', 2000);

        // the drawer is 50 short
        $this->api('POST', 'pos/close', ['closing_cash' => 4650])->assertOk()->assertJsonPath('data.difference', -50);
        $this->has(['cash' => 4650, 'cash_short' => 50]);
        // counted once more in the accounts
        $this->api('POST', 'books/count', ['account' => $this->id('cash'), 'counted' => 4660])->assertOk()->assertJsonPath('data.difference', 10);
        $this->has(['cash' => 4660, 'cash_short' => 40]);
        $this->api('POST', 'books/dues', ['action' => 'forget', 'amount' => 2000] + $pay)->assertCreated();
        $this->has(['customer_due' => 0, 'bad_debt' => 2000]);
    }

    public function test_returns_whole_part_damaged_and_money_only(): void
    {
        $this->shop('bk-e');
        $this->open(['money' => ['cash' => 10000]]);
        $this->api('POST', 'pos/open', ['opening_cash' => 10000])->assertOk();
        $item = fn (array $sale) => $this->api('GET', 'sale-returns/order/' . $sale['id'])->assertOk()->json('data.items.0.id');
        $back = fn (array $sale, int $n, string $how, float $money, string $method = 'cash') => $this->api('POST', 'sale-returns', ['order_id' => $sale['id'], 'items' => $n ? [['id' => $item($sale), 'quantity' => $n, 'condition' => $how]] : [], 'amount' => $money, 'method' => $method]);

        // all of it comes back in good order: as if nothing had happened
        $sale = $this->sell(1, [['method' => 'cash', 'amount' => 2700]]);
        $this->assertSame(1200.0, $this->profit());
        $back($sale, 2, 'good', 2700)->assertStatus(422);
        $back($sale, 1, 'good', 2800)->assertStatus(422);
        $first = $back($sale, 1, 'good', 2700)->assertCreated()->json('data.id');
        $this->has(['cash' => 10000, 'sales_returns' => 2700, 'cogs' => 0, 'customer_due' => 0, 'stock' => 63 * 1500]);
        $this->assertSame([0.0, 63], [$this->profit(), $this->left()]);
        $this->assertSame('returned', $this->in(fn () => Order::find($sale['id'])->order_status));
        $back($sale, 1, 'good', 0)->assertStatus(422);
        $this->api('GET', 'pos')->assertJsonPath('data.session.expected_cash', 10000);
        // its status cannot be changed around the return
        $slug = $this->in(fn () => Order::find($sale['id'])->slug);
        $this->assertGreaterThanOrEqual(400, $this->api('POST', "orders/update/$slug", ['order_status' => 'delivered'])->status());
        // a mistake
        $this->api('POST', "sale-returns/$first/undo")->assertOk();
        $this->api('POST', "sale-returns/$first/undo")->assertStatus(422);
        $this->has(['cash' => 12700, 'sales_returns' => 0, 'cogs' => 1500, 'customer_due' => 0]);
        $this->assertSame([1200.0, 62], [$this->profit(), $this->left()]);

        // one of three comes back damaged: 1200 of profit gone and 1500 lost
        $three = $this->sell(3, [['method' => 'cash', 'amount' => 8100]]);
        $this->assertSame(4800.0, $this->profit());
        $back($three, 1, 'damaged', 2700)->assertCreated();
        $this->assertSame([2100.0, 59], [$this->profit(), $this->left()]);
        $this->has(['damage' => 1500, 'sales_returns' => 2700]);
        $this->api('POST', 'pos/sales/' . $three['id'] . '/return', ['method' => 'cash'])->assertStatus(422);
        // money only
        $back($three, 0, 'good', 300)->assertCreated();
        $this->assertSame([1800.0, 59], [$this->profit(), $this->left()]);
        $this->api('GET', 'pos/sales/' . $three['id'])->assertJsonPath('data.due', 0);
        $this->assertSame(1800.0, (float) $this->api('GET', 'inventory/report')->json('data.profit'), 'the sales report says the same (damaged goods were paid for)');

        // taken off a due instead of paid out
        $due = $this->sell(2, [], ['customer_name' => 'Lina', 'customer_phone' => '01911111111']);
        $this->has(['customer_due' => 5400]);
        $back($due, 1, 'good', 2700, 'due')->assertCreated();
        $this->has(['customer_due' => 2700]);
        $this->api('GET', 'pos/sales/' . $due['id'])->assertJsonPath('data.due', 2700);
        $this->api('GET', 'sale-returns')->assertOk()->assertJsonCount(4, 'data.items');

        // the old way at the counter still puts everything back
        $before = $this->profit();
        $plain  = $this->sell(1, [['method' => 'nagad', 'amount' => 2700]]);
        $this->api('POST', 'pos/sales/' . $plain['id'] . '/return', ['method' => 'nagad'])->assertOk();
        $this->assertSame($before, $this->profit());
        $this->has(['nagad' => 0, 'customer_due' => 2700]);

        // a website order the courier has paid for: the refund leaves nothing open
        $web = $this->order();
        $this->move($web, 'delivered')->assertSuccessful();
        $this->api('POST', 'books/courier', ['orders' => [$web->id], 'account' => $this->id('bank'), 'date' => Books::today()])->assertCreated();
        $back(['id' => $web->id], 1, 'good', 2700, 'bkash')->assertCreated();
        $this->has(['bank' => 2700, 'bkash' => -2700, 'courier_due' => 0]);
        $this->api('GET', 'books/dues')->assertJsonCount(0, 'data.give_back');
    }

    public function test_buying_goods_and_paying_suppliers(): void
    {
        $this->shop('bk-f');
        $this->open(['money' => ['cash' => 500000]]);
        $supplier = $this->in(fn () => Supplier::create(['name' => 'Karim', 'status' => 'active']))->id;
        $buy = fn (array $more = []) => $this->api('POST', 'inventory/purchases', $more + ['date' => Books::today(), 'supplier_id' => $supplier, 'lines' => [['product_id' => $this->abaya->id, 'quantity' => 10, 'cost' => 1600]]])->assertCreated()->json('data.id');

        $id = $buy(['discount' => 500, 'extra' => 300, 'paid_amount' => 5000, 'paid_from' => 'cash']);
        $this->has(['cash' => 495000, 'supplier_due' => 5000, 'stock' => 94500], 'paid before the goods are here');
        $this->api('POST', "inventory/purchases/$id/receive")->assertOk();
        $this->has(['stock' => 110500, 'supplier_due' => -10800, 'purchase_extra' => 300, 'purchase_discount' => -500]);
        $this->api('GET', 'books/accounts')->assertJsonPath('data.stock.books', 110500)->assertJsonPath('data.stock.shop', fn ($v) => abs($v - 110500) < 1);
        $this->api('GET', 'inventory/purchases')->assertJsonPath('data.items.0.left', 10800);

        $second = $buy();
        $this->api('POST', "inventory/purchases/$second/receive")->assertOk();
        $this->api('POST', 'books/dues', ['party' => "supplier:$supplier", 'action' => 'pay', 'amount' => 12000, 'account' => $this->id('cash'), 'date' => Books::today()])->assertCreated();
        // the oldest is paid first
        $this->api('GET', 'inventory/purchases')->assertJsonPath('data.items.0.left', 14800)->assertJsonPath('data.items.1.left', 0);
        $this->has(['supplier_due' => -14800, 'cash' => 483000]);

        // a purchase that never came: the money is back
        $third = $buy(['paid' => true]);
        $this->has(['cash' => 467000]);
        $this->api('POST', "inventory/purchases/$third/cancel")->assertOk();
        $this->has(['cash' => 483000, 'supplier_due' => -14800]);

        // damaged, found, counted, and a buying price that was wrong
        $cost   = $this->in(fn () => (float) Product::find($this->abaya->id)->avg_cost_price);
        $stock  = $this->in(fn () => Books::balance('stock'));
        $adjust = fn (string $reason, int $n) => $this->api('POST', 'inventory/adjust', ['product_id' => $this->abaya->id, 'reason' => $reason, 'quantity' => $n])->assertOk();
        $adjust('damage', 2);
        $adjust('lost', 1);
        $adjust('found', 1);
        $this->has(['stock' => round($stock - 2 * $cost, 2), 'damage' => round(2 * $cost, 2), 'stock_loss' => 0]);
        $this->in(fn () => Product::find($this->abaya->id)->update(['avg_cost_price' => $cost + 10]));
        $this->has(['stock' => round($stock - 2 * $cost + $this->left() * 10, 2)]);
        // goods without a price get one: it is the owner's, no profit
        $new = $this->in(fn () => Product::create(['name' => 'Scarf', 'regular_price' => 300, 'quantity' => 4, 'status' => 'active']));
        $before = $this->profit();
        $this->in(fn () => $new->update(['avg_cost_price' => 100]));
        $this->assertSame($before, $this->profit());
        $this->api('POST', 'books/stock')->assertOk();
        $this->api('GET', 'books/accounts')->assertJsonPath('data.stock', fn ($s) => $s['books'] == $s['shop']);
    }

    public function test_costs_transfers_and_reports(): void
    {
        $this->shop('bk-g');
        $this->open(['money' => ['cash' => 100000], 'decoration' => 400000, 'years' => 5, 'costs' => [['key' => 'rent', 'amount' => 9000]]]);
        [$cash, $bank, $rent, $today] = [$this->id('cash'), $this->id('bank'), $this->id('rent'), Books::today()];

        $expense = ['account' => $this->id('staff'), 'from' => $cash, 'amount' => 12000, 'date' => $today, 'person' => 'Salma'];
        $id = $this->api('POST', 'books/expenses', $expense)->assertCreated()->json('data.id');
        $this->api('POST', 'books/expenses', ['account' => $cash] + $expense)->assertStatus(422);
        $this->api('POST', 'books/expenses', ['from' => $rent] + $expense)->assertStatus(422);
        $this->api('POST', 'books/expenses', ['date' => '2020-01-01'] + $expense)->assertStatus(422);
        $this->api('POST', 'books/entries', ['kind' => 'transfer', 'from' => $cash, 'to' => $bank, 'amount' => 30000, 'charge' => 20, 'date' => $today])->assertCreated();
        $this->api('POST', 'books/entries', ['kind' => 'transfer', 'from' => $cash, 'to' => $cash, 'amount' => 1, 'date' => $today])->assertStatus(422);
        $this->api('POST', 'books/entries', ['kind' => 'owner_out', 'from' => $cash, 'amount' => 5000, 'date' => $today])->assertCreated();
        $this->has(['cash' => 52980, 'bank' => 30000, 'staff' => 12000, 'drawings' => 5000, 'other_cost' => 20]);
        $this->assertSame(-12020.0, $this->profit(), 'what the owner takes is no cost');

        // rent with one press, once a month
        $month = $this->api('GET', 'books/monthly')->json('data.items');
        $wear  = collect($month)->firstWhere('wear', true);
        $one   = collect($month)->firstWhere('wear', false);
        $this->api('POST', "books/monthly/$one[id]/pay", ['from' => $cash, 'amount' => 9000, 'date' => $today])->assertOk()->assertJsonPath('data.items.0.done', true);
        $this->api('POST', "books/monthly/$one[id]/pay", ['from' => $cash, 'amount' => 9000, 'date' => $today])->assertStatus(422);
        $this->api('POST', "books/monthly/$wear[id]/pay", ['amount' => 6667, 'date' => $today])->assertOk();
        $this->has(['cash' => 43980, 'decoration' => 393333, 'wear' => 6667, 'rent' => 9000]);

        // reports agree with each other
        // what an accountant looks at first: both columns the same, and the money explained to the taka
        $trial = $this->api('GET', 'books/reports/trial')->assertOk()->json('data');
        $this->assertGreaterThan(0, $trial['debit']);
        $this->assertEquals($trial['debit'], $trial['credit']);
        $flow = $this->api('GET', 'books/reports/cashflow')->assertOk()->json('data');
        $have = $this->in(fn () => array_sum(array_intersect_key(Books::totals(), Account::where('is_money', true)->pluck('id', 'id')->all())));
        $this->assertEquals($have, $flow['after']);
        $this->assertEqualsWithDelta($flow['change'], collect($flow['operating'])->concat($flow['investing'])->concat($flow['financing'])->sum('amount'), 0.001);
        // every series counts 1, 2, 3 … and a voucher is found by its number
        $this->in(fn () => Entry::orderBy('number')->get()->groupBy('series')->each(fn ($list, $series) => $this->assertSame(range(1, $list->count()), $list->pluck('number')->map(fn ($n) => (int) $n)->all(), $series)));
        $this->api('GET', 'books/entries?q=exp-1')->assertOk()->assertJsonCount(1, 'data.items')->assertJsonPath('data.items.0.voucher', 'EXP-1');
        $this->assertSame(['expense'], array_values(array_unique(array_column($this->api('GET', 'books/entries?kinds=expense')->json('data.items'), 'kind'))));
        $sheet = $this->api('GET', 'books/reports/balance')->assertOk()->json('data');
        $this->assertEquals($sheet['have_total'], $sheet['owe_total'] + $sheet['own_total']);
        $this->assertEquals($this->profit(), $sheet['profit']);
        $this->api('GET', "books/reports/ledger?account=$cash")->assertOk()->assertJsonPath('data.after', 43980)->assertJsonPath('data.before', 0);
        $this->api('GET', 'books')->assertOk()->assertJsonPath('data.monthly_due', 0)->assertJsonPath('data.month.profit', -27687);
        $this->api('GET', 'books/entries')->assertOk();
        $this->api('GET', 'profit-plan/from-books')->assertOk()->assertJsonPath('data.costs.0', ['key' => 'rent', 'name' => 'Shop rent', 'amount' => 9000]);

        // the accountant: both sides must match, and dues are not written by hand
        $lines = fn ($a, $b, $x, $y) => ['date' => $today, 'lines' => [['account' => $a, 'debit' => $x], ['account' => $b, 'credit' => $y]]];
        $this->api('POST', 'books/journal', $lines($bank, $cash, 10, 9))->assertStatus(422);
        $this->api('POST', 'books/journal', $lines($this->id('customer_due'), $cash, 10, 10))->assertStatus(422);
        $this->api('POST', 'books/journal', $lines($bank, $cash, 10, 10))->assertCreated();
        $this->api('POST', "books/entries/$id/undo")->assertCreated();
        $this->has(['staff' => 0, 'cash' => 55970]);
        $made = $this->api('POST', 'books/accounts', ['name' => 'City Bank', 'kind' => 'money'])->assertCreated();
        $this->api('POST', 'books/entries', ['kind' => 'owner_in', 'to' => $made->json('data.id'), 'amount' => 700, 'date' => $today])->assertCreated();
        $this->api('POST', 'books/accounts/' . $this->id('sales'), ['status' => 'inactive'])->assertStatus(422);
    }

    public function test_shops_and_staff_are_kept_apart(): void
    {
        $this->shop('bk-h');
        $this->open(['money' => ['cash' => 777]]);
        $staff = $this->makeStaff($this->shop, ['expense-view', 'expense-create']);
        $mine  = $this->token;
        $this->token = $this->loginToken($this->shop, 'staff@shop.test');
        $this->api('POST', 'books/expenses', ['account' => $this->id('power'), 'from' => $this->id('cash'), 'amount' => 7, 'date' => Books::today()])->assertCreated();
        $this->api('GET', 'books')->assertStatus(403);
        $this->api('GET', 'books/reports/profit')->assertStatus(403);
        $this->api('GET', 'books/reports/trial')->assertStatus(403);
        $this->api('GET', 'books/reports/cashflow')->assertStatus(403);
        $this->api('POST', 'books/entries', ['kind' => 'owner_out', 'from' => $this->id('cash'), 'amount' => 7, 'date' => Books::today()])->assertStatus(403);
        $this->api('GET', 'books/entries')->assertOk()->assertJsonCount(1, 'data.items');           // only costs, not the opening
        $this->token = $mine;
        $this->api('GET', 'books/entries')->assertJsonCount(2, 'data.items');
        [$cash, $entry] = [$this->id('cash'), $this->in(fn () => Entry::where('kind', 'expense')->value('id'))];

        $this->shop('bk-i');
        $this->api('GET', 'books')->assertJsonPath('data.open', false);
        $this->open();
        $this->has(['cash' => 0]);
        $this->api('POST', "books/entries/$entry/undo")->assertStatus(404);
        $this->api('GET', "books/reports/ledger?account=$cash")->assertStatus(404);
        $this->api('POST', 'books/entries', ['kind' => 'owner_out', 'from' => $cash, 'amount' => 7, 'date' => Books::today()])->assertStatus(422);

        // not in the smaller packages
        $basic = $this->makeTenant('bk-j', 'active', 'basic');
        $this->makeOwner($basic);
        $this->freshAuth()->withToken($this->loginToken($basic))->getJson($this->shopUrl($basic, 'api/v1/books'))->assertStatus(403);
    }
}
