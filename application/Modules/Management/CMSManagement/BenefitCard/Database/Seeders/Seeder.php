<?php
namespace Modules\Management\CMSManagement\BenefitCard\Database\Seeders;

use Illuminate\Database\Seeder as SeederClass;

class Seeder extends SeederClass
{
    /**
     * Run the database seeds.
     php artisan db:seed --class="Modules\Management\CMSManagement\BenefitCard\Database\Seeders\Seeder"
     */
    static $model = \Modules\Management\CMSManagement\BenefitCard\Database\Models\Model::class;

    /** Reasons to buy that are true for any shop with cash on delivery. */
    public function run(): void
    {
        $rows = [
            ['🚚', 'Delivery all over the country', 'Home delivery inside and outside Dhaka.'],
            ['💵', 'Cash on delivery', 'Pay when you receive the product.'],
            ['↩️', 'Easy returns', 'Tell us within 7 days if there is a problem.'],
            ['📞', 'Help by phone', 'Call us with any question.'],
        ];

        foreach ($rows as $i => [$icon, $title, $description]) {
            self::$model::create([
                'icon' => $icon,
                'title' => $title,
                'description' => $description,
                'display_order' => $i + 1,
                'is_active' => 'yes',
            ]);
        }
    }
}
