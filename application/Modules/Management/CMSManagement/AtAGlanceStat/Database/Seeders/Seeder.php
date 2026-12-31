<?php
namespace Modules\Management\CMSManagement\AtAGlanceStat\Database\Seeders;

use Illuminate\Database\Seeder as SeederClass;

class Seeder extends SeederClass
{
    /**
     * Run the database seeds.
     php artisan db:seed --class="Modules\Management\CMSManagement\AtAGlanceStat\Database\Seeders\Seeder"
     */
    static $model = \Modules\Management\CMSManagement\AtAGlanceStat\Database\Models\Model::class;

    public function run(): void
    {
        // Only what every shop can say truthfully: no invented customer numbers
        self::$model::create([
            'heading' => 'At a glance',
            'content' => json_encode([
                ['value' => '64 districts', 'label' => 'Home delivery'],
                ['value' => '৳0', 'label' => 'Advance payment'],
                ['value' => '7 days', 'label' => 'Easy replacement'],
                ['value' => '100%', 'label' => 'Original product'],
            ]),
        ]);
    }
}
