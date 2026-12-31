<?php
namespace Modules\Management\CMSManagement\WhyFromUs\Database\Seeders;

use Illuminate\Database\Seeder as SeederClass;
use Faker\Factory as Faker;

class Seeder extends SeederClass
{
    /**
     * Run the database seeds.
     php artisan db:seed --class="Modules\Management\CMSManagement\WhyFromUs\Database\Seeders\Seeder"
     */
    static $model = \Modules\Management\CMSManagement\WhyFromUs\Database\Models\Model::class;

    public function run(): void
    {

        self::$model::create([
            'title' => 'Why buy from us?',
            'content' => json_encode([
                'pill_1_text' => '7-day replacement guarantee',
                'pill_2_text' => 'Pay all over the country',
                'pill_2_highlight' => 'on delivery',
                'cta_text' => '🖐 Order now',
                'cta_link' => '#orderForm',
                'note_text' => 'To order, enter your name, full address and mobile number in the form below.',
                'items' => [
                    '100% original, premium quality!',
                    'Fast delivery all over the country (in just 3-5 days)',
                    'Easy replacement if anything is wrong',
                    'No advance payment, pay after you receive it',
                ],
            ]),
        ]);
    }
}