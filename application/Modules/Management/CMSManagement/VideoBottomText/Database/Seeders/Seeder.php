<?php
namespace Modules\Management\CMSManagement\VideoBottomText\Database\Seeders;

use Illuminate\Database\Seeder as SeederClass;

class Seeder extends SeederClass
{
    /**
     * Run the database seeds.
     php artisan db:seed --class="Modules\Management\CMSManagement\VideoBottomText\Database\Seeders\Seeder"
     */
    static $model = \Modules\Management\CMSManagement\VideoBottomText\Database\Models\Model::class;

    public function run(): void
    {
        self::$model::create([
            'heading'       => 'See every detail of the product in the video',
            'subheading'    => 'Quality, finishing and packaging: see it all and order with confidence.',
            'display_order' => 1,
        ]);
    }
}
