<?php

namespace Tests\Feature\Saas;

use App\Events\AdminNotified;
use App\Support\AdminBell;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Modules\Management\DeliveryManagement\DeliveryArea\Database\Models\Model as DeliveryArea;
use Modules\Management\ProductManagement\Product\Database\Models\Model as Product;
use Tests\TenancyTestCase;

/** The bell: new shops for the platform, new orders for the shop, each only on its own channel. */
class AdminBellTest extends TenancyTestCase
{
    private function pusher(): void
    {
        config(['broadcasting.default' => 'pusher', 'broadcasting.connections.pusher.key' => 'pk', 'broadcasting.connections.pusher.secret' => 'top-secret',
            'broadcasting.connections.pusher.app_id' => '1', 'broadcasting.connections.pusher.options.cluster' => 'ap2']);
    }

    public function test_an_order_rings_only_in_its_own_shop(): void
    {
        Event::fake([AdminNotified::class]);
        [$a, $b] = [$this->makeTenant('bell-a'), $this->makeTenant('bell-b')];
        $this->makeOwner($a);
        $this->makeOwner($b);
        $product = tenancy()->runAs($a, function () {
            DeliveryArea::create(['area_name' => 'Dhaka', 'delivery_charge' => 60, 'status' => 'active']);

            return Product::create(['name' => 'P', 'regular_price' => 500, 'sales_price' => 450, 'status' => 'active']);
        });

        $this->postJson($this->shopUrl($a, 'api/v1/public/place-order'), [
            'customer_name' => 'Karim', 'customer_phone' => '01712345678', 'delivery_address' => 'Road 1, Dhaka', 'payment_method' => 'cod',
            'shipping_charge' => 60, 'subtotal' => 1, 'total_amount' => 1,
            'items' => [['product_id' => $product->id, 'product_name' => 'x', 'quantity' => 1, 'unit_price' => 1, 'total_price' => 1]],
        ])->assertCreated();

        Event::assertDispatched(AdminNotified::class, fn ($e) => $e->tenantId === $a->id && $e->item['type'] === 'order.placed' && str_contains($e->item['text'], 'Karim'));
        Event::assertDispatchedTimes(AdminNotified::class, 1);

        $tokenA = $this->loginToken($a);
        $list = $this->freshAuth()->withToken($tokenA)->getJson($this->shopUrl($a, 'api/v1/notifications'))->assertOk()->assertJsonPath('data.unread', 1)->json('data');
        $this->freshAuth()->withToken($tokenA)->getJson($this->shopUrl($a, 'api/v1/orders/' . $list['items'][0]['target']))->assertOk();

        // the other shop and the platform see nothing, and cannot mark it as read
        $tokenB = $this->loginToken($b);
        $this->freshAuth()->withToken($tokenB)->getJson($this->shopUrl($b, 'api/v1/notifications'))->assertJsonPath('data.unread', 0)->assertJsonCount(0, 'data.items');
        $this->freshAuth()->withToken($tokenB)->postJson($this->shopUrl($b, 'api/v1/notifications/read'), ['id' => $list['items'][0]['id']])->assertOk();
        $this->assertNull(DB::table('admin_notifications')->where('tenant_id', $a->id)->value('read_at'));

        $this->freshAuth()->withToken($tokenA)->postJson($this->shopUrl($a, 'api/v1/notifications/read'))->assertOk();
        $this->freshAuth()->withToken($tokenA)->getJson($this->shopUrl($a, 'api/v1/notifications'))->assertJsonPath('data.unread', 0)->assertJsonPath('data.items.0.read', true);
    }

    public function test_a_new_shop_rings_on_the_platform(): void
    {
        Event::fake([AdminNotified::class]);
        \Modules\Management\SaaSManagement\Tenant\Actions\RegisterTenant::execute(['shop_name' => 'Bell Shop', 'slug' => 'bell-new', 'owner_name' => 'Karim',
            'email' => 'k@bell.test', 'phone' => '01700000000', 'password' => 'secret-123', 'plan' => 'basic']);

        Event::assertDispatched(AdminNotified::class, fn ($e) => $e->tenantId === null && $e->item['type'] === 'shop.created');
        $res = $this->freshAuth()->withToken($this->platformToken())->getJson($this->platformUrl('notifications'))->assertOk();
        $this->assertStringContainsString('Bell Shop', $res->json('data.items.0.text'));
    }

    public function test_a_panel_may_listen_only_to_its_own_channel(): void
    {
        $this->pusher();
        [$a, $b] = [$this->makeTenant('bell-c'), $this->makeTenant('bell-d')];
        $this->makeOwner($a);
        $this->makeStaff($a, ['product-view'], 'nobody@shop.test');
        $this->freshAuth()->getJson($this->shopUrl($a, 'api/v1/notifications'))->assertUnauthorized();
        $this->freshAuth()->getJson($this->platformUrl('notifications'))->assertUnauthorized();
        $token = $this->loginToken($a);
        $ask = fn (string $channel, ?string $t = null) => $this->freshAuth()->withToken($t ?? $token)
            ->postJson($this->shopUrl($a, 'api/v1/notifications/auth'), ['socket_id' => '12.34', 'channel_name' => 'private-' . $channel]);

        $this->assertStringStartsWith('pk:', $ask(AdminBell::channel($a->id))->assertOk()->json('auth'));
        $ask(AdminBell::channel($b->id))->assertForbidden();
        $ask(AdminBell::channel(null))->assertForbidden();
        $ask(AdminBell::channel($a->id), $this->loginToken($a, 'nobody@shop.test'))->assertForbidden();

        $list = $this->freshAuth()->withToken($token)->getJson($this->shopUrl($a, 'api/v1/notifications'))->assertOk()->assertJsonPath('data.pusher.key', 'pk');
        $this->assertStringNotContainsString('top-secret', $list->getContent());
    }

    public function test_a_broken_pusher_never_stops_a_signup(): void
    {
        Event::listen(AdminNotified::class, fn () => throw new \RuntimeException('down'));
        AdminBell::ring(null, AdminBell::SHOP_CREATED, '1', 'x');

        $this->assertSame(1, DB::table('admin_notifications')->whereNull('tenant_id')->where('text', 'x')->count());
    }
}
