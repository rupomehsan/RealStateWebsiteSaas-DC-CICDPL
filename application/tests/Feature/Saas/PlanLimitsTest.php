<?php

namespace Tests\Feature\Saas;

use Illuminate\Support\Facades\Route;
use Modules\Management\DeliveryManagement\DeliveryArea\Database\Models\Model as DeliveryArea;
use Modules\Management\ProductManagement\Product\Database\Models\Model as Product;
use Modules\Management\SaaSManagement\Plan\Database\Models\Model as Plan;
use Tests\TenancyTestCase;

/** Plans open features; they never limit products, orders, users or storage. */
class PlanLimitsTest extends TenancyTestCase
{
    public function test_no_plan_limits_products_users_or_orders(): void
    {
        foreach (Plan::all() as $plan) {
            $this->assertEmpty(array_filter($plan->limits, fn ($value) => !is_bool($value)), $plan->slug);
        }

        $shop = $this->makeTenant('lim-a', 'active', 'basic');         // even the smallest plan
        $this->makeOwner($shop);
        $product = tenancy()->runAs($shop, function () {
            DeliveryArea::create(['area_name' => 'Dhaka', 'delivery_charge' => 60, 'status' => 'active']);

            return Product::create(['name' => 'One', 'regular_price' => 100, 'status' => 'active']);
        });
        $token = $this->loginToken($shop);

        foreach (['Two', 'Three'] as $name) {
            $this->freshAuth()->withToken($token)->postJson($this->shopUrl($shop, 'api/v1/products/store'), ['name' => $name, 'regular_price' => 10])->assertSuccessful();
        }
        $this->freshAuth()->withToken($token)->postJson($this->shopUrl($shop, 'api/v1/users/store'), [
            'name' => 'New', 'email' => 'new@test.com', 'password' => 'secret-123',
        ])->assertSuccessful();
        $this->postJson($this->shopUrl($shop, 'api/v1/public/place-order'), [
            'customer_name' => 'C', 'customer_phone' => '01700000000', 'delivery_address' => 'D', 'shipping_charge' => 60,
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertCreated();
    }

    public function test_plan_feature_middleware(): void
    {
        Route::middleware(['api', 'plan.feature:custom_domain'])->get('api/__feature-check', fn () => 'ok');
        $this->closeFeature('basic', 'custom_domain');   // a plan without the feature
        $basic = $this->makeTenant('lim-e', 'active', 'basic');
        $pro     = $this->makeTenant('lim-f', 'active', 'pro');

        $this->getJson($this->shopUrl($basic, 'api/__feature-check'))->assertForbidden()->assertJsonPath('code', 'plan_feature');
        $this->getJson($this->shopUrl($pro, 'api/__feature-check'))->assertOk();
    }
}
