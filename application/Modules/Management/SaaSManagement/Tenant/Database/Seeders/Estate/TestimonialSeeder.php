<?php

namespace Modules\Management\SaaSManagement\Tenant\Database\Seeders\Estate;

use Illuminate\Database\Seeder;

/** Example content of our own demo websites. A real customer starts empty. */
class TestimonialSeeder extends Seeder
{
    public static $model = \Modules\Management\CMSManagement\Testimonial\Database\Models\Model::class;

    public function run(): void
    {
        // Sample words for the demo only
        foreach ([
            ['Demo customer A', 'Uttara, Dhaka', 'They showed us four flats in one day and explained every paper.'],
            ['Demo customer B', 'Mirpur, Dhaka', 'We found a flat for rent within a week. The price was as written.'],
            ['Demo customer C', 'Chattogram', 'I bought land from abroad. They sent videos and kept me informed.'],
        ] as $i => [$name, $place, $text]) {
            self::$model::create(['customer_name' => $name, 'customer_location' => $place, 'testimonial_text' => $text, 'rating' => 5, 'is_published' => 1, 'review_type' => 'text', 'display_order' => $i + 1]);
        }
    }
}
