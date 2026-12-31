<?php

namespace Tests\Feature\Saas;

use App\Support\Steadfast;
use Illuminate\Support\Facades\Http;
use Modules\Management\OrderManagement\Order\Database\Models\Model as Order;
use Tests\TenancyTestCase;

class CourierTest extends TenancyTestCase
{
    private function order(array $data = []): Order
    {
        return Order::create($data + ['order_number' => 'ORD-' . uniqid(), 'customer_name' => 'Rahim', 'customer_phone' => '+88 01712-345678', 'delivery_address' => 'House 1, Dhaka', 'total_amount' => 950, 'order_status' => 'pending', 'payment_status' => 'pending']);
    }

    public function test_keys_are_checked_kept_secret_and_an_order_is_booked_once(): void
    {
        $shop = $this->makeTenant('courier-a', 'active', 'basic');
        $this->makeOwner($shop);
        $token = $this->loginToken($shop);
        $api   = fn (string $method, string $path, array $data = []) => $this->freshAuth()->withToken($token)->json($method, $this->shopUrl($shop, "api/v1/$path"), $data);
        $status = 'pending';
        Http::fake(function ($r) use (&$status) {
            if ($r->header('Api-Key')[0] !== 'good-key-1234') {
                return Http::response(['message' => 'Unauthorized'], 401);
            }

            return match (true) {
                str_ends_with($r->url(), 'get_balance')  => Http::response(['status' => 200, 'current_balance' => 500]),
                str_ends_with($r->url(), 'create_order') => Http::response(['status' => 200, 'consignment' => ['consignment_id' => 77, 'tracking_code' => 'TRK77', 'status' => 'in_review']]),
                default                                  => Http::response(['status' => 200, 'delivery_status' => $status]),
            };
        });

        $order = tenancy()->runAs($shop, fn () => $this->order());
        $api('POST', "orders/{$order->slug}/courier/send", ['courier' => 'steadfast', 'cod' => 950])->assertStatus(422);
        $api('POST', 'courier/save', ['api_key' => 'bad', 'secret_key' => 'x'])->assertStatus(422);
        $api('POST', 'courier/save', ['api_key' => 'good-key-1234', 'secret_key' => 'secret-5678'])->assertOk()->assertJsonPath('data.balance', 500);

        foreach ([$api('GET', 'website-settings?get_all=1&limit=500'), $api('GET', 'courier')] as $answer) {
            $answer->assertOk()->assertDontSee('good-key')->assertDontSee('steadfast_');
        }

        $api('POST', "orders/{$order->slug}/courier/send", ['courier' => 'steadfast', 'cod' => 950])->assertOk()->assertJsonPath('data.courier_tracking_code', 'TRK77');
        $api('POST', "orders/{$order->slug}/courier/send", ['courier' => 'steadfast', 'cod' => 950])->assertStatus(409);
        Http::assertSent(fn ($r) => str_ends_with($r->url(), 'create_order') && $r['recipient_phone'] === '01712345678' && $r['cod_amount'] == 950 && $r['invoice'] === $order->order_number);

        $status = 'delivered';
        $this->artisan('saas:sync-courier')->assertSuccessful();
        tenancy()->runAs($shop, function () use ($order) {
            $order = Order::find($order->id);
            $this->assertSame(['delivered', 'completed', 'delivered'], [$order->order_status, $order->payment_status, $order->courier_status]);
        });
    }

    public function test_the_shop_can_deliver_itself_and_a_bad_phone_is_refused(): void
    {
        $shop = $this->makeTenant('courier-b');
        $this->makeOwner($shop);
        $token = $this->loginToken($shop);
        $post  = fn (string $path, array $data = []) => $this->freshAuth()->withToken($token)->postJson($this->shopUrl($shop, "api/v1/orders/$path"), $data);
        Http::fake();
        [$own, $bad] = tenancy()->runAs($shop, function () {
            Steadfast::saveKeys('a', 'b');

            return [$this->order(), $this->order(['customer_phone' => '123'])];
        });

        $post("{$own->slug}/courier/send", ['courier' => 'self', 'person' => 'Karim'])->assertOk()->assertJsonPath('data.order_status', 'shipped');
        $post("{$own->slug}/courier/cancel")->assertOk()->assertJsonPath('data.courier', null)->assertJsonPath('data.order_status', 'processing');
        $post("{$bad->slug}/courier/send", ['courier' => 'steadfast', 'cod' => 100])->assertStatus(422);
        tenancy()->runAs($shop, fn () => $this->assertNull(Order::find($bad->id)->courier, 'a refused parcel can be sent again'));
        Http::assertNothingSent();
        $this->assertSame('01712345678', Steadfast::phone('০১৭১২-৩৪৫৬৭৮'));
    }
}
