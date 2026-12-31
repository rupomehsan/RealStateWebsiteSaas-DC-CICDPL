<?php
namespace Modules\Management\CMSManagement\ProductDetail\Database\Seeders;

use Illuminate\Database\Seeder as SeederClass;

class Seeder extends SeederClass
{
    /**
     * Run the database seeds.
     php artisan db:seed --class="Modules\Management\CMSManagement\ProductDetail\Database\Seeders\Seeder"
     */
    static $model = \Modules\Management\CMSManagement\ProductDetail\Database\Models\Model::class;

    public function run(): void
    {
        self::$model::create([
            'heading'     => 'Product details',
            'image'       => 'saas/landing/product-2.jpg',
            'title'       => 'Get to know our product',
            'description' => json_encode([
                ['icon' => '✅', 'text' => 'Made from selected, high quality materials'],
                ['icon' => '✅', 'text' => 'Perfect finishing, made to last'],
                ['icon' => '✅', 'text' => 'Every piece is checked before it is sent'],
                ['icon' => '✅', 'text' => 'Strong and safe packaging'],
            ]),
        ]);
    }
}
