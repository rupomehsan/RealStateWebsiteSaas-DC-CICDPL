<?php
namespace Modules\Management\CMSManagement\OrderForm\Database\Seeders;

use Illuminate\Database\Seeder as SeederClass;

class Seeder extends SeederClass
{
    /**
     * Run the database seeds.
     php artisan db:seed --class="Modules\Management\CMSManagement\OrderForm\Database\Seeders\Seeder"
     */
    static $model = \Modules\Management\CMSManagement\OrderForm\Database\Models\Model::class;

    public function run(): void
    {

        self::$model::create([
            'heading' => '🛒 Order now',
            'content' => json_encode([
                'subtitle' => 'Cash on delivery · No advance payment',
            ]),
        ]);
    }
}
