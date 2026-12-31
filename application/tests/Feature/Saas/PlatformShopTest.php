<?php

namespace Tests\Feature\Saas;

use App\Tenancy\DomainVerifier;
use App\Tenancy\TenantData;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Modules\Management\ProductManagement\Product\Database\Models\Model as Product;
use Modules\Management\SaaSManagement\PlatformAdmin\Database\Models\AuditLogModel as Audit;
use Modules\Management\SaaSManagement\Tenant\Database\Models\Model as Tenant;
use Tests\TenancyTestCase;

/** The platform owner adds shops for customers, with or without the customer's own domain. */
class PlatformShopTest extends TenancyTestCase
{
    private string $token;

    /** @var array<string, string[]> host => A / CNAME answers */
    private array $dns = [];

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->withoutVite();
        config(['tenancy.server_ip' => '203.0.113.7']);
        $this->app->instance(DomainVerifier::class, new DomainVerifier(fn () => [], fn (string $host) => $this->dns[$host] ?? []));
        $this->token = $this->platformToken();
    }

    private function api(string $method, string $path, array $body = [])
    {
        return $this->freshAuth()->withToken($this->token)->json($method, $this->platformUrl($path), $body);
    }

    private function create(array $with = [])
    {
        return $this->api('POST', 'tenants', $with + [
            'shop_name' => 'Test Shop', 'slug' => 'test-shop', 'owner_name' => 'Karim', 'email' => 'owner@test.com', 'phone' => '01700000000',
            'password' => 'secret-123', 'plan' => 'medium', 'billing_cycle' => 'monthly',
        ]);
    }

    public function test_shop_without_own_domain_uses_the_system_address(): void
    {
        $this->create()->assertCreated()->assertJsonPath('data.shop_url', 'http://test-shop.localhost/')->assertJsonPath('data.domain', null);

        $shop = Tenant::where('slug', 'test-shop')->first();
        $this->assertSame('trialing', $shop->status);
        $this->assertSame(0, tenancy()->runAs($shop, fn () => Product::count()), 'a new shop starts empty');
        $this->get($this->shopUrl($shop))->assertOk();
        $this->loginToken($shop, 'owner@test.com');                                // the owner can log in
        $this->assertTrue(Audit::where('tenant_id', $shop->id)->where('action', 'tenant.create')->exists());
    }

    public function test_a_shop_paid_outside_starts_active_for_a_full_cycle(): void
    {
        $this->create(['paid' => true, 'billing_cycle' => 'yearly'])->assertCreated();

        $shop = Tenant::where('slug', 'test-shop')->first();
        $this->assertSame('active', $shop->status);
        $this->assertSame('active', $shop->subscription->status);
        $this->assertTrue($shop->subscription->current_period_end->isSameDay(now()->addYear()));
    }

    public function test_own_domain_that_already_points_here_becomes_the_main_address(): void
    {
        $this->dns['demo.com'] = ['203.0.113.7'];

        $this->create(['domain' => 'https://Demo.com/'])->assertCreated()
            ->assertJsonPath('data.shop_url', 'http://demo.com/')->assertJsonPath('data.domain.is_primary', true);

        $this->get('http://demo.com/')->assertOk();
        $this->get('http://test-shop.localhost/')->assertOk();                   // the system address keeps working
    }

    public function test_own_domain_without_dns_waits_and_links_stay_on_the_system_address(): void
    {
        $res = $this->create(['domain' => 'demo.com'])->assertCreated()
            ->assertJsonPath('data.shop_url', 'http://test-shop.localhost/')->assertJsonPath('data.domain.is_primary', false);
        $this->assertSame(['CNAME', 'A'], array_column($res->json('data.domain.dns'), 'type'), 'no TXT proof: the platform owner vouches for it');

        $id     = $res->json('data.id');
        $domain = $res->json('data.domain.id');
        $this->api('POST', "tenants/$id/domains/$domain/primary")->assertStatus(422)->assertJsonPath('data.code', 'dns_not_ready');

        $this->dns['demo.com'] = ['203.0.113.7'];
        $this->api('POST', "tenants/$id/domains/$domain/primary")->assertOk();
        $this->assertSame('demo.com', Tenant::find($id)->primaryDomain());

        $this->api('DELETE', "tenants/$id/domains/$domain")->assertOk();
        $this->assertSame('test-shop.localhost', Tenant::find($id)->primaryDomain());
        $this->get('http://demo.com/')->assertNotFound();
    }

    public function test_domain_rules(): void
    {
        $this->closeFeature('basic', 'custom_domain');   // a plan without own domain
        $this->create(['plan' => 'basic', 'domain' => 'demo.com'])->assertStatus(422)->assertJsonValidationErrors('domain');
        $this->assertFalse(Tenant::where('slug', 'test-shop')->exists(), 'nothing half made');

        $taken = $this->makeTenant('dom-taken', 'active', 'medium');
        $taken->domains()->create(['domain' => 'taken.com', 'is_primary' => false, 'verified_at' => now()]);
        $this->create(['domain' => 'taken.com'])->assertStatus(422)->assertJsonValidationErrors('domain');
        $this->create(['domain' => 'evil.localhost'])->assertStatus(422);
        $this->create(['slug' => 'admin'])->assertStatus(422)->assertJsonValidationErrors('slug');

        $basic = $this->makeTenant('dom-basic', 'active', 'basic');
        $this->api('POST', "tenants/{$basic->id}/domains", ['domain' => 'new.com'])->assertStatus(422);

        // One shop's domain can't be touched through another shop
        $other = $taken->domains()->where('domain', 'taken.com')->value('id');
        $this->api('DELETE', "tenants/{$basic->id}/domains/$other")->assertNotFound();
        $system = $basic->domains()->value('id');
        $this->api('DELETE', "tenants/{$basic->id}/domains/$system")->assertStatus(422);
    }

    public function test_bulk_actions_follow_the_single_ones_and_skip_what_does_not_fit(): void
    {
        $active = $this->makeTenant('bulk-a');
        $trial  = $this->makeTenant('bulk-b', 'trialing');
        $closed = $this->makeTenant('bulk-c', 'suspended');

        $this->api('POST', 'tenants/bulk', ['action' => 'activate', 'ids' => [$active->id, $trial->id, $closed->id]])
            ->assertOk()->assertJsonPath('data.done', 1)->assertJsonPath('data.skipped', 2);
        $this->assertSame('trialing', $trial->fresh()->status, 'a trial never becomes a free paid shop');
        $this->assertSame('active', $closed->fresh()->status);

        $this->api('POST', 'tenants/bulk', ['action' => 'suspend', 'ids' => [$active->id, 999999]])->assertJsonPath('data.done', 1)->assertJsonPath('data.skipped', 1);
        $this->assertTrue(Audit::where('tenant_id', $active->id)->where('action', 'tenant.suspend')->exists());
        $this->api('POST', 'tenants/bulk', ['action' => 'delete', 'ids' => [$active->id]])->assertStatus(422);

        // Invoices: only the one with a TrxID is confirmed, and a repeated TrxID is refused
        $make = function (string $slug, ?string $trx) {
            $invoice = \App\Tenancy\Billing::issueInvoice($this->makeSubscription($this->makeTenant($slug)));
            $trx && $invoice->update(['payment_submission' => ['method' => 'bkash', 'transaction_id' => $trx], 'submitted_at' => now()]);

            return $invoice;
        };
        $paid = $make('bulk-d', 'TRX-BULK-1');
        $same = $make('bulk-e', 'TRX-BULK-1');
        $none = $make('bulk-f', null);
        $this->api('POST', 'invoices/bulk', ['action' => 'mark-paid', 'ids' => [$paid->id, $same->id, $none->id]])->assertJsonPath('data.done', 1)->assertJsonPath('data.skipped', 2);
        $this->assertSame(['paid', 'unpaid', 'unpaid'], [$paid->fresh()->status, $same->fresh()->status, $none->fresh()->status]);

        $plan = \Modules\Management\SaaSManagement\Plan\Database\Models\Model::where('slug', 'basic')->first();
        $this->api('POST', 'plans/bulk', ['action' => 'hide', 'ids' => [$plan->id]])->assertJsonPath('data.done', 1);
        $this->assertFalse($plan->fresh()->is_active);
    }

    public function test_a_shop_user_cannot_create_shops(): void
    {
        $shop = $this->makeTenant('no-create');
        $this->makeOwner($shop);
        $token = $this->loginToken($shop);

        $this->freshAuth()->withToken($token)->postJson($this->platformUrl('tenants'), [])->assertUnauthorized();
        $this->freshAuth()->withToken($token)->postJson($this->shopUrl($shop, 'api/platform/tenants'), [])->assertNotFound();
    }

    public function test_lists_have_pages_search_and_counts(): void
    {
        foreach (['list-a', 'list-b', 'list-c'] as $slug) {
            $this->makeTenant($slug, $slug === 'list-c' ? 'suspended' : 'active');
        }

        $this->api('GET', 'tenants?limit=2&page=2&search=list-')->assertOk()
            ->assertJsonPath('data.total', 3)->assertJsonPath('data.per_page', 2)->assertJsonCount(1, 'data.data');
        $this->api('GET', 'tenants?status=suspended&search=list-')->assertJsonPath('data.total', 1);
        $this->assertGreaterThanOrEqual(1, $this->api('GET', 'tenants')->json('data.counts.suspended'));

        $this->api('GET', 'plans?page=1&limit=2')->assertJsonCount(2, 'data.data')->assertJsonPath('data.counts.active', 3);
        $this->api('GET', 'plans')->assertJsonCount(3, 'data');                    // full list for selects
    }

    public function test_deleting_a_shop_removes_all_of_it_and_nothing_else(): void
    {
        $this->create()->assertCreated();
        $shop  = Tenant::where('slug', 'test-shop')->first();
        $other = $this->makeTenant('stays');
        $this->makeOwner($other);
        tenancy()->runAs($other, fn () => \App\Jobs\ProvisionTenantContent::setSetting('site_name', 'Stays'));
        $this->get($this->shopUrl($shop))->assertOk();                      // its address is cached now

        foreach ([$shop, $other] as $t) {
            \Illuminate\Support\Facades\File::ensureDirectoryExists(TenantData::uploadDir($t->id));
            file_put_contents(TenantData::uploadDir($t->id) . '/a.txt', 'x');
        }
        $rows = fn (Tenant $t) => collect(TenantData::tables())->mapWithKeys(fn ($table) => [$table => DB::table($table)->where('tenant_id', $t->id)->count()])->filter()->all();
        $before = $rows($other);
        $this->assertNotEmpty($before);
        $grants = DB::table('role_permission')->whereIn('role_id', DB::table('roles')->where('tenant_id', $other->id)->pluck('id'))->count();

        $this->api('DELETE', "tenants/{$shop->id}")->assertStatus(422);
        $this->api('DELETE', "tenants/{$shop->id}", ['confirm' => 'stays'])->assertStatus(422);
        $this->freshAuth()->deleteJson($this->platformUrl("tenants/{$shop->id}"), ['confirm' => 'test-shop'], ['Authorization' => ''])->assertStatus(401);
        $this->assertNotEmpty($rows($shop));

        $this->api('DELETE', "tenants/{$shop->id}", ['confirm' => 'test-shop'])->assertOk();

        $this->assertSame([], $rows($shop));
        foreach (['tenant_domains', 'subscriptions', 'invoices'] as $table) {
            $this->assertSame(0, DB::table($table)->where('tenant_id', $shop->id)->count(), $table);
        }
        $this->assertNull(Tenant::withTrashed()->find($shop->id));
        $this->assertDirectoryDoesNotExist(TenantData::uploadDir($shop->id));
        $this->get($this->shopUrl('test-shop'))->assertNotFound();
        $this->assertSame('test-shop', Audit::where('action', 'tenant.delete')->first()->payload['slug']);

        $this->assertSame($before, $rows($other), 'the other shop keeps every row');
        $this->assertSame($grants, DB::table('role_permission')->whereIn('role_id', DB::table('roles')->where('tenant_id', $other->id)->pluck('id'))->count());
        $this->assertFileExists(TenantData::uploadDir($other->id) . '/a.txt');
        $this->get($this->shopUrl($other))->assertOk();
        \Illuminate\Support\Facades\File::deleteDirectory(TenantData::uploadDir($other->id));

        $this->create()->assertCreated();                                   // the name is free again
    }

    public function test_paid_invoices_outlive_a_deleted_shop(): void
    {
        $this->create()->assertCreated();
        $shop = Tenant::where('slug', 'test-shop')->first();
        $sub  = $shop->subscription;
        foreach (['paid', 'unpaid'] as $i => $status) {
            \Modules\Management\SaaSManagement\Subscription\Database\Models\InvoiceModel::create([
                'tenant_id' => $shop->id, 'subscription_id' => $sub->id, 'plan_id' => $sub->plan_id, 'invoice_number' => "T-$i", 'amount' => 500,
                'status' => $status, 'due_date' => now(), 'paid_at' => $status === 'paid' ? now() : null, 'period_start' => now(), 'period_end' => now()->addMonth(),
            ]);
        }

        $this->api('DELETE', "tenants/{$shop->id}", ['confirm' => 'test-shop'])->assertOk();

        $this->assertSame(['T-0'], DB::table('invoices')->where('tenant_id', $shop->id)->pluck('invoice_number')->all());
        $this->assertNull(Tenant::withTrashed()->find($shop->id)->owner_email);
        $this->api('GET', 'invoices')->assertOk()->assertSee('Test Shop');
        $this->api('GET', "tenants/{$shop->id}")->assertNotFound();
        $this->assertEquals(500, $this->api('GET', 'metrics')->json('data.revenue_this_month'));
        $this->create()->assertCreated();
    }
}
