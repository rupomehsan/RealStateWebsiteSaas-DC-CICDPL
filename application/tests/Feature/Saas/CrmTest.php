<?php

namespace Tests\Feature\Saas;

use App\Support\AdminBell;
use App\Support\Crm;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Modules\Management\CrmManagement\ContactRequest\Database\Models\Model as Message;
use Modules\Management\CustomerManagement\Customer\Database\Models\Model as Customer;
use Modules\Management\OrderManagement\Order\Database\Models\Model as Order;
use Tests\TenancyTestCase;

/** Customers made from orders by phone number, their groups, calls and messages */
class CrmTest extends TenancyTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function api($shop, string $email = 'owner@shop.test'): \Closure
    {
        $token = $this->loginToken($shop, $email);

        return fn (string $method, string $path, array $data = []) => $this->freshAuth()->withToken($token)->json($method, $this->shopUrl($shop, "api/v1/crm/$path"), $data);
    }

    private function order(string $phone, array $more = []): Order
    {
        return Order::create($more + ['order_number' => uniqid('O'), 'customer_name' => 'Rina', 'customer_phone' => $phone, 'delivery_address' => 'Road 1', 'subtotal' => 500, 'total_amount' => 500, 'payment_method' => 'cod', 'payment_status' => 'pending', 'order_status' => 'delivered', 'source' => 'website']);
    }

    public function test_orders_make_one_customer_per_phone_number(): void
    {
        $shop = $this->makeTenant('crm-a');
        $this->makeOwner($shop);
        $api = $this->api($shop);
        tenancy()->runAs($shop, function () {
            $this->order('01712345678');
            $this->order('+880 1712-345678', ['total_amount' => 300]);
            $this->order('০১৭১২৩৪৫৬৭৮', ['total_amount' => 900, 'order_status' => 'cancelled']);
            $this->order('01712345678', ['total_amount' => 50, 'order_status' => 'pending']);
            $this->order('01899999999', ['customer_name' => 'Karim', 'source' => 'pos', 'total_amount' => 400]);
            $this->order('', ['customer_name' => null]);
        });

        $list = $api('GET', 'customers')->assertOk()->assertJsonCount(2, 'data.items')->json('data.items');
        $rina = collect($list)->firstWhere('name', 'Rina');
        $this->assertSame(['01712345678', 3, 'regular'], [$rina['phone'], $rina['orders_count'], $rina['segment']]);
        $this->assertEquals(800, $rina['bought'], 'only what was delivered');
        $karim = collect($list)->firstWhere('name', 'Karim');
        $this->assertEquals(400, $karim['due'], 'an unpaid counter sale');
        $this->assertSame('new', $karim['segment']);

        $api('GET', 'customers?q=' . urlencode('+8801712345678'))->assertJsonCount(1, 'data.items');
        $api('GET', 'customers?segment=due')->assertJsonCount(1, 'data.items')->assertJsonPath('data.items.0.name', 'Karim');
        $api('GET', "customers/{$rina['id']}")->assertOk()->assertJsonCount(4, 'data.orders')->assertJsonPath('data.from', 'website')->assertJsonPath('data.address', 'Road 1');

        // by hand: the same number is refused
        $api('POST', 'customers', ['name' => 'Again', 'phone' => '8801712345678'])->assertStatus(422)->assertJsonValidationErrors('phone');
        $api('POST', 'customers', ['name' => 'Bad', 'phone' => '12'])->assertStatus(422);
        $id = $api('POST', 'customers', ['name' => 'Salma', 'phone' => '01511111111'])->assertCreated()->json('data.id');
        $api('GET', 'customers?segment=none')->assertJsonPath('data.items.0.id', $id);

        // deleted, then buying again: the same customer comes back
        $api('POST', "customers/{$rina['id']}/delete")->assertOk();
        $api('GET', 'customers?q=Rina')->assertJsonCount(0, 'data.items');
        tenancy()->runAs($shop, fn () => $this->order('01712345678'));
        $api('GET', 'customers?q=Rina')->assertJsonPath('data.items.0.id', $rina['id'])->assertJsonPath('data.items.0.orders_count', 4);
    }

    public function test_orders_from_before_are_added_and_long_unseen_customers_are_marked(): void
    {
        $shop = $this->makeTenant('crm-old');
        $this->makeOwner($shop);
        tenancy()->runAs($shop, function () {
            $order = $this->order('01712345678');
            DB::table('customers')->where('tenant_id', tenancy()->id())->delete();
            DB::table('orders')->where('id', $order->id)->update(['customer_id' => null, 'created_at' => now()->subDays(200), 'updated_at' => now()->subDays(200)]);
        });
        $this->artisan('saas:crm')->assertSuccessful();
        $api = $this->api($shop);
        $api('GET', 'customers')->assertJsonCount(1, 'data.items')->assertJsonPath('data.items.0.segment', 'away');
        $api('GET', 'groups')->assertJsonPath('data.auto.away', 1)->assertJsonPath('data.auto.new', 0)->assertJsonPath('data.own.0.title', 'VIP');
        tenancy()->runAs($shop, fn () => $this->assertTrue(Order::first()->updated_at->lt(now()->subDays(199)), 'the order itself is not touched'));
    }

    public function test_groups_calls_and_the_reminder(): void
    {
        Carbon::setTestNow(Carbon::parse('2027-01-10 05:00:00'));               // 11 in the morning in Dhaka
        $shop = $this->makeTenant('crm-b');
        $this->makeOwner($shop);
        $api = $this->api($shop);
        $id  = $api('POST', 'customers', ['name' => 'Rina', 'phone' => '01712345678'])->json('data.id');

        $vip = $api('GET', 'groups')->json('data.own.0.id');
        $api('POST', 'groups', ['title' => 'VIP'])->assertStatus(422);
        $api('POST', "customers/$id", ['only_group' => true, 'group' => $vip])->assertOk();
        $api('GET', "customers?group=$vip")->assertJsonCount(1, 'data.items')->assertJsonPath('data.items.0.group', 'VIP');
        $api('POST', "groups/$vip/delete")->assertOk();
        $api('GET', 'customers')->assertJsonPath('data.items.0.group', null);

        $api('POST', "customers/$id/notes", ['text' => 'Wants black', 'next_date' => '2027-01-09'])->assertStatus(422);
        $api('POST', "customers/$id/notes", ['text' => 'Wants black', 'next_date' => '2027-01-12', 'why' => 'New stock'])->assertCreated();
        $api('GET', 'follow-ups')->assertJsonCount(0, 'data.items')->assertJsonPath('data.counts.later', 1);
        $this->artisan('saas:crm');
        $bells = fn () => AdminBell::of($shop->id)->where('type', AdminBell::FOLLOW_UP)->count();
        $this->assertSame(0, $bells());

        // the day comes: one bell, also when the command runs again
        Carbon::setTestNow(Carbon::parse('2027-01-11 19:00:00'));               // one at night: too early to ring
        $this->artisan('saas:crm');
        $this->assertSame(0, $bells());
        Carbon::setTestNow(Carbon::parse('2027-01-12 04:00:00'));
        $this->artisan('saas:crm');
        $this->artisan('saas:crm');
        $this->assertSame(1, $bells());

        $api  = $this->api($shop);
        $call = $api('GET', 'follow-ups')->assertJsonPath('data.items.0.why', 'New stock')->assertJsonPath('data.items.0.last_note', 'Wants black')->json('data.items.0.id');
        $api('POST', "follow-ups/$call", ['action' => 'done', 'text' => 'Will come', 'next_date' => '2027-01-20'])->assertOk();
        $api('POST', "follow-ups/$call", ['action' => 'done'])->assertStatus(404);
        $api('GET', "customers/$id")->assertJsonCount(2, 'data.notes')->assertJsonPath('data.notes.0.text', 'Will come')->assertJsonPath('data.calls.0.date', '2027-01-20');
        $api('GET', 'follow-ups?tab=done')->assertJsonCount(1, 'data.items');
    }

    public function test_a_message_from_the_website(): void
    {
        $shop = $this->makeTenant('crm-c');
        $this->makeOwner($shop);
        tenancy()->runAs($shop, fn () => $this->order('01712345678'));
        $url = $this->shopUrl($shop, 'contact');
        $this->get($url)->assertOk()->assertInertia(fn ($p) => $p->component('Themes/Business/Contact', false));
        $words = ['name' => 'Rina', 'phone' => '+8801712345678', 'topic' => 'complaint', 'message' => 'The dress is torn'];
        $this->post($url, ['phone' => '12'] + $words)->assertSessionHasErrors('phone');
        $this->post($url, $words)->assertSessionHasNoErrors();
        $this->post($url, $words + ['website' => 'http://spam'])->assertSessionHasNoErrors();

        $api = $this->api($shop);
        $m   = $api('GET', 'messages')->assertJsonCount(1, 'data.items')->assertJsonPath('data.counts.not_served', 1)->json('data.items.0');
        $this->assertSame(1, AdminBell::of($shop->id)->where('type', AdminBell::MESSAGE)->count());
        $this->assertNotNull($m['customer_id'], 'known by the number');
        $api('POST', "messages/{$m['id']}", ['stage' => 'in_progress', 'admin_note' => 'Called'])->assertOk();
        $api('GET', 'messages?stage=in_progress')->assertJsonPath('data.items.0.admin_note', 'Called');
        $api('POST', "messages/{$m['id']}", ['stage' => 'served'])->assertOk();
        $api('GET', 'messages')->assertJsonPath('data.items.0.stage', 'served')->assertJsonPath('data.items.0.admin_note', 'Called');

        $new = tenancy()->runAs($shop, fn () => Message::create(['name' => 'New', 'phone' => '01922222222', 'message' => 'hello'])->id);
        $id  = $api('POST', "messages/$new/customer")->assertCreated()->json('data.id');
        $this->assertSame($id, $api('POST', "messages/$new/customer")->json('data.id'));
    }

    public function test_a_new_account_is_the_known_customer_but_learns_nothing(): void
    {
        $shop = $this->makeTenant('crm-d');
        tenancy()->runAs($shop, function () {
            $this->order('01712345678', ['delivery_address' => 'Secret road 9']);
            $account = \App\Models\CustomerAccount::register(['name' => 'Rina A', 'phone' => '01712345678', 'password' => 'secret-1']);
            $this->assertSame(1, Customer::count());
            $this->assertSame([$account->id, null], [Customer::first()->user_id, $account->profile->address]);
        });
    }

    public function test_shops_packages_and_roles_are_kept_apart(): void
    {
        [$a, $b, $medium] = [$this->makeTenant('crm-e'), $this->makeTenant('crm-f'), $this->makeTenant('crm-g', 'active', 'medium')];
        foreach ([$a, $b, $medium] as $shop) {
            $this->makeOwner($shop);
        }
        $order = tenancy()->runAs($a, fn () => $this->order('01712345678'));
        $id    = tenancy()->runAs($a, fn () => Customer::first()->id);
        $call  = $this->api($a)('POST', 'follow-ups', ['customer_id' => $id, 'next_date' => Crm::today()])->assertCreated()->json('data.id');
        $msg   = tenancy()->runAs($a, fn () => Message::create(['name' => 'X', 'message' => 'y'])->id);

        $api = $this->api($b);
        $api('GET', 'customers')->assertOk()->assertJsonCount(0, 'data.items');
        $api('GET', "customers/$id")->assertNotFound();
        $api('POST', "customers/$id/notes", ['text' => 'x'])->assertNotFound();
        $api('POST', "customers/$id/delete")->assertNotFound();
        $api('POST', 'follow-ups', ['customer_id' => $id, 'next_date' => Crm::today()])->assertStatus(422);
        $api('POST', "follow-ups/$call", ['action' => 'drop'])->assertNotFound();
        $api('POST', "messages/$msg", ['stage' => 'served'])->assertNotFound();
        tenancy()->runAs($b, fn () => $this->order('01712345678'));
        $this->assertNotSame($id, tenancy()->runAs($b, fn () => Customer::first()->id), 'the same number in another shop is another customer');

        // a shop of another package: no page, and its orders make no customers
        $this->api($medium)('GET', 'customers')->assertForbidden();
        tenancy()->runAs($medium, fn () => [$this->order('01712345678'), $this->assertSame(0, Customer::count())]);

        // staff who may see customers but not orders
        $this->makeStaff($a, ['customer-view', 'customer-details']);
        $staff = $this->api($a, 'staff@shop.test');
        $staff('GET', "customers/$id")->assertOk()->assertJsonCount(0, 'data.orders')->assertJsonPath('data.sees_orders', false);
        $staff('POST', "customers/$id", ['only_group' => true, 'group' => null])->assertForbidden();
        $staff('GET', 'messages')->assertForbidden();
        $this->assertNotNull($order->id);
    }

    public function test_sizes_and_what_the_buyer_did_before(): void
    {
        [$shop, $other] = [$this->makeTenant('crm-h'), $this->makeTenant('crm-i')];
        $this->makeOwner($shop);
        $this->makeOwner($other);
        $now = tenancy()->runAs($shop, function () {
            $this->order('01712345678');
            $this->order('01712345678', ['order_status' => 'returned']);
            $this->order('+8801712345678', ['order_status' => 'cancelled']);
            $this->order('01799999999');

            return $this->order('01712345678', ['order_status' => 'pending'])->id;
        });
        $api = $this->api($shop);
        $id  = $api('GET', "order-history/$now")->assertOk()->assertJsonPath('data.total', 3)->assertJsonPath('data.delivered', 1)->assertJsonPath('data.returned', 1)->assertJsonPath('data.cancelled', 1)->json('data.customer.id');
        $api('POST', "customers/$id", ['name' => 'Rina', 'phone' => '01712345678', 'size' => '54', 'height' => "5'3\"", 'likes' => 'কালো'])->assertOk();
        $api('GET', "order-history/$now")->assertJsonPath('data.customer.size', '54')->assertJsonPath('data.customer.likes', 'কালো');
        $this->api($other)('GET', "order-history/$now")->assertNotFound();
    }

    public function test_calls_plan_themselves_once_and_only_for_fresh_things(): void
    {
        Carbon::setTestNow(Carbon::parse('2027-03-01 05:00:00'));
        $shop = $this->makeTenant('crm-j');
        $this->makeOwner($shop);
        tenancy()->runAs($shop, function () {
            foreach (['01700000001' => 'website', '01700000002' => 'pos'] as $phone => $source) {
                $this->order((string) $phone, ['order_status' => 'shipped', 'source' => $source])->update(['order_status' => 'delivered']);
            }
            foreach (['01700000003' => 91, '01700000004' => 300] as $phone => $days) {
                $o = $this->order((string) $phone, ['order_status' => 'confirmed']);
                DB::table('orders')->where('id', $o->id)->update(['created_at' => now()->subDays($days)]);
            }
        });
        $calls = fn () => tenancy()->runAs($shop, fn () => DB::table('customer_next_contact_dates as f')->where('f.tenant_id', $shop->id)->whereNull('f.deleted_at')->join('customers as c', 'c.id', '=', 'customer_id')->orderBy('c.phone_key')->pluck('c.phone_key')->all());

        $this->artisan('saas:crm');
        $this->assertSame(['01700000003'], $calls(), 'long unseen since yesterday, not the one from last year');
        Carbon::setTestNow(Carbon::parse('2027-03-04 06:00:00'));
        $this->artisan('saas:crm');
        $this->artisan('saas:crm');
        $this->assertSame(['01700000001', '01700000003'], $calls(), 'three days after the parcel, not for the counter');

        // taken off the list: it stays off
        $api = $this->api($shop);
        foreach ($api('GET', 'follow-ups')->assertJsonCount(2, 'data.items')->json('data.items') as $f) {
            $api('POST', "follow-ups/{$f['id']}", ['action' => 'drop'])->assertOk();
        }
        $this->artisan('saas:crm');
        $this->assertSame([], $calls());
    }

    public function test_rules_and_texts_belong_to_one_shop(): void
    {
        [$a, $b] = [$this->makeTenant('crm-k'), $this->makeTenant('crm-l')];
        $this->makeOwner($a);
        $this->makeOwner($b);
        $api = $this->api($a);
        $s   = $api('GET', 'settings')->assertJsonPath('data.rules.delivered.days', 3)->assertJsonCount(4, 'data.texts')->json('data');
        $s['rules']['delivered']['on'] = false;
        $s['rules']['away']['days'] = 60;
        $api('POST', 'settings', ['rules' => $s['rules'], 'texts' => [['title' => 'Eid', 'text' => 'Eid Mubarak {নাম}']]])->assertOk()->assertJsonPath('data.rules.away.days', 60);
        $api('POST', 'settings', ['texts' => []])->assertOk()->assertJsonCount(0, 'data.texts')->assertJsonPath('data.rules.delivered.on', false);
        $api('POST', 'settings', ['rules' => ['away' => ['on' => true, 'days' => 0, 'why' => 'x']]])->assertStatus(422);
        $this->api($b)('GET', 'settings')->assertJsonPath('data.rules.delivered.on', true)->assertJsonCount(4, 'data.texts');
        tenancy()->runAs($a, function () {
            $this->order('01700000001', ['order_status' => 'shipped'])->update(['order_status' => 'delivered']);
            DB::table('order_logs')->where('tenant_id', tenancy()->id())->update(['created_at' => now()->subDays(4)]);
            $this->assertSame(0, Crm::plan(), 'switched off');
        });
        $this->makeStaff($a, ['customer-view']);
        $this->api($a, 'staff@shop.test')('POST', 'settings', ['texts' => []])->assertForbidden();
    }
}
