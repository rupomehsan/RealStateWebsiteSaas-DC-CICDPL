<?php

namespace Modules\Management\SaaSManagement\Tenant\Database\Seeders\Estate;

use Illuminate\Database\Seeder;

/** Example content of our own demo websites. A real customer starts empty. */
class PropertySeeder extends Seeder
{
    public static $model = \Modules\Management\EstateManagement\Property\Database\Models\Model::class;

    public function run(): void
    {
        $types    = \Modules\Management\EstateManagement\PropertyType\Database\Models\Model::pluck('id', 'name');
        $projects = \Modules\Management\EstateManagement\Project\Database\Models\Model::orderBy('id')->pluck('id');
        $agents   = \Modules\Management\EstateManagement\Agent\Database\Models\Model::orderBy('id')->pluck('id');

        foreach ([
            // title, type, purpose, price, note, area, sqft, land, beds, baths, picture, state, project
            ['South facing flat by the lake', 'Apartment', 'sale', 12500000, 'Negotiable', 'Bashundhara, Dhaka', 1650, null, 3, 3, 1, 'available', 0],
            ['Family flat with two balconies', 'Apartment', 'rent', 45000, 'per month', 'Dhanmondi, Dhaka', 1400, null, 3, 2, 2, 'available', null],
            ['Duplex house with garden', 'House', 'sale', 42000000, null, 'Uttara, Dhaka', 3800, '5 katha', 5, 5, 4, 'available', null],
            ['Ready plot near the main road', 'Land', 'sale', 9000000, null, 'Purbachal, Dhaka', null, '5 katha', null, null, 3, 'available', null],
            ['Office floor in a new building', 'Office', 'rent', 160000, 'per month', 'Gulshan, Dhaka', 2600, null, null, 2, 5, 'available', null],
            ['Small flat for a new family', 'Apartment', 'sale', 6800000, null, 'Mirpur, Dhaka', 950, null, 2, 2, 6, 'booked', null],
            ['Shop space on the ground floor', 'Shop', 'rent', 35000, 'per month', 'Mirpur, Dhaka', 320, null, null, 1, 7, 'available', null],
            ['Quiet house on a corner plot', 'House', 'sale', 31000000, null, 'Bashundhara, Dhaka', 3100, '4 katha', 4, 4, 8, 'sold', null],
        ] as $i => [$title, $type, $purpose, $price, $note, $area, $sqft, $land, $beds, $baths, $picture, $state, $project]) {
            self::$model::create(['title' => $title, 'property_type_id' => $types[$type] ?? null, 'purpose' => $purpose, 'price' => $price, 'price_note' => $note, 'location' => $area,
                'address' => $area, 'size_sqft' => $sqft, 'land_size' => $land, 'bedrooms' => $beds, 'bathrooms' => $baths, 'balconies' => $beds ? 2 : null, 'parking' => $beds ? 1 : null,
                'facing' => 'South', 'availability' => $state, 'is_featured' => $i < 3 ? 'yes' : 'no', 'cover_image' => "saas/estate/{$picture}.svg",
                'gallery' => json_encode(['saas/estate/' . ($picture % 8 + 1) . '.svg', 'saas/estate/' . (($picture + 2) % 8 + 1) . '.svg']),
                'project_id' => $project === null ? null : ($projects[$project] ?? null), 'agent_id' => $agents[$i % max(1, count($agents))] ?? null,
                'short_description' => 'Good light and air, close to schools and shops.', 'description' => '<p>A well kept property in a calm part of the area. Papers are ready to check.</p>',
                'features' => "24 hour water and electricity\nGuard at the gate\nWide road in front\nClose to schools"]);
        }
    }
}
