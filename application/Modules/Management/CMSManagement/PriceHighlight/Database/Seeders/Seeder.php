<?php
namespace Modules\Management\CMSManagement\PriceHighlight\Database\Seeders;

use Illuminate\Database\Seeder as SeederClass;

class Seeder extends SeederClass
{
    /**
     * Run the database seeds.
     php artisan db:seed --class="Modules\Management\CMSManagement\PriceHighlight\Database\Seeders\Seeder"
     */
    static $model = \Modules\Management\CMSManagement\PriceHighlight\Database\Models\Model::class;

    public function run(): void
    {

        self::$model::create([
            'heading' => 'Price of the product only',
            'content' => json_encode([
                'package_1' => ['size' => 'Regular pack', 'price' => '৳1490'],
                'package_2' => ['size' => 'Gift pack', 'price' => '৳1690'],
            ]),
        ]);
    }
}
