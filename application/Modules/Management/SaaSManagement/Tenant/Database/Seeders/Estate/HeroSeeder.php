<?php

namespace Modules\Management\SaaSManagement\Tenant\Database\Seeders\Estate;

use Illuminate\Database\Seeder;

/** Example content of our own demo websites. A real customer starts empty. */
class HeroSeeder extends Seeder
{
    public static $model = \Modules\Management\CMSManagement\HeroSection\Database\Models\Model::class;

    public function run(): void
    {
        foreach ([
            ['Homes and land you can trust', 'Find a home that fits your life', 'Verified flats, houses and land in the best areas of Dhaka.', 'See properties', '/properties', 'saas/estate/2.svg'],
            ['For rent', 'Move in this month', 'Family flats and office space, ready to use.', 'See rentals', '/properties?purpose=rent', 'saas/estate/4.svg'],
        ] as $i => [$sub, $heading, $text, $button, $link, $image]) {
            self::$model::create(['type' => 'image', 'is_active' => 'yes', 'display_order' => $i + 1, 'subheading' => $sub, 'heading' => $heading,
                'description' => $text, 'button_text' => $button, 'button_link' => $link, 'background_image' => $image]);
        }
    }
}
