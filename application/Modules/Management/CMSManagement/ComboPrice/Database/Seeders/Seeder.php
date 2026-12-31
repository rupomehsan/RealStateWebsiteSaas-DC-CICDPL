<?php
namespace Modules\Management\CMSManagement\ComboPrice\Database\Seeders;

use Illuminate\Database\Seeder as SeederClass;

class Seeder extends SeederClass
{
    /**
     * Run the database seeds.
     php artisan db:seed --class="Modules\Management\CMSManagement\ComboPrice\Database\Seeders\Seeder"
     */
    static $model = \Modules\Management\CMSManagement\ComboPrice\Database\Models\Model::class;

    public function run(): void
    {

        self::$model::create([
            'heading' => 'Our combo packs:',
            'content' => json_encode([
                'highlight_text' => 'quantity and price',
                'packages' => [
                    ['size' => '2 together', 'price' => '৳2850', 'note' => 'Save ৳130 when you buy together'],
                    ['size' => '3 together', 'price' => '৳4150', 'note' => 'Save ৳320 when you buy together'],
                ],
            ]),
        ]);
    }
}
