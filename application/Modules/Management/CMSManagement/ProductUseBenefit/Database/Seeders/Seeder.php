<?php
namespace Modules\Management\CMSManagement\ProductUseBenefit\Database\Seeders;

use Illuminate\Database\Seeder as SeederClass;

class Seeder extends SeederClass
{
    /**
     * Run the database seeds.
     php artisan db:seed --class="Modules\Management\CMSManagement\ProductUseBenefit\Database\Seeders\Seeder"
     */
    static $model = \Modules\Management\CMSManagement\ProductUseBenefit\Database\Models\Model::class;

    public function run(): void
    {

        self::$model::create([
            'heading' => 'Benefits of',
            'content' => json_encode([
                'highlight_text' => 'using the product',
                'items' => [
                    'Saves both time and trouble in your daily work',
                    'Easy to use, nothing special to learn',
                    'Durable quality, stays like new for a long time',
                    'Easy to care for and keep clean',
                    'Beautiful packaging, ideal as a gift too',
                    'Suitable for the whole family',
                ],
            ]),
        ]);
    }
}
