<?php

namespace Tests\Feature\Saas;

use App\Support\PlatformSettings;
use App\Support\ShopMail;
use Illuminate\Support\Facades\Mail;
use Modules\Mail\OrderPlacedMail;
use Modules\Management\DeliveryManagement\DeliveryArea\Database\Models\Model as DeliveryArea;
use Modules\Management\ProductManagement\Product\Database\Models\Model as Product;
use Modules\Management\SettingManagement\WebsiteSettings\Database\Models\Model as SettingTitle;
use Modules\Management\SettingManagement\WebsiteSettings\Database\Models\SettingValueModel as SettingValue;
use Tests\TenancyTestCase;

/** Mails of a shop: its own SMTP account when it has one, the platform's otherwise. */
class ShopMailTest extends TenancyTestCase
{
    private const PLATFORM = ['host' => 'smtp.platform.test', 'port' => 587, 'encryption' => 'tls', 'username' => 'me@platform.test', 'password' => 'p', 'from_address' => 'me@platform.test'];

    private function setting(array $values): void
    {
        foreach ($values as $key => $value) {
            $title = SettingTitle::firstOrCreate(['title' => $key]);
            SettingValue::updateOrCreate(['setting_title_id' => $title->id], ['title' => $key, 'value' => $value]);
        }
    }

    /** The account each attempt is made with */
    private function attempts(?string $failing = null): array
    {
        $seen = [];
        ShopMail::send(function () use (&$seen, $failing) {
            $seen[] = [config('mail.mailers.smtp.host'), config('mail.from.address'), config('mail.from.name'), config('mail.reply_to.address')];
            if (config('mail.mailers.smtp.host') === $failing) {
                throw new \RuntimeException('535 not accepted');
            }
        }, 'owner@rina.test');

        return $seen;
    }

    public function test_the_shops_account_is_used_only_when_it_is_filled_in(): void
    {
        PlatformSettings::put('mail', self::PLATFORM);
        $this->app->forgetInstance('mail.manager');
        Mail::clearResolvedInstance('mail.manager');

        tenancy()->runAs($this->makeTenant('mail-a'), function () {
            $platform = ['smtp.platform.test', 'me@platform.test', 'Rina Shop', 'owner@rina.test'];
            $this->setting(['site_name' => 'Rina Shop']);
            $this->assertSame([$platform], $this->attempts(), 'nothing filled in');

            $this->setting(['mail_host' => 'smtp.mailserver.com', 'mail_port' => '465', 'mail_username' => 'your-email@example.com', 'mail_password' => 'yourpassword']);
            $this->assertSame([$platform], $this->attempts(), 'still the example of a new shop');

            $this->setting(['mail_host' => 'smtp.rina.test', 'mail_port' => '587', 'mail_username' => 'shop@rina.test', 'mail_password' => 'x']);
            $own = ['smtp.rina.test', 'shop@rina.test', 'Rina Shop', 'owner@rina.test'];
            $this->assertSame([$own], $this->attempts());
            $this->assertSame([$own, $platform], $this->attempts('smtp.rina.test'), 'the own account fails: the platform sends it');
            $this->assertSame(['smtp.platform.test', null], [config('mail.mailers.smtp.host'), config('mail.reply_to')], 'nothing of the shop stays behind');
        });
    }

    public function test_an_order_is_mailed_to_the_owner_without_own_smtp(): void
    {
        Mail::fake();
        $shop = $this->makeTenant('mail-b');
        $shop->update(['owner_email' => 'owner@mail-b.test']);
        $product = tenancy()->runAs($shop, function () {
            DeliveryArea::create(['area_name' => 'Dhaka', 'delivery_charge' => 60, 'status' => 'active']);

            return Product::create(['name' => 'Watch <b>', 'regular_price' => 3500, 'sales_price' => 2499, 'status' => 'active']);
        });

        $this->postJson($this->shopUrl($shop, 'api/v1/public/place-order'), [
            'customer_name' => 'Karim', 'customer_phone' => '01712345678', 'delivery_address' => 'Road 1, Dhaka', 'payment_method' => 'cod',
            'shipping_charge' => 60, 'subtotal' => 1, 'total_amount' => 1,
            'items' => [['product_id' => $product->id, 'product_name' => 'x', 'quantity' => 2, 'unit_price' => 1, 'total_price' => 2]],
        ])->assertCreated();

        Mail::assertSent(OrderPlacedMail::class, 1);
        $mail = Mail::sent(OrderPlacedMail::class, fn ($m) => $m->hasTo('owner@mail-b.test'))->first();
        $html = tenancy()->runAs($shop, fn () => $mail->render());
        foreach (['Karim', '01712345678', 'Watch &lt;b&gt;', '৳5,058', '//mail-b.localhost'] as $part) {
            $this->assertStringContainsString($part, $html);
        }
    }
}
