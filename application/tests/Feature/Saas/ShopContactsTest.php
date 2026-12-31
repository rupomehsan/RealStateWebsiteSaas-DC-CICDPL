<?php

namespace Tests\Feature\Saas;

use App\Tenancy\PackageContent;
use Modules\Management\SettingManagement\WebsiteSettings\Database\Models\Model as SettingTitle;
use Modules\Management\SettingManagement\WebsiteSettings\Database\Models\SettingValueModel as SettingValue;
use Tests\TenancyTestCase;

/** A shop never shows an invented phone, WhatsApp number or e-mail: orders would go to a stranger. */
class ShopContactsTest extends TenancyTestCase
{
    private const EXAMPLES = ['1234567789', '123454566767', '12342354345', 'support@gmail.com'];

    public function test_a_new_shop_starts_without_invented_contacts(): void
    {
        $shop = $this->makeTenant('contact-a', 'active', 'basic');
        PackageContent::provision($shop);

        tenancy()->runAs($shop, fn () => $this->assertSame(0, SettingValue::whereIn('value', self::EXAMPLES)->count()));
    }

    public function test_the_examples_of_older_shops_are_cleared_and_real_numbers_stay(): void
    {
        $shop = $this->makeTenant('contact-b', 'active', 'basic');
        $shop->update(['owner_phone' => '01711111111']);
        $set = function (string $key, string $value) {
            $title = SettingTitle::create(['title' => $key]);
            SettingValue::create(['setting_title_id' => $title->id, 'title' => $key, 'value' => $value]);
        };
        tenancy()->runAs($shop, function () use ($set) {
            $set('phone_number', '1234567789');
            $set('whatsapp', '12342354345');
            $set('phone_numbers', '01822222222');
        });

        (require base_path('Modules/Management/SettingManagement/WebsiteSettings/Database/Migrations/2026_12_28_000007_clear_example_contacts.php'))->up();

        tenancy()->runAs($shop, function () {
            $this->assertSame(['01711111111', '', '01822222222'], array_map(fn ($k) => (string) get_website_setting($k, ''), ['phone_number', 'whatsapp', 'phone_numbers']));
        });
    }
}
