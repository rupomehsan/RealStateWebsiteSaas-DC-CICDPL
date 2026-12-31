<?php

namespace Modules\Management\SaaSManagement\Tenant\Database\Seeders\Basic;

use Illuminate\Database\Seeder;

/** Basic sells one product: one sample to replace. */
class ProductSeeder extends Seeder
{
    public static $model = \Modules\Management\ProductManagement\Product\Database\Models\Model::class;

    public function run(): void
    {
        self::$model::create([
            'name'          => 'Premium Quality Product',
            'description'   => 'Made from the best materials, every piece is checked before it is sent. Write the name, photos, price and details of your own product here.',
            'regular_price' => 1990,
            'sales_price'   => 1490,
            'sku'           => 'PRD-101',
            'image'         => ['saas/landing/product-1.jpg'],
            'is_featured'   => 1,
            'quantity'      => 500,
            'status'        => 'active',
        ]);
    }
}
