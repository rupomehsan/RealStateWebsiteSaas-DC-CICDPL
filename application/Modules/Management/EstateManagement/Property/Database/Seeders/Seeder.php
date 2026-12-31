<?php
namespace Modules\Management\EstateManagement\Property\Database\Seeders;

use Illuminate\Database\Seeder as SeederClass;
use Faker\Factory as Faker;

class Seeder extends SeederClass
{
    /**
     * Run the database seeds.
     php artisan db:seed --class="Modules\Management\EstateManagement\Property\Database\Seeders\Seeder"
     */
    static $model = \Modules\Management\EstateManagement\Property\Database\Models\Model::class;

    public function run(): void
    {
        $faker = Faker::create();
        self::$model::truncate();

                $propertyTypeIds = \Modules\Management\EstateManagement\PropertyType\Database\Models\Model::pluck('id')->toArray();
                $projectIds = \Modules\Management\EstateManagement\Project\Database\Models\Model::pluck('id')->toArray();
                $agentIds = \Modules\Management\EstateManagement\Agent\Database\Models\Model::pluck('id')->toArray();

        for ($i = 1; $i <= 100; $i++) {
            self::$model::create([                'title' => $faker->text(200),
                'property_type_id' => !empty($propertyTypeIds) ? $propertyTypeIds[array_rand($propertyTypeIds)] : null,
                'project_id' => !empty($projectIds) ? $projectIds[array_rand($projectIds)] : null,
                'agent_id' => !empty($agentIds) ? $agentIds[array_rand($agentIds)] : null,
                'purpose' => $faker->randomElement(array (
  0 => 'sale',
  1 => 'rent',
)),
                'availability' => $faker->randomElement(array (
  0 => 'available',
  1 => 'booked',
  2 => 'sold',
  3 => 'rented',
)),
                'price' => $faker->randomFloat(2, 0, 1000),
                'price_note' => $faker->text(100),
                'location' => $faker->text(150),
                'address' => $faker->text(255),
                'size_sqft' => $faker->randomFloat(2, 0, 1000),
                'land_size' => $faker->text(60),
                'bedrooms' => $faker->randomNumber(5),
                'bathrooms' => $faker->randomNumber(5),
                'balconies' => $faker->randomNumber(5),
                'floor_no' => $faker->text(30),
                'parking' => $faker->randomNumber(5),
                'facing' => $faker->text(40),
                'cover_image' => $faker->text(255),
                'gallery' => $faker->word,
                'short_description' => $faker->paragraph,
                'description' => $faker->paragraph,
                'features' => $faker->paragraph,
                'video_link' => $faker->word,
                'map' => $faker->paragraph,
                'is_featured' => $faker->randomElement(array (
  0 => 'yes',
  1 => 'no',
)),
            ]);
        }
    }
}