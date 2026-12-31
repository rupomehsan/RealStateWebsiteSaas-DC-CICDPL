<?php

namespace Tests\Feature\Saas;

use Modules\Management\OrderManagement\Order\Database\Models\Model as Order;
use Modules\Management\OrderManagement\Order\Database\Models\OrderItemModel as Item;
use Modules\Management\ProductManagement\Product\Database\Models\Model as Product;
use Modules\Management\ProductManagement\ProductCategory\Database\Models\Model as Category;
use Tests\TenancyTestCase;

/** Profit calculator: every shop keeps its own numbers, and can start from its own goods */
class ProfitPlanTest extends TenancyTestCase
{
    private function plan(array $more = []): array
    {
        return $more + ['setup' => [['name' => 'Decoration', 'amount' => 400000]], 'monthly' => [['key' => 'rent', 'name' => 'Rent', 'amount' => 9000], ['key' => 'ads', 'name' => 'Ads', 'amount' => '']],
            'products' => [['name' => 'Abaya', 'stock' => 50, 'cost' => 1500, 'price' => '', 'sold' => 12]], 'years' => 5, 'extra' => 90, 'target' => '', 'discount' => 0];
    }

    public function test_a_shop_keeps_its_own_plan(): void
    {
        [$a, $b] = [$this->makeTenant('pp-a'), $this->makeTenant('pp-b')];
        $this->makeOwner($a);
        $this->makeOwner($b);
        [$ta, $tb] = [$this->loginToken($a), $this->loginToken($b)];
        $url = 'api/v1/profit-plan';

        $this->freshAuth()->getJson($this->shopUrl($a, $url))->assertUnauthorized();
        $this->freshAuth()->withToken($ta)->getJson($this->shopUrl($a, $url))->assertOk()->assertJsonPath('data.plan', null);
        $this->freshAuth()->withToken($ta)->postJson($this->shopUrl($a, $url), $this->plan())->assertOk();
        $this->freshAuth()->withToken($ta)->postJson($this->shopUrl($a, $url), $this->plan(['years' => 7]))->assertOk();      // one plan, written over
        $this->freshAuth()->withToken($ta)->postJson($this->shopUrl($a, $url), $this->plan(['extra' => -5]))->assertStatus(422);
        $this->freshAuth()->withToken($ta)->postJson($this->shopUrl($a, $url), $this->plan(['discount' => 95]))->assertStatus(422);

        $this->freshAuth()->withToken($ta)->getJson($this->shopUrl($a, $url))->assertJsonPath('data.plan.years', 7)->assertJsonPath('data.plan.products.0.name', 'Abaya');
        $this->freshAuth()->withToken($tb)->getJson($this->shopUrl($b, $url))->assertOk()->assertJsonPath('data.plan', null);
    }

    public function test_goods_come_from_the_shop_by_category(): void
    {
        [$a, $b] = [$this->makeTenant('pp-c'), $this->makeTenant('pp-d')];
        $this->makeOwner($a);
        tenancy()->runAs($b, fn () => Product::create(['name' => 'Theirs', 'regular_price' => 10, 'quantity' => 99, 'status' => 'active']));
        tenancy()->runAs($a, function () {
            $cat  = Category::create(['category_name' => 'Abaya', 'status' => 'active']);
            $one  = Product::create(['name' => 'One', 'category_id' => $cat->id, 'regular_price' => 3000, 'avg_cost_price' => 1000, 'quantity' => 30, 'status' => 'active']);
            Product::create(['name' => 'Two', 'category_id' => $cat->id, 'regular_price' => 4000, 'sales_price' => 3400, 'last_purchase_price' => 2000, 'quantity' => 10, 'status' => 'active']);
            Product::create(['name' => 'No cost', 'regular_price' => 500, 'quantity' => 5, 'status' => 'active']);
            Product::create(['name' => 'Off', 'regular_price' => 500, 'quantity' => 5, 'status' => 'inactive']);
            foreach (['pending', 'cancelled'] as $status) {
                $order = Order::create(['customer_name' => 'K', 'customer_phone' => '01700000000', 'delivery_address' => 'Dhaka', 'subtotal' => 10, 'shipping_charge' => 0, 'total_amount' => 10, 'order_status' => $status]);
                Item::create(['order_id' => $order->id, 'product_id' => $one->id, 'product_name' => 'One', 'quantity' => 10, 'unit_price' => 3000, 'total_price' => 30000]);
            }
        });

        $this->freshAuth()->withToken($this->loginToken($a))->getJson($this->shopUrl($a, 'api/v1/profit-plan/from-shop'))->assertOk()
            // (1000 × 40 + 2000 × 10) ÷ 50 and (3000 × 40 + 3400 × 10) ÷ 50
            ->assertExactJson(['status' => 'success', 'statusCode' => 200, 'data' => ['without_cost' => 1, 'products' => [
                ['name' => 'Abaya', 'stock' => 40, 'cost' => 1200, 'price' => 3080, 'sold' => 10],
                ['name' => null, 'stock' => 5, 'cost' => null, 'price' => 500, 'sold' => 0],
            ]]]);
    }
}
