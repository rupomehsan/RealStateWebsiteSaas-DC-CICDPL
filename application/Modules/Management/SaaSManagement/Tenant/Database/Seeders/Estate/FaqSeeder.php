<?php

namespace Modules\Management\SaaSManagement\Tenant\Database\Seeders\Estate;

use Illuminate\Database\Seeder;

/** Example content of our own demo websites. A real customer starts empty. */
class FaqSeeder extends Seeder
{
    public static $model = \Modules\Management\FAQManagement\FAQ\Database\Models\Model::class;

    public function run(): void
    {
        foreach ([
            ['How do I book a visit?', 'Open a property and send the form with your phone number. We call you to fix a time.'],
            ['Can I get a bank loan?', 'Yes. We help you with the papers most banks ask for.'],
            ['Is the price negotiable?', 'Some prices are. It is written next to the price.'],
            ['Do you help with registration?', 'Yes, from checking the papers to registration and handover.'],
        ] as $i => [$question, $answer]) {
            self::$model::create(['question' => $question, 'answer' => $answer, 'display_order' => $i + 1, 'is_active' => 'yes']);
        }
    }
}
