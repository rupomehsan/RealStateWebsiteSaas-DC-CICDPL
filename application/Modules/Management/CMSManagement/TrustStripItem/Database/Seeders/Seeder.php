<?php
namespace Modules\Management\CMSManagement\TrustStripItem\Database\Seeders;

use Illuminate\Database\Seeder as SeederClass;

class Seeder extends SeederClass
{
    /**
     * Run the database seeds.
     php artisan db:seed --class="Modules\Management\CMSManagement\TrustStripItem\Database\Seeders\Seeder"
     */
    static $model = \Modules\Management\CMSManagement\TrustStripItem\Database\Models\Model::class;

    public function run(): void
    {

        self::$model::create([
            'heading' => 'Trust strip',
            'content' => json_encode([
                ['icon' => '🏆', 'text' => '100% original product'],
                ['icon' => '🚚', 'text' => 'Delivery all over the country'],
                ['icon' => '🔄', 'text' => '7-day replacement guarantee'],
                ['icon' => '💵', 'text' => 'Cash on delivery'],
            ]),
        ]);
    }
}
