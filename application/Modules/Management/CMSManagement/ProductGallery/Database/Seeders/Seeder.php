<?php
namespace Modules\Management\CMSManagement\ProductGallery\Database\Seeders;

use Illuminate\Database\Seeder as SeederClass;

class Seeder extends SeederClass
{
    /**
     * Run the database seeds.
     php artisan db:seed --class="Modules\Management\CMSManagement\ProductGallery\Database\Seeders\Seeder"
     */
    static $model = \Modules\Management\CMSManagement\ProductGallery\Database\Models\Model::class;

    public function run(): void
    {
        self::$model::create([
            'heading' => 'Product gallery',
            'images'  => json_encode([
                ['image' => 'saas/landing/product-1.jpg', 'tag_text' => '100% original product!', 'product_code' => 'PRD-101'],
                ['image' => 'saas/landing/product-2.jpg', 'tag_text' => '', 'product_code' => ''],
                ['image' => 'saas/landing/product-3.jpg', 'tag_text' => '', 'product_code' => ''],
            ]),
        ]);
    }
}
