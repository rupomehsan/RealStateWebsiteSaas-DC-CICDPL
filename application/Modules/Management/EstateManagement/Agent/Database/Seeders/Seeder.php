<?php
namespace Modules\Management\EstateManagement\Agent\Database\Seeders;

use Illuminate\Database\Seeder as SeederClass;
use Faker\Factory as Faker;

class Seeder extends SeederClass
{
    /**
     * Run the database seeds.
     php artisan db:seed --class="Modules\Management\EstateManagement\Agent\Database\Seeders\Seeder"
     */
    static $model = \Modules\Management\EstateManagement\Agent\Database\Models\Model::class;

    public function run(): void
    {
        $faker = Faker::create();
        self::$model::truncate();


        for ($i = 1; $i <= 100; $i++) {
            self::$model::create([                'name' => $faker->text(150),
                'designation' => $faker->text(150),
                'photo' => $faker->text(255),
                'phone' => $faker->word,
                'whatsapp' => $faker->text(30),
                'email' => $faker->word,
                'bio' => $faker->paragraph,
                'facebook' => $faker->word,
                'linkedin' => $faker->word,
                'display_order' => $faker->randomNumber(5),
            ]);
        }
    }
}