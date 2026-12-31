<?php
namespace Modules\Management\CMSManagement\FaqHeader\Database\Seeders;

use Illuminate\Database\Seeder as SeederClass;
use Faker\Factory as Faker;

class Seeder extends SeederClass
{
    /**
     * Run the database seeds.
     php artisan db:seed --class="Modules\Management\CMSManagement\FaqHeader\Database\Seeders\Seeder"
     */
    static $model = \Modules\Management\CMSManagement\FaqHeader\Database\Models\Model::class;

    public function run(): void
    {

        self::$model::create([
            'title' => 'Frequently asked questions',
            'content' => json_encode([
                'icon' => '❓',
                'subtitle' => 'Find the answers to your questions here',
            ]),
        ]);
    }
}