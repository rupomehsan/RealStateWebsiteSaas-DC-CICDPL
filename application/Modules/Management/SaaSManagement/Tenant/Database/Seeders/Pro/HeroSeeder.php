<?php

namespace Modules\Management\SaaSManagement\Tenant\Database\Seeders\Pro;

use Illuminate\Database\Seeder;

/**
 * Starter slides for the business storefront's hero slider. They are plain colour slides (no images),
 * so a new shop looks finished at once; the owner replaces them from CMS > Hero section.
 * The first slide has no colour of its own, so it follows the shop's brand colour.
 */
class HeroSeeder extends Seeder
{
    public static $model = \Modules\Management\CMSManagement\HeroSection\Database\Models\Model::class;

    public function run(): void
    {
        foreach (self::slides() as $i => $slide) {
            self::$model::create($slide + ['type' => 'image', 'is_active' => 'yes', 'display_order' => $i + 1]);
        }
    }

    /** @return array<int, array<string, ?string>> */
    public static function slides(): array
    {
        return [
            [
                'subheading'  => 'Your own online shop',
                'heading'     => 'Everything you need every day, in one place',
                'description' => 'Choose, order and pay when you receive it. Delivery all over the country.',
                'button_text' => 'Start shopping',
                'button_link' => '/shop',
                'background_color' => null,
            ],
            [
                'subheading'  => 'New collection',
                'heading'     => 'This week\'s new products are here',
                'description' => 'Selected quality products at good prices.',
                'button_text' => 'See new products',
                'button_link' => '/shop?sort=new',
                'background_color' => '#1f2a37',
            ],
            [
                'subheading'  => 'Cash on delivery',
                'heading'     => 'Pay when you receive the product',
                'description' => 'No advance payment. We call you to confirm after you order.',
                'button_text' => 'Order now',
                'button_link' => '/shop',
                'background_color' => '#a16207',
            ],
        ];
    }
}
