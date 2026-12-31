<?php
namespace Modules\Management\EstateManagement\Inquiry\Database\Seeders;

use Illuminate\Database\Seeder as SeederClass;
use Faker\Factory as Faker;

class Seeder extends SeederClass
{
    /**
     * Run the database seeds.
     php artisan db:seed --class="Modules\Management\EstateManagement\Inquiry\Database\Seeders\Seeder"
     */
    static $model = \Modules\Management\EstateManagement\Inquiry\Database\Models\Model::class;

    public function run(): void
    {
        $faker = Faker::create();
        self::$model::truncate();

                $propertyIds = \Modules\Management\EstateManagement\Property\Database\Models\Model::pluck('id')->toArray();
                $projectIds = \Modules\Management\EstateManagement\Project\Database\Models\Model::pluck('id')->toArray();

        for ($i = 1; $i <= 100; $i++) {
            self::$model::create([                'name' => $faker->text(150),
                'phone' => $faker->word,
                'email' => $faker->word,
                'property_id' => !empty($propertyIds) ? $propertyIds[array_rand($propertyIds)] : null,
                'project_id' => !empty($projectIds) ? $projectIds[array_rand($projectIds)] : null,
                'inquiry_type' => $faker->randomElement(array (
  0 => 'general',
  1 => 'visit',
  2 => 'price',
  3 => 'booking',
)),
                'visit_date' => $faker->dateTime()->format('Y-m-d H:i:s'),
                'message' => $faker->paragraph,
                'lead_stage' => $faker->randomElement(array (
  0 => 'new',
  1 => 'contacted',
  2 => 'visited',
  3 => 'negotiating',
  4 => 'won',
  5 => 'lost',
)),
                'note' => $faker->paragraph,
            ]);
        }
    }
}