<?php

namespace Tests\Feature\Saas;

use Illuminate\Support\Str;
use Modules\Management\OrderManagement\Order\Database\Models\Model as Order;
use Modules\Management\ProductManagement\Product\Database\Models\Model as Product;
use Tests\TenancyTestCase;

/** Counter sales: money and stock are worked out on the server */
class PosTest extends TenancyTestCase
{
    public function test_a_day_at_the_counter(): void
    {
        $shop = $this->makeTenant('pos-a', 'active', 'pro');
        $this->makeOwner($shop);
        $token = $this->loginToken($shop);
        $api   = fn (string $method, string $path, array $data = []) => $this->freshAuth()->withToken($token)->json($method, $this->shopUrl($shop, "api/v1/pos$path"), $data);
        [$shirt, $free] = tenancy()->runAs($shop, fn () => [
            Product::create(['name' => 'Shirt', 'sku' => 'SH-1', 'regular_price' => 500, 'sales_price' => 450, 'quantity' => 5, 'status' => 'active']),
            Product::create(['name' => 'Gift wrap', 'regular_price' => 33.5, 'status' => 'active']),
        ]);
        $stock = fn () => tenancy()->runAs($shop, fn () => (int) Product::find($shirt->id)->quantity);
        $sale  = fn (array $more = []) => $more + ['token' => (string) Str::uuid(), 'items' => [['product_id' => $shirt->id, 'quantity' => 2, 'options' => ['Size' => 'M']]], 'payments' => [['method' => 'cash', 'amount' => 1000]]];

        $api('GET', '')->assertOk()->assertJsonPath('data.session', null);
        $api('POST', '/sales', $sale())->assertStatus(409);                                   // the drawer is not open
        $api('POST', '/open', ['opening_cash' => 200])->assertOk()->assertJsonPath('data.session.expected_cash', 200);
        $api('GET', '/products?q=sh-1')->assertJsonPath('data.items.0.exact', true)->assertJsonPath('data.items.0.price', 450);

        // cash with change; sending it twice makes one sale
        $first = $sale();
        $done  = $api('POST', '/sales', $first)->assertCreated()->assertJsonPath('data.total', 900)->assertJsonPath('data.change', 100)->assertJsonPath('data.due', 0)->json('data');
        $this->assertSame($done['id'], $api('POST', '/sales', $first)->json('data.id'));
        $this->assertSame(3, $stock());

        // 10% off, 5% VAT, rounded to whole taka, paid in two ways, part of it due
        $second = $sale(['items' => [['product_id' => $shirt->id, 'quantity' => 1], ['product_id' => $free->id, 'quantity' => 1]], 'discount_type' => 'percent', 'discount' => 10, 'vat_percent' => 5,
            'payments' => [['method' => 'bkash', 'amount' => 200, 'trx' => 'TX1'], ['method' => 'cash', 'amount' => 100]]]);
        $api('POST', '/sales', $second)->assertStatus(422)->assertJsonValidationErrors('customer_phone');
        $this->assertSame(3, $stock(), 'a refused sale takes nothing');
        $due = $api('POST', '/sales', $second + ['customer_phone' => '01712345678', 'customer_name' => 'Rina'])->assertCreated()->assertJsonPath('data.total', 457)->assertJsonPath('data.due', 157)->json('data');
        $api('GET', '/customers?q=0171')->assertJsonPath('data.0.customer_name', 'Rina');
        $api('POST', "/sales/{$due['id']}/pay", ['method' => 'cash', 'amount' => 500])->assertStatus(422);
        $api('POST', "/sales/{$due['id']}/pay", ['method' => 'cash', 'amount' => 157])->assertOk()->assertJsonPath('data.due', 0);

        // not more than there is, and not more than the price by card
        $api('POST', '/sales', $sale(['items' => [['product_id' => $shirt->id, 'quantity' => 3]], 'payments' => [['method' => 'cash', 'amount' => 2000]]]))->assertStatus(422)->assertJsonValidationErrors('items');
        $api('POST', '/sales', $sale(['payments' => [['method' => 'card', 'amount' => 1000]]]))->assertStatus(422)->assertJsonValidationErrors('payments');
        $this->assertSame(2, $stock());

        // the first one comes back: money out, goods in, once
        $api('POST', "/sales/{$done['id']}/return", ['method' => 'cash'])->assertOk()->assertJsonPath('data.returned', true);
        $api('POST', "/sales/{$done['id']}/return", ['method' => 'cash'])->assertStatus(422);
        $this->assertSame(4, $stock());

        $api('GET', '/sales')->assertJsonPath('data.count', 1)->assertJsonPath('data.total', 457)->assertJsonCount(2, 'data.sales');
        $api('POST', '/close', ['closing_cash' => 450])->assertOk()->assertJsonPath('data.expected_cash', 457)->assertJsonPath('data.difference', -7);
        $api('GET', '')->assertJsonPath('data.session', null);

        tenancy()->runAs($shop, function () use ($due) {
            $order = Order::find($due['id']);
            $this->assertSame(['pos', 'delivered', 'completed'], [$order->source, $order->order_status, $order->payment_status]);
        });
    }

    public function test_only_professional_and_only_with_permission_and_only_the_own_shop(): void
    {
        $shop  = $this->makeTenant('pos-b', 'active', 'pro');
        $other = $this->makeTenant('pos-c', 'active', 'pro');
        $basic = $this->makeTenant('pos-d', 'active', 'medium');
        foreach ([$shop, $other, $basic] as $one) {
            $this->makeOwner($one);
        }
        $this->makeStaff($shop, ['pos-view']);
        $foreign = tenancy()->runAs($other, fn () => Product::create(['name' => 'Theirs', 'regular_price' => 10, 'quantity' => 9, 'status' => 'active']));

        $staff = $this->loginToken($shop, 'staff@shop.test');
        $this->freshAuth()->withToken($staff)->getJson($this->shopUrl($shop, 'api/v1/pos'))->assertOk();
        $this->freshAuth()->withToken($staff)->postJson($this->shopUrl($shop, 'api/v1/pos/open'), ['opening_cash' => 0])->assertForbidden();
        $this->freshAuth()->withToken($this->loginToken($basic))->getJson($this->shopUrl($basic, 'api/v1/pos'))->assertForbidden();

        $owner = $this->loginToken($shop);
        $this->freshAuth()->withToken($owner)->postJson($this->shopUrl($shop, 'api/v1/pos/open'), ['opening_cash' => 0])->assertOk();
        $this->freshAuth()->withToken($owner)->postJson($this->shopUrl($shop, 'api/v1/pos/sales'), ['token' => (string) Str::uuid(), 'items' => [['product_id' => $foreign->id, 'quantity' => 1]], 'payments' => [['method' => 'cash', 'amount' => 10]]])->assertStatus(422);
        $this->assertSame(9, (int) tenancy()->runAs($other, fn () => Product::find($foreign->id)->quantity));
    }
}
