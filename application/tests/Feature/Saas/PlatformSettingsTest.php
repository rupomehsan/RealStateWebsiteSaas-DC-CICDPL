<?php

namespace Tests\Feature\Saas;

use App\Support\EmailDesign;
use App\Support\PlatformSettings;
use App\Tenancy\Billing;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Modules\Mail\SaasNoticeMail;
use Modules\Mail\WelcomeMerchantMail;
use Modules\Management\SaaSManagement\PlatformAdmin\Database\Models\AuditLogModel as Audit;
use Modules\Management\SaaSManagement\Tenant\Actions\RegisterTenant;
use Tests\TenancyTestCase;

/** Platform admin → Settings: SMTP account and payment details. */
class PlatformSettingsTest extends TenancyTestCase
{
    private const SMTP = ['host' => 'smtp.gmail.com', 'port' => 587, 'encryption' => 'tls', 'username' => 'me@shop.test', 'password' => 'app-pass-1', 'from_address' => 'me@shop.test'];

    private function api(string $method, string $path, array $body = [])
    {
        $token = $this->token ??= $this->platformToken();

        return $this->freshAuth()->withToken($token)->json($method, $this->platformUrl($path), $body);
    }

    private ?string $token = null;

    /** A new mail manager, as every request and every queued job gets */
    private function smtp(): array
    {
        $this->app->forgetInstance('mail.manager');
        Mail::clearResolvedInstance('mail.manager');
        Mail::getFacadeRoot();

        return config('mail.mailers.smtp') + ['from' => config('mail.from.address'), 'default' => config('mail.default')];
    }

    public function test_smtp_account_is_used_and_its_password_stays_secret(): void
    {
        $this->getJson($this->platformUrl('settings'))->assertUnauthorized();
        $this->assertNotSame('smtp.gmail.com', $this->smtp()['host'], '.env until something is saved');

        $this->api('PUT', 'settings/mail', ['host' => 'not a host'] + self::SMTP)->assertStatus(422);
        $this->api('PUT', 'settings/mail', self::SMTP)->assertOk();

        $smtp = $this->smtp();
        $this->assertSame(['smtp.gmail.com', 'me@shop.test', 'app-pass-1', 'me@shop.test', 'smtp'], [$smtp['host'], $smtp['username'], $smtp['password'], $smtp['from'], $smtp['default']]);

        // Never in an answer, the table or the log; an empty field keeps it
        $answer = $this->api('GET', 'settings')->assertOk()->assertJsonPath('data.mail.password_set', true)->getContent();
        $this->assertStringNotContainsString('app-pass-1', $answer);
        $this->assertStringNotContainsString('app-pass-1', DB::table('platform_settings')->where('name', 'mail')->value('value'));
        $this->assertStringNotContainsString('app-pass-1', json_encode(Audit::where('action', 'settings.update')->get()));
        $this->api('PUT', 'settings/mail', ['password' => '', 'port' => 465] + self::SMTP)->assertOk();
        $this->assertSame('app-pass-1', PlatformSettings::get('mail')['password']);
        $this->assertSame(465, PlatformSettings::get('mail')['port']);
    }

    public function test_a_shops_own_mail_account_is_not_overruled(): void
    {
        PlatformSettings::put('mail', self::SMTP);
        config(['mail.mailers.smtp.host' => 'smtp.of-the-shop.test']);

        $this->assertSame('smtp.of-the-shop.test', $this->smtp()['host']);
    }

    public function test_test_mail_reports_the_servers_answer(): void
    {
        Mail::fake();
        $this->api('POST', 'settings/mail/test', ['to' => 'a@b.test'])->assertOk();
        Mail::assertSent(\Modules\Mail\SaasNoticeMail::class);

        Mail::shouldReceive('to')->andThrow(new \RuntimeException('535 Username and Password not accepted'));
        $this->api('POST', 'settings/mail/test', ['to' => 'a@b.test'])->assertStatus(422)->assertSee('535 Username and Password not accepted');
    }

    public function test_the_chosen_design_draws_every_mail(): void
    {
        foreach (array_keys(EmailDesign::DESIGNS) as $design) {
            foreach (EmailDesign::SAMPLES as $type) {
                $html = $this->api('GET', "settings/email/preview?design=$design&type=$type&color=%23123456")->assertOk()->json('data.html');
                $this->assertStringContainsString('#123456', $html);
            }
        }
        $this->api('GET', 'settings/email/preview?design=nope&type=code')->assertStatus(422);
        $this->api('PUT', 'settings/email', ['design' => 'dark', 'color' => 'red;}', 'send_password' => true])->assertStatus(422);

        $notice = fn () => (new \Modules\Mail\SaasNoticeMail('Hi <b>', "one\ntwo", 'https://x.test', 'Go'))->render();
        $this->assertStringContainsString(EmailDesign::DESIGNS['classic']['color'], $notice());
        $this->api('PUT', 'settings/email', ['design' => 'boutique', 'color' => null, 'send_password' => false])->assertOk();
        $this->assertStringContainsString(EmailDesign::DESIGNS['boutique']['color'], $notice());
        $this->assertStringContainsString('Hi &lt;b&gt;', $notice(), 'escaped');
        $this->assertStringContainsString(EmailDesign::DESIGNS['boutique']['color'], (new \Modules\Mail\OTPSendMail('123456', platform: true))->render());
        $this->api('GET', 'settings')->assertJsonPath('data.email.design', 'boutique')->assertJsonCount(5, 'data.designs');
    }

    public function test_the_welcome_mail_shows_the_login_and_the_password_only_when_allowed(): void
    {
        Mail::fake();
        $new = fn (string $slug) => RegisterTenant::execute(['shop_name' => 'Mail Shop', 'slug' => $slug, 'owner_name' => 'M', 'email' => "$slug@test.com", 'phone' => '01700000000', 'password' => 'secret-pw-9', 'plan' => 'basic']);
        $sent = fn (string $slug) => Mail::sent(WelcomeMerchantMail::class, fn ($m) => $m->hasTo("$slug@test.com"))->first()->render();

        $new('mail-one');
        foreach (['secret-pw-9', 'mail-one@test.com', '//mail-one.localhost', '/login'] as $part) {
            $this->assertStringContainsString($part, $sent('mail-one'));
        }

        PlatformSettings::put('email', ['design' => 'dark', 'send_password' => false]);
        $new('mail-two');
        $this->assertStringContainsString('mail-two@test.com', $sent('mail-two'));
        $this->assertStringNotContainsString('secret-pw-9', $sent('mail-two'));
    }

    public function test_every_mail_is_english_until_bangla_is_chosen(): void
    {
        Mail::fake();
        app()->setLocale('bn');                                      // the visitor's own page language does not matter
        $shop = $this->makeTenant('lang-mail', 'trialing');
        $shop->update(['owner_email' => 'lang@test.com', 'trial_ends_at' => now()->addDays(3)]);
        $sub  = $this->makeSubscription($shop, 'trialing', now()->addDays(3)->startOfDay());
        $all  = function () use ($shop) {
            $order = new \Modules\Management\OrderManagement\Order\Database\Models\Model(['order_number' => 'O-1', 'customer_name' => 'Karim', 'customer_phone' => '017', 'customer_email' => 'k@x.test',
                'delivery_address' => 'Dhaka', 'special_notes' => 'n', 'shipping_charge' => 60, 'discount_amount' => 5, 'total_amount' => 1055]);
            $order->setRelation('order_items', collect());

            return [new WelcomeMerchantMail($shop), new WelcomeMerchantMail($shop, 'pw'), new \Modules\Mail\OTPSendMail('123456', platform: true), new \Modules\Mail\OTPSendMail('123456', platform: true, reset: true),
                new \Modules\Mail\OrderPlacedMail($order)];
        };
        Billing::markPaid(Billing::issueInvoice($sub), 'bkash', 'TRX-L');
        $sub->refresh()->update(['status' => 'trialing', 'current_period_end' => now()->addDays(3)->startOfDay()]);
        $this->artisan('saas:send-trial-reminders');
        $this->artisan('saas:generate-renewal-invoices');
        $sub->refresh()->update(['status' => 'active', 'current_period_end' => now()->subDay()]);
        $this->artisan('saas:mark-past-due');
        $sub->refresh()->update(['status' => 'past_due', 'current_period_end' => now()->subDays(90)]);
        $this->artisan('saas:suspend-overdue');
        $notices = [...Mail::queued(SaasNoticeMail::class), ...Mail::sent(SaasNoticeMail::class)];
        $this->assertCount(5, $notices);

        foreach ([...$all(), ...$notices] as $mail) {
            $text = html_entity_decode(strip_tags($mail->render())) . $mail->subject;
            $this->assertDoesNotMatchRegularExpression('/[\x{0980}-\x{09F1}]/u', $text);
            $this->assertDoesNotMatchRegularExpression('/:(shop|date|days|number|amount|domain|url|plan)\b/', $text);
        }

        $this->api('PUT', 'settings/email', ['design' => 'classic', 'send_password' => false, 'language' => 'bn'])->assertOk();
        foreach ($all() as $mail) {
            $this->assertMatchesRegularExpression('/[\x{0980}-\x{09F1}]/u', $mail->render());
        }
        $this->api('PUT', 'settings/email', ['design' => 'classic', 'send_password' => false, 'language' => 'fr'])->assertStatus(422);
    }

    public function test_a_confirmed_payment_is_mailed_once(): void
    {
        Mail::fake();
        $shop    = $this->makeTenant('paid-mail', 'trialing');
        $shop->update(['owner_email' => 'paid@test.com']);
        $invoice = Billing::issueInvoice($this->makeSubscription($shop, 'trialing'));

        Billing::markPaid($invoice, 'bkash', 'TRX-1');
        Billing::markPaid($invoice, 'bkash', 'TRX-1');

        Mail::assertQueued(SaasNoticeMail::class, 1);
        Mail::assertQueued(SaasNoticeMail::class, fn ($m) => $m->hasTo('paid@test.com') && str_contains($m->render(), $invoice->invoice_number));
    }

    public function test_payment_details_reach_the_shops_billing_page(): void
    {
        // Everything the platform admin does comes first: after a shop login the test's guard stays on that shop
        $this->api('PUT', 'settings/payment', ['bkash' => 'abc'])->assertStatus(422);
        $this->api('PUT', 'settings/payment', ['online' => true])->assertStatus(422)->assertJsonValidationErrors(['store_id', 'store_password']);
        $this->api('PUT', 'settings/payment', ['nagad' => '01800000000', 'online' => false])->assertOk();
        $before = PlatformSettings::manualPayment()['methods'];
        $this->assertSame([['key' => 'nagad', 'label' => 'Nagad', 'number' => '01800000000', 'type' => 'personal']], $before);
        $this->api('PUT', 'settings/payment', ['bkash' => '01700000000', 'bkash_type' => 'merchant', 'bank' => "City Bank\n123", 'online' => true, 'store_id' => 'st-1', 'store_password' => 'gw-secret', 'sandbox' => true])
            ->assertOk()->assertDontSee('gw-secret');

        $shop = $this->makeTenant('pay-shop', 'trialing');
        $this->makeSubscription($shop, 'trialing');
        $this->makeOwner($shop);
        $token = $this->loginToken($shop);
        $info  = fn () => $this->freshAuth()->withToken($token)->getJson($this->shopUrl($shop, 'api/v1/saas/billing'))->assertOk()->json('data.payment_info');

        $shown = $info();
        $this->assertSame([['key' => 'bkash', 'label' => 'bKash', 'number' => '01700000000', 'type' => 'merchant']], $shown['methods']);
        $this->assertSame("City Bank\n123", $shown['bank']);
        $this->assertTrue($shown['online']);
        $this->assertStringNotContainsString('gw-secret', json_encode($shown));
        $this->assertSame('gw-secret', PlatformSettings::gateway()['sslcommerz']['store_password']);

        PlatformSettings::put('payment', []);
        $this->assertSame([[], false], [$info()['methods'], $info()['online']], 'nothing set: the page shows how to reach us');
    }
}
