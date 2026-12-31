<?php

namespace Modules\Management\SaaSManagement\Tenant\Database\Seeders\Estate;

use Illuminate\Database\Seeder;

/** Example content of our own demo websites. A real customer starts empty. */
class AboutSeeder extends Seeder
{
    public static $model = \Modules\Management\WebsiteManagement\AboutPage\Database\Models\Model::class;

    public function run(): void
    {
        self::$model::create(['section_title' => 'We help people find the right address', 'section_sub_title' => 'About us', 'image' => 'saas/estate/3.svg',
            'section_description' => '<p>We are a real estate team working with flats, houses and land. We check every property ourselves before we offer it.</p><p>Tell us what you are looking for, and we will show you what fits.</p>',
            'btn_text' => 'Contact us', 'btn_link' => '/contact']);
    }
}
