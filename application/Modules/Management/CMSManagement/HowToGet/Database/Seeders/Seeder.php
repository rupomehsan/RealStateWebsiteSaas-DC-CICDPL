<?php
namespace Modules\Management\CMSManagement\HowToGet\Database\Seeders;

use Illuminate\Database\Seeder as SeederClass;

class Seeder extends SeederClass
{
    /**
     * Run the database seeds.
     php artisan db:seed --class="Modules\Management\CMSManagement\HowToGet\Database\Seeders\Seeder"
     */
    static $model = \Modules\Management\CMSManagement\HowToGet\Database\Models\Model::class;

    public function run(): void
    {

        self::$model::create([
            'title' => 'How do you get it?',
            'content' => json_encode([
                ['num' => '1', 'title' => 'Order now',   'description' => 'Enter your name, phone and address in the form below'],
                ['num' => '2', 'title' => 'Confirm it',  'description' => 'Our team calls you to confirm the order'],
                ['num' => '3', 'title' => 'Get it delivered',  'description' => 'It reaches your door within 3-5 working days'],
                ['num' => '4', 'title' => 'Pay',  'description' => 'Pay cash when the product is in your hands'],
            ]),
        ]);
    }
}
