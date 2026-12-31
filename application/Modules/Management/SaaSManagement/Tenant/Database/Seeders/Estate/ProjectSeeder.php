<?php

namespace Modules\Management\SaaSManagement\Tenant\Database\Seeders\Estate;

use Illuminate\Database\Seeder;

/** Example content of our own demo websites. A real customer starts empty. */
class ProjectSeeder extends Seeder
{
    public static $model = \Modules\Management\EstateManagement\Project\Database\Models\Model::class;

    public function run(): void
    {
        foreach ([
            ['Lake View Residence', 'ongoing', 'Bashundhara, Dhaka', 40, 10, '12 months', 9500000, 1],
            ['Green Garden Homes', 'upcoming', 'Purbachal, Dhaka', 64, 9, '30 months', 7200000, 2],
            ['City Square Tower', 'completed', 'Dhanmondi, Dhaka', 28, 14, '-6 months', 15000000, 5],
        ] as $i => [$title, $stage, $place, $units, $floors, $when, $price, $picture]) {
            self::$model::create(['title' => $title, 'project_stage' => $stage, 'location' => $place, 'address' => $place, 'total_units' => $units, 'total_floors' => $floors,
                'land_area' => ($i + 8) . ' katha', 'handover_date' => now()->modify($when)->toDateString(), 'starting_price' => $price, 'is_featured' => 'yes', 'display_order' => $i + 1,
                'cover_image' => "saas/estate/{$picture}.svg", 'gallery' => json_encode(['saas/estate/3.svg', 'saas/estate/6.svg']),
                'short_description' => 'Well planned flats with open space, light and air.', 'description' => '<p>A calm address close to schools, hospitals and main roads.</p>',
                'features' => "Two lifts\nFull generator backup\nRooftop garden\nCCTV and guards\nCar parking"]);
        }
    }
}
