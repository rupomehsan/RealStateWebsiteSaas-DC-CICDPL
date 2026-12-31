<?php

namespace Tests\Feature\Saas;

use App\Jobs\SendFacebookPurchase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;
use Modules\Management\DeliveryManagement\DeliveryArea\Database\Models\Model as DeliveryArea;
use Modules\Management\MarketingManagement\Marketing\Database\Models\Config;
use Modules\Management\MarketingManagement\Marketing\Database\Models\Lead;
use Modules\Management\OrderManagement\Order\Database\Models\Model as Order;
use Modules\Management\ProductManagement\Product\Database\Models\Model as Product;
use Tests\TenancyTestCase;

/** Marketing tools: every package gets all of them. */
class MarketingTest extends TenancyTestCase
{
    private function shopWithProduct(string $slug, string $plan)
    {
        $shop = $this->makeTenant($slug, 'active', $plan);
        $this->makeOwner($shop);
        $product = tenancy()->runAs($shop, function () {
            DeliveryArea::create(['area_name' => 'Dhaka', 'delivery_charge' => 60, 'status' => 'active']);
            return Product::create(['name' => 'Watch', 'regular_price' => 100, 'status' => 'active']);
        });
        return [$shop, $product];
    }

    public function test_every_package_can_save_settings_and_secret_stays_server_side(): void
    {
        foreach (['basic', 'medium', 'pro'] as $i => $plan) {
            [$shop] = $this->shopWithProduct("mk-$plan", $plan);
            $token = $this->loginToken($shop);

            $this->freshAuth()->withToken($token)->postJson($this->shopUrl($shop, 'api/v1/marketing/settings'), [
                'settings' => ['facebook_pixel_id' => '12345', 'tiktok_pixel_id' => 'TT1', 'whatsapp_number' => '8801700000000'],
                'secrets'  => ['fb_capi_token' => 'SECRET-TOKEN'],
            ])->assertOk()->assertJsonPath('data.secrets_set.fb_capi_token', true);

            $admin = $this->freshAuth()->withToken($token)->getJson($this->shopUrl($shop, 'api/v1/marketing/settings'))->assertOk();
            $this->assertStringNotContainsString('SECRET-TOKEN', $admin->getContent());

            $public = $this->freshAuth()->getJson($this->shopUrl($shop, 'api/v1/public/marketing-config'))->assertOk();
            $public->assertJsonPath('data.facebook_pixel_id', '12345');
            $this->assertStringNotContainsString('SECRET-TOKEN', $public->getContent());
        }
    }

    public function test_public_settings_hide_mail_secrets_from_visitors(): void
    {
        [$shop] = $this->shopWithProduct('mk-sec', 'basic');
        tenancy()->runAs($shop, function () {
            $m = \Modules\Management\SettingManagement\WebsiteSettings\Database\Models\Model::create(['title' => 'mail_password', 'status' => 'active']);
            $m->setting_values()->create(['value' => 'HUNTER2']);
        });
        $r = $this->freshAuth()->getJson($this->shopUrl($shop, 'api/v1/public/website-settings?get_all=1'))->assertOk();
        $this->assertStringNotContainsString('HUNTER2', $r->getContent());
    }

    public function test_order_keeps_attribution_converts_lead_and_sends_capi(): void
    {
        Bus::fake([SendFacebookPurchase::class]);
        [$shop, $product] = $this->shopWithProduct('mk-ord', 'basic');

        $this->postJson($this->shopUrl($shop, 'api/v1/public/lead'), ['phone' => '01700000000', 'attribution' => ['utm_source' => 'facebook']])->assertOk();

        $this->postJson($this->shopUrl($shop, 'api/v1/public/place-order'), [
            'customer_name' => 'C', 'customer_phone' => '01700000000', 'delivery_address' => 'D', 'shipping_charge' => 60,
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
            'attribution' => ['utm_source' => 'facebook', 'utm_campaign' => 'eid', 'fbclid' => 'abc', 'evil' => 'x'],
        ])->assertCreated();

        tenancy()->runAs($shop, function () {
            $o = Order::first();
            $this->assertSame('facebook', $o->utm_source);
            $this->assertSame('eid', $o->utm_campaign);
            $this->assertSame('converted', Lead::first()->status);
        });
        Bus::assertDispatched(SendFacebookPurchase::class);

        $token = $this->loginToken($shop);
        $rep = $this->freshAuth()->withToken($token)->getJson($this->shopUrl($shop, 'api/v1/marketing/report'))->assertOk();
        $rep->assertJsonPath('data.rows.0.name', 'facebook')->assertJsonPath('data.total_orders', 1);
    }

    public function test_capi_job_posts_hashed_purchase_with_dedupe_id(): void
    {
        Http::fake(['graph.facebook.com/*' => Http::response(['events_received' => 1])]);
        [$shop, $product] = $this->shopWithProduct('mk-capi', 'basic');
        $orderId = tenancy()->runAs($shop, function () {
            $c = Config::current();
            $c->data = ['facebook_pixel_id' => '999'];
            $c->secrets = encrypt(json_encode(['fb_capi_token' => 'TOK']));
            $c->save();
            return Order::create(['order_number' => 'ORD-X', 'customer_name' => 'A B', 'customer_phone' => '01700000000', 'delivery_address' => 'x',
                'subtotal' => 100, 'shipping_charge' => 0, 'discount_amount' => 0, 'total_amount' => 100, 'status' => 'active'])->id;
        });
        tenancy()->runAs($shop, fn () => (new SendFacebookPurchase($orderId))->handle());

        Http::assertSent(function ($req) {
            $e = $req['data'][0];
            return str_contains($req->url(), '/999/events') && $e['event_id'] === 'ORD-X' && $e['event_name'] === 'Purchase'
                && strlen($e['user_data']['ph'][0]) === 64;
        });
    }

    public function test_catalog_feed_lists_active_products(): void
    {
        [$shop] = $this->shopWithProduct('mk-feed', 'medium');
        $xml = $this->getJson($this->shopUrl($shop, 'api/v1/public/catalog-feed'))->assertOk()->getContent();
        $this->assertStringContainsString('<g:id>', $xml);
        $this->assertStringContainsString('Watch', $xml);
    }

    private function order($shop, array $items, array $more = [])
    {
        return $this->freshAuth()->postJson($this->shopUrl($shop, 'api/v1/public/place-order'), $more + [
            'customer_name' => 'C', 'customer_phone' => '01700000000', 'delivery_address' => 'D', 'shipping_charge' => 60,
            'items' => array_map(fn ($id) => ['product_id' => $id, 'quantity' => 1], $items),
        ]);
    }

    public function test_promo_limits_are_kept(): void
    {
        [$shop, $watch] = $this->shopWithProduct('mk-promo', 'pro');
        $token = $this->loginToken($shop);
        $say   = fn (string $path, array $body = []) => $this->freshAuth()->withToken($token)->postJson($this->shopUrl($shop, "api/v1/marketing/promos$path"), $body);

        $say('', ['code' => 'one time', 'type' => 'fixed', 'value' => 10])->assertStatus(422);
        $id = $say('', ['code' => 'eid10', 'type' => 'percentage', 'value' => 10, 'uses' => 2, 'each' => 1])->assertCreated()->json('data.id');
        $say('', ['code' => 'EID10', 'type' => 'fixed', 'value' => 10])->assertStatus(422);

        $this->order($shop, [$watch->id], ['promo_code_used' => 'eid10'])->assertCreated()->assertJsonPath('total_amount', 150);
        // the same buyer, the number written in another way
        $this->order($shop, [$watch->id], ['promo_code_used' => 'EID10', 'customer_phone' => '+8801700-000000'])->assertStatus(422)->assertJsonPath('promo', 'used_up');
        $this->order($shop, [$watch->id], ['promo_code_used' => 'EID10', 'customer_phone' => '01700000001'])->assertCreated();
        $this->order($shop, [$watch->id], ['promo_code_used' => 'EID10', 'customer_phone' => '01700000002'])->assertStatus(422);
        $this->assertSame(2, tenancy()->runAs($shop, fn () => Order::count()));

        // a cancelled order gives its use back
        tenancy()->runAs($shop, fn () => Order::latest('id')->first()->update(['order_status' => 'cancelled']));
        $this->order($shop, [$watch->id], ['promo_code_used' => 'EID10', 'customer_phone' => '01700000002'])->assertCreated();

        $row = $this->freshAuth()->withToken($token)->getJson($this->shopUrl($shop, 'api/v1/marketing/promos'))->assertOk()->json('data.items.0');
        $this->assertSame([2, 'used_up', 300, 20], [$row['used'], $row['state'], (int) $row['sales'], (int) $row['given']]);
        $say("/$id", ['code' => 'EID20', 'type' => 'fixed', 'value' => 10])->assertStatus(422);      // used already, so the name stays

        // another shop sees and changes nothing of it
        [$other] = $this->shopWithProduct('mk-promo2', 'pro');
        $theirs = $this->loginToken($other);
        $this->freshAuth()->withToken($theirs)->getJson($this->shopUrl($other, 'api/v1/marketing/promos'))->assertOk()->assertJsonCount(0, 'data.items');
        $this->freshAuth()->withToken($theirs)->postJson($this->shopUrl($other, "api/v1/marketing/promos/$id/delete"))->assertNotFound();
        [$basic] = $this->shopWithProduct('mk-promo3', 'basic');
        $this->freshAuth()->withToken($this->loginToken($basic))->getJson($this->shopUrl($basic, 'api/v1/marketing/promos'))->assertForbidden();
    }

    public function test_promo_for_a_category_and_for_some_days(): void
    {
        [$shop, $watch] = $this->shopWithProduct('mk-cat', 'pro');
        $token = $this->loginToken($shop);
        [$parent, $borka] = tenancy()->runAs($shop, function () {
            $parent = \Modules\Management\ProductManagement\ProductCategory\Database\Models\Model::create(['category_name' => 'Borka', 'status' => 'active']);
            $child  = \Modules\Management\ProductManagement\ProductCategory\Database\Models\Model::create(['category_name' => 'Koti', 'parent_category_id' => $parent->id, 'status' => 'active']);
            return [$parent, Product::create(['name' => 'Koti borka', 'regular_price' => 1000, 'category_id' => $child->id, 'status' => 'active'])];
        });
        $save = fn (array $body) => $this->freshAuth()->withToken($token)->postJson($this->shopUrl($shop, 'api/v1/marketing/promos'), $body + ['type' => 'percentage', 'value' => 10]);
        $save(['code' => 'KOTI', 'categories' => [$parent->id]])->assertCreated();
        $today = \App\Support\Crm::today();
        $save(['code' => 'TODAY', 'first' => $today, 'last' => $today])->assertCreated();
        $save(['code' => 'LATER', 'first' => date('Y-m-d', strtotime("$today +2 days"))])->assertCreated();

        $try = fn (string $code, array $items) => $this->freshAuth()->postJson($this->shopUrl($shop, 'api/v1/public/apply-promo'), ['code' => $code, 'subtotal' => array_sum(array_column($items, 'total_price')), 'items' => $items]);
        $w = ['product_id' => $watch->id, 'total_price' => 100];
        $b = ['product_id' => $borka->id, 'total_price' => 1000];
        $try('KOTI', [$w])->assertStatus(422);
        $try('KOTI', [$w, $b])->assertOk()->assertJsonPath('discount', 100);
        $try('TODAY', [$w])->assertOk()->assertJsonPath('discount', 10);
        $try('LATER', [$w])->assertStatus(422);
        $this->order($shop, [$watch->id, $borka->id], ['promo_code_used' => 'KOTI'])->assertCreated()->assertJsonPath('total_amount', 1060);
    }

    public function test_report_shows_what_became_of_the_orders(): void
    {
        [$shop, $watch] = $this->shopWithProduct('mk-rep', 'pro');
        foreach (['fb', 'Facebook', 'ig', null] as $i => $source) {
            $this->order($shop, [$watch->id], ['customer_phone' => "0170000001$i", 'attribution' => ['utm_source' => $source]])->assertCreated();
        }
        tenancy()->runAs($shop, function () {
            [$a, $b] = Order::oldest('id')->get()->all();
            $a->update(['order_status' => 'delivered']);
            $b->update(['order_status' => 'returned']);
            Order::latest('id')->first()->replicate()->fill(['order_number' => 'POS-1', 'source' => 'pos'])->save();
        });
        $rows = collect($this->freshAuth()->withToken($this->loginToken($shop))->getJson($this->shopUrl($shop, 'api/v1/marketing/report'))->assertOk()->json('data.rows'))->keyBy('name');
        $this->assertSame([2, 1, 1, 0, 160], [$rows['facebook']['orders'], $rows['facebook']['delivered'], $rows['facebook']['returned'], $rows['facebook']['waiting'], (int) $rows['facebook']['sold']]);
        $this->assertSame([1, 1], [$rows['instagram']['orders'], $rows['direct']['orders']]);
    }

    public function test_unfinished_orders_can_be_followed_up(): void
    {
        [$shop, $watch] = $this->shopWithProduct('mk-unf', 'pro');
        $token = $this->loginToken($shop);
        $lead  = fn (string $phone) => $this->freshAuth()->postJson($this->shopUrl($shop, 'api/v1/public/lead'), ['phone' => $phone, 'name' => 'Rina', 'product_name' => 'Watch'])->assertOk();
        $list  = fn (string $tab) => $this->freshAuth()->withToken($token)->getJson($this->shopUrl($shop, "api/v1/marketing/unfinished?tab=$tab"))->assertOk()->json('data.items');

        $lead('01700000005');
        $this->assertCount(0, $list('new'));                         // may still be writing
        tenancy()->runAs($shop, fn () => Lead::query()->toBase()->update(['created_at' => now()->subHour()]));
        $this->assertSame(['01700000005', 'Watch'], [$list('new')[0]['phone'], $list('new')[0]['products']]);

        $id = $list('new')[0]['id'];
        $today = \App\Support\Crm::today();
        $this->freshAuth()->withToken($token)->postJson($this->shopUrl($shop, "api/v1/marketing/unfinished/$id"), ['action' => 'follow', 'next_date' => $today, 'why' => 'Watch'])->assertOk();
        $this->assertCount(0, $list('new'));
        $calls = fn () => $this->freshAuth()->withToken($token)->getJson($this->shopUrl($shop, 'api/v1/crm/follow-ups'))->assertOk()->json('data.items');
        $this->assertSame('01700000005', $calls()[0]['customer']['phone']);

        // they order after all: off both lists, and the late phone number of an order makes no new lead
        $this->order($shop, [$watch->id], ['customer_phone' => '01700000005'])->assertCreated();
        $this->assertCount(0, $calls());
        $this->assertCount(1, $list('converted'));
        $lead('01700000005');
        $this->assertSame(1, tenancy()->runAs($shop, fn () => Lead::count()));

        [$other] = $this->shopWithProduct('mk-unf2', 'pro');
        $this->freshAuth()->withToken($this->loginToken($other))->postJson($this->shopUrl($other, "api/v1/marketing/unfinished/$id"), ['action' => 'drop'])->assertNotFound();
        [$basic] = $this->shopWithProduct('mk-unf3', 'medium');
        $this->freshAuth()->withToken($this->loginToken($basic))->getJson($this->shopUrl($basic, 'api/v1/marketing/unfinished'))->assertForbidden();
    }

    public function test_feed_links_to_the_page_of_the_product(): void
    {
        [$shop, $watch] = $this->shopWithProduct('mk-link', 'pro');
        $slug = tenancy()->runAs($shop, fn () => $watch->fresh()->slug);
        $this->assertStringContainsString("/product/$slug</link>", $this->getJson($this->shopUrl($shop, 'api/v1/public/catalog-feed'))->assertOk()->getContent());
    }
}
