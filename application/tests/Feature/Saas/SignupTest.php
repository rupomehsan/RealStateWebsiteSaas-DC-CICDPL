<?php

namespace Tests\Feature\Saas;

use App\Jobs\ProvisionTenantContent;
use App\Tenancy\TenantData;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Modules\Management\CMSManagement\HeroSection\Database\Models\Model as Hero;
use Modules\Management\SaaSManagement\Subscription\Database\Models\Model as Subscription;
use Modules\Management\SaaSManagement\Tenant\Actions\RegisterTenant;
use Modules\Management\SaaSManagement\Tenant\Database\Models\Model as Tenant;
use Modules\Management\UserManagement\Role\Database\Models\Model as Role;
use Modules\Management\UserManagement\User\Database\Models\Model as User;
use Tests\TenancyTestCase;

/** F4.1 + F4.2 — self-service signup and shop provisioning. */
class SignupTest extends TenancyTestCase
{
    private function signup(array $overrides = [], bool $withOtp = true)
    {
        $email = $overrides['email'] ?? 'merchant@test.com';
        if ($withOtp) {
            $this->postJson($this->centralUrl('api/saas/signup/send-otp'), ['email' => $email])->assertOk();
        }
        $otp = DB::table('otp_codes')->whereNull('tenant_id')->where('email', $email)->value('otp');

        return $this->postJson($this->centralUrl('api/saas/signup'), array_merge([
            'shop_name' => 'Test Shop', 'slug' => 'test-shop', 'owner_name' => 'Karim', 'email' => $email,
            'phone' => '01700000000', 'password' => 'secret-123', 'password_confirmation' => 'secret-123',
            'plan' => 'medium', 'otp' => $otp, 'accept_terms' => true,
        ], $overrides));
    }

    public function test_slug_check(): void
    {
        $this->makeTenant('taken-shop');
        $check = fn ($slug) => $this->getJson($this->centralUrl('api/saas/check-slug?slug=' . urlencode($slug)))->assertOk()->json('data.available');

        $this->assertTrue($check('new-shop'));
        $this->assertFalse($check('admin'), 'reserved');
        $this->assertFalse($check('Bad_Slug'), 'invalid characters');
        $this->assertFalse($check('ab'), 'too short');
        $this->assertFalse($check('-dash'), 'leading hyphen');
        $this->assertFalse($check('taken-shop'), 'already used');
    }

    public function test_own_domain_can_be_given_at_signup(): void
    {
        Mail::fake();
        $check = fn ($domain) => $this->getJson($this->centralUrl('api/saas/check-domain?domain=' . urlencode($domain)))->assertOk()->json('data');
        $this->assertTrue($check('notunghor.com.bd')['available']);
        $this->assertSame('www.notunghor.info', $check('https://WWW.Notunghor.info/shop')['domain']);
        $this->assertFalse($check('notunghor')['available'], 'no extension');
        $this->assertFalse($check('x.localhost')['available'], "the platform's own domain");

        $this->signup(['slug' => 'notunghor', 'domain' => 'https://notunghor.com/'])->assertCreated();

        $shop   = Tenant::where('slug', 'notunghor')->firstOrFail();
        $domain = $shop->domains()->where('domain', 'notunghor.com')->firstOrFail();
        $this->assertNull($domain->verified_at, 'waits for its DNS records');
        $this->assertNotEmpty($domain->verification_token);
        $this->assertSame('notunghor.localhost', $shop->domains()->where('is_primary', true)->value('domain'), 'the shop is open meanwhile');
        Mail::assertSent(\Modules\Mail\WelcomeMerchantMail::class, fn ($mail) => str_contains($mail->render(), 'notunghor.com'));

        $token = $this->loginToken($shop, 'merchant@test.com');
        $this->freshAuth()->withToken($token)->getJson($this->shopUrl($shop, 'api/v1/saas/shop'))->assertOk()->assertJsonPath('data.pending_domain', 'notunghor.com');

        // Taken, wrong, and a plan without the feature
        $this->assertFalse($check('notunghor.com')['available']);
        $this->signup(['email' => 'b@test.com', 'slug' => 'second', 'domain' => 'notunghor.com'])->assertStatus(422)->assertJsonValidationErrors('domain');
        $this->closeFeature('basic', 'custom_domain');
        $this->signup(['email' => 'c@test.com', 'slug' => 'third', 'plan' => 'basic', 'domain' => 'third.com'])->assertStatus(422)->assertJsonValidationErrors('domain');
        $this->assertFalse(Tenant::whereIn('slug', ['second', 'third'])->exists());
    }

    public function test_signup_api_does_not_exist_on_shop_domains(): void
    {
        $shop = $this->makeTenant('some-shop');
        $this->getJson($this->shopUrl($shop, 'api/saas/check-slug?slug=x'))->assertNotFound();
        $this->withoutVite()->get($this->shopUrl($shop, 'signup'))->assertNotFound();
        $this->withoutVite()->get($this->centralUrl('signup'))->assertOk();
    }

    public function test_otp_is_required_and_must_match(): void
    {
        Mail::fake();
        $this->signup(['otp' => '000000'])->assertStatus(422)->assertJsonPath('status', 'error');
        $this->assertFalse(Tenant::where('slug', 'test-shop')->exists());
    }

    public function test_signup_creates_a_ready_shop(): void
    {
        Mail::fake();
        $other = $this->makeTenant('bystander');
        tenancy()->runAs($other, fn () => Hero::create(['heading' => 'Bystander hero', 'status' => 'active']));

        $response = $this->signup()->assertCreated();
        $this->assertStringContainsString('/saas/magic-login/', $response->json('data.redirect'));
        $this->get($response->json('data.redirect'))->assertOk()->assertSee(json_encode('/admin#/dashboard'), false);

        $tenant = Tenant::where('slug', 'test-shop')->firstOrFail();
        $this->assertSame('trialing', $tenant->status, 'provisioned (sync queue) and trial started');
        $this->assertTrue($tenant->domains()->where('domain', 'test-shop.localhost')->exists());

        $sub = Subscription::where('tenant_id', $tenant->id)->first();
        $this->assertSame('trialing', $sub->status);
        $this->assertTrue($sub->current_period_end->between(now()->addDays(13), now()->addDays(15)));

        tenancy()->runAs($tenant, function () use ($tenant) {
            $owner = User::find($tenant->owner_user_id);
            $this->assertSame('merchant@test.com', $owner->email);
            $this->assertSame(1, (int) Role::find($owner->role_id)->serial_no);
            $this->assertSame(['Owner'], Role::orderBy('name')->pluck('name')->all());
            $this->assertNull(User::where('email', 'superadmin@gmail.com')->first(), 'no demo accounts in real shops');
            $this->assertSame(0, Hero::count(), 'a new shop starts empty');
        });

        $this->getJson($this->shopUrl($tenant, 'api/v1/public/website-settings?get_all=1&limit=100'))->assertOk()->assertSee('Test Shop');
        $this->assertSame(1, tenancy()->runAs($other, fn () => Hero::count()), 'other shops untouched');
        $this->assertFalse(DB::table('otp_codes')->whereNull('tenant_id')->where('email', 'merchant@test.com')->exists(), 'OTP consumed');

        // the owner can log in on the new shop
        $this->postJson($this->shopUrl($tenant, 'api/v1/login'), ['email' => 'merchant@test.com', 'password' => 'secret-123'])->assertOk();
    }

    /** @dataProvider packages */
    public function test_each_package_starts_with_its_own_storefront_and_no_sample_data(string $plan, string $page): void
    {
        $this->withoutVite();
        $this->signup(['plan' => $plan])->assertCreated();
        $tenant = Tenant::where('slug', 'test-shop')->first();

        $this->get($this->shopUrl($tenant, '/'))->assertOk()->assertInertia(fn ($p) => $p->component($page, false));

        // Rows only in the tables a shop needs to work; every other table of the shop is empty
        $needed = ['users', 'roles', 'permissions', 'subscriptions', 'domains', 'audit_logs', 'con_setting_title', 'con_setting_title_values',
            'delivery_areas', 'content_management_settings', 'divisions', 'districts', 'upazilas'];
        $filled = array_filter(TenantData::tables(), fn ($table) => DB::table($table)->where('tenant_id', $tenant->id)->exists());
        $this->assertSame([], array_values(array_diff($filled, $needed)), 'no sample data in a new shop');

        $page = html_entity_decode($this->get($this->shopUrl($tenant, '/'))->getContent());
        $settings = $this->getJson($this->shopUrl($tenant, 'api/v1/public/website-settings?get_all=1&limit=200'))->assertOk()->getContent();
        $saved = tenancy()->runAs($tenant, fn () => DB::table('con_setting_title_values')->where('tenant_id', $tenant->id)->pluck('value')->implode(' '));
        foreach (['example.com', 'My Site', 'avatar.png', 'Enterprise', 'gmail.com', 'Desktop PC', 'Bangladesh-3654123', 'Your trusted partner'] as $placeholder) {
            $this->assertStringNotContainsString($placeholder, $page . $settings . $saved);
        }
    }

    public static function packages(): array
    {
        return [
            'basic'  => ['basic', 'Themes/Estate/Home'],
            'medium' => ['medium', 'Themes/Estate/Home'],
            'pro'    => ['pro', 'Themes/Estate/Home'],
        ];
    }

    public function test_the_password_never_goes_through_the_queue_in_clear(): void
    {
        Mail::fake();
        Queue::fake();

        $this->signup()->assertCreated();

        Queue::assertPushed(ProvisionTenantContent::class, function ($job) {
            $payload = serialize($job);
            return $job->tenantId > 0 && !str_contains($payload, 'secret-123');
        });
        $this->assertSame('pending', Tenant::where('slug', 'test-shop')->value('status'), 'not provisioned until the job runs');
    }

    public function test_a_failure_leaves_no_half_made_shop(): void
    {
        Role::creating(fn () => throw new \RuntimeException('boom'));

        try {
            RegisterTenant::execute(['shop_name' => 'Broken', 'slug' => 'broken-shop', 'owner_name' => 'X', 'email' => 'x@test.com',
                'phone' => '1', 'password' => 'secret-123', 'plan' => 'basic']);
            $this->fail('expected an exception');
        } catch (\RuntimeException) {
        }

        $this->assertFalse(Tenant::withTrashed()->where('slug', 'broken-shop')->exists());
    }
    public function test_terms_must_be_accepted_and_legal_pages_exist(): void
    {
        Mail::fake();
        $this->signup(['accept_terms' => false])->assertStatus(422)->assertJsonValidationErrors('accept_terms');

        foreach (['terms', 'privacy', 'refund', 'help'] as $page) {
            $this->get($this->centralUrl($page))->assertOk();
        }
        $shop = $this->makeTenant('legal-shop');
        $this->get($this->shopUrl($shop, 'terms'))->assertNotFound();
    }
}
