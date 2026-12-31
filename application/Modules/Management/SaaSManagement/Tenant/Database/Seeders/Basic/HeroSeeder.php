<?php

namespace Modules\Management\SaaSManagement\Tenant\Database\Seeders\Basic;

use Illuminate\Database\Seeder;

class HeroSeeder extends Seeder
{
    public static $model = \Modules\Management\CMSManagement\HeroSection\Database\Models\Model::class;

    public function run(): void
    {
        // A shop starts with a full screen video. The owner puts an own link in Landing Page → Hero (YouTube or .mp4).
        self::$model::create([
            'heading'          => 'The best quality, the easiest order',
            'subheading'       => 'Check it first, then pay',
            'description'      => 'Selected premium quality, packed with care and delivered to your door anywhere in the country.',
            'button_text'      => 'Order now',
            'button_link'      => '#orderForm',
            'background_image' => 'saas/landing/hero.jpg',
            'type'             => 'video',
            'video_url'        => '/saas/landing/hero.mp4',
            'image_alt_text'   => 'Hero Banner',
            'is_active'        => 'yes',
            'display_order'    => 1,
        ]);
    }
}
