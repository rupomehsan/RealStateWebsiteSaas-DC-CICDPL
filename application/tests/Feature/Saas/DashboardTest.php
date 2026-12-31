<?php

namespace Tests\Feature\Saas;

use Illuminate\Support\Carbon;
use Modules\Management\OrderManagement\Order\Database\Models\Model as Order;
use Modules\Management\OrderManagement\Order\Database\Models\OrderItemModel as Item;
use Modules\Management\ProductManagement\Product\Database\Models\Model as Product;
use Tests\TenancyTestCase;

/** The numbers on the first page of the panel, and who may see them */
class DashboardTest extends TenancyTestCase
{
    private $shop;
    private string $token;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function shop(string $slug, string $plan = 'pro'): void
    {
        $this->shop = $this->makeTenant($slug, 'active', $plan);
        $this->makeOwner($this->shop);
        $this->token = $this->loginToken($this->shop);
    }

    private function board(string $range = '30', ?string $token = null): array
    {
        return $this->freshAuth()->withToken($token ?? $this->token)->getJson($this->shopUrl($this->shop, "api/v1/get-all-dashboard-data?range=$range"))->assertOk()->json('data');
    }

    /** An order of some days ago: 2 pieces of 1000, bought for 600 each, and 60 for the delivery */
    private function order(string $state, int $daysAgo = 0, ?float $cost = 600): Order
    {
        return tenancy()->runAs($this->shop, function () use ($state, $daysAgo, $cost) {
            $product = Product::firstOrCreate(['name' => 'Abaya'], ['regular_price' => 1000, 'quantity' => 3, 'avg_cost_price' => 600, 'status' => 'active']);
            Carbon::setTestNow(now()->subDays($daysAgo));
            $order = Order::create(['order_number' => uniqid('T'), 'customer_name' => 'Rina', 'customer_phone' => '01712345678', 'delivery_address' => 'Dhaka', 'delivery_district' => 'Dhaka', 'subtotal' => 2000, 'shipping_charge' => 60, 'discount_amount' => 0,
                'total_amount' => 2060, 'payment_method' => 'cash_on_delivery', 'payment_status' => 'pending', 'order_status' => 'pending', 'source' => 'website']);
            Item::create(['order_id' => $order->id, 'product_id' => $product->id, 'product_name' => 'Abaya', 'quantity' => 2, 'unit_price' => 1000, 'total_price' => 2000, 'unit_cost' => $cost]);
            $state === 'pending' || $order->update(['order_status' => $state]);
            Carbon::setTestNow();

            return $order;
        });
    }

    public function test_orders_income_and_profit_without_open_books(): void
    {
        $this->shop('dash1');
        $this->order('pending');
        $this->order('delivered');
        $this->order('cancelled');
        $this->order('delivered', 40);        // the period before
        $d = $this->board();

        $this->assertSame([2, 1], [$d['orders']['count'], $d['orders']['count_before']]);
        $this->assertEquals([4120, 1, 1], [$d['orders']['sales'], $d['orders']['waiting'], $d['orders']['states']['cancelled']]);
        $this->assertEquals([2060, 1200, 860, 860, 0], [$d['money']['income'], $d['money']['expense'], $d['money']['profit'], $d['money']['profit_before'], $d['money']['unknown']]);
        $this->assertCount(30, $d['period']['chart']);
        $this->assertEquals([2, 2060], [array_sum($d['orders']['line']['count']), end($d['money']['line']['income'])]);
        $this->assertArrayNotHasKey('balances', $d);
        $this->assertSame(['Abaya', 4], [$d['top_products'][0]['name'], $d['top_products'][0]['pieces']]);
        $this->assertSame([['Dhaka', 2]], array_map(fn ($p) => [$p['name'], $p['count']], $d['places']));
        $this->assertSame(1, $d['stock']['low']);
        $this->assertContains('pending', array_column($d['todo'], 'key'));

        $year = $this->board('year');
        $this->assertCount(12, $year['period']['chart']);
        $this->assertEquals([3, 4120], [$year['orders']['count'], array_sum($year['money']['line']['income'])]);
        $this->assertCount(14, $this->board('today')['period']['chart']);
        $this->freshAuth()->withToken($this->token)->getJson($this->shopUrl($this->shop, 'api/v1/get-all-dashboard-data?range=99'))->assertStatus(422);
    }

    /** What the books know and what was before them come together, and nothing counts twice */
    public function test_books_and_older_orders_together(): void
    {
        $this->shop('dash2');
        $old = $this->order('delivered', 3);
        Carbon::setTestNow(now()->subMinute());
        $this->freshAuth()->withToken($this->token)->postJson($this->shopUrl($this->shop, 'api/v1/books/opening'), ['money' => ['cash' => 5000]])->assertOk();
        Carbon::setTestNow();
        $this->order('delivered');
        $this->freshAuth()->withToken($this->token)->postJson($this->shopUrl($this->shop, 'api/v1/books/vouchers'), []);       // a refused voucher changes nothing
        tenancy()->runAs($this->shop, fn () => \App\Support\Accounts\Books::write('expense', [['rent', null, 500], ['cash', null, -500]], \App\Support\Accounts\Books::today()));

        $d = $this->board();
        $this->assertEquals([4120, 2900, 1220], [$d['money']['income'], $d['money']['expense'], $d['money']['profit']]);
        $this->assertEquals([['name' => 'goods', 'amount' => 2400], ['name' => 'Shop rent', 'amount' => 500]], $d['money']['costs']);
        $this->assertEquals(4500, $d['balances']['money']);
        // the same as the report of the Accounts pages for what came after the opening
        $report = $this->freshAuth()->withToken($this->token)->getJson($this->shopUrl($this->shop, 'api/v1/books/reports/profit'))->json('data.profit');
        $this->assertEquals(1220 - 860, $report);

        // an old sale that comes back: once out of the income, not twice
        tenancy()->runAs($this->shop, fn () => Order::find($old->id)->update(['order_status' => 'returned']));
        $d = $this->board();
        $this->assertEquals([2060, 1700, 360], [$d['money']['income'], $d['money']['expense'], $d['money']['profit']]);
    }

    public function test_staff_only_get_what_their_role_opens(): void
    {
        $this->shop('dash3');
        $this->order('delivered', 0, null);
        $this->makeStaff($this->shop, ['dashboard-view', 'order-view'], 'orders@shop.test');
        $this->makeStaff($this->shop, ['dashboard-view'], 'nothing@shop.test');
        $login = fn (string $mail) => $this->loginToken($this->shop, $mail);

        $this->assertEquals(2000, $this->board()['money']['unknown']);                                  // the owner is told that a buying price is missing
        $d = $this->board('30', $login('orders@shop.test'));
        $this->assertSame(1, $d['orders']['count']);
        $this->assertSame([], array_intersect(['money', 'balances', 'stock', 'customers', 'users'], array_keys($d)));
        $d = $this->board('30', $login('nothing@shop.test'));
        $this->assertSame(['range', 'period', 'todo'], array_keys($d));
        $this->assertSame([], $d['todo']);
    }

    public function test_small_packages_and_other_shops(): void
    {
        $this->shop('dash4', 'basic');
        $this->order('delivered');
        $d = $this->board();
        $this->assertEquals(2060, $d['money']['income']);
        $this->assertArrayNotHasKey('profit', $d['money']);                                             // no accounts in this package
        $this->assertSame([], array_intersect(['balances', 'stock'], array_keys($d)));

        $this->shop('dash5');
        $d = $this->board();
        $this->assertEquals([0, 0, []], [$d['orders']['count'], $d['money']['income'], $d['recent']]);
    }
}
