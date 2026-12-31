<?php
namespace Modules\Management\EstateManagement\Project\Database\Seeders;

use Illuminate\Database\Seeder as SeederClass;
use Faker\Factory as Faker;

class Seeder extends SeederClass
{
    /**
     * Run the database seeds.
     php artisan db:seed --class="Modules\Management\EstateManagement\Project\Database\Seeders\Seeder"
     */
    static $model = \Modules\Management\EstateManagement\Project\Database\Models\Model::class;

    public function run(): void
    {
        $faker = Faker::create();
        self::$model::truncate();


        for ($i = 1; $i <= 100; $i++) {
            self::$model::create([                'title' => $faker->text(200),
                'project_stage' => $faker->randomElement(array (
  0 => 'upcoming',
  1 => 'ongoing',
  2 => 'completed',
)),
                'cover_image' => $faker->text(255),
                'gallery' => $faker->word,
                'location' => $faker->text(150),
                'address' => $faker->text(255),
                'land_area' => $faker->text(60),
                'total_floors' => $faker->randomNumber(5),
                'total_units' => $faker->randomNumber(5),
                'handover_date' => $faker->dateTime()->format('Y-m-d H:i:s'),
                'starting_price' => $faker->randomFloat(2, 0, 1000),
                'short_description' => $faker->paragraph,
                'description' => $faker->paragraph,
                'features' => $faker->paragraph,
                'video_link' => $faker->word,
                'map' => $faker->paragraph,
                'brochure' => $faker->word,
                'is_featured' => $faker->randomElement(array (
  0 => 'yes',
  1 => 'no',
)),
                'display_order' => $faker->randomNumber(5),
            ]);
        }
    }
}