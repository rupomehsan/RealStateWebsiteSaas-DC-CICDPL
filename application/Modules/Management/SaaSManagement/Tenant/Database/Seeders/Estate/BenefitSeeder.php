<?php

namespace Modules\Management\SaaSManagement\Tenant\Database\Seeders\Estate;

use Illuminate\Database\Seeder;

/** Example content of our own demo websites. A real customer starts empty. */
class BenefitSeeder extends Seeder
{
    public static $model = \Modules\Management\CMSManagement\BenefitCard\Database\Models\Model::class;

    public function run(): void
    {
        foreach ([
            ['Papers checked', 'We check the documents of every property before we list it.', 'fa-solid fa-file-circle-check'],
            ['Visit any day', 'Pick a time and our team takes you there.', 'fa-solid fa-calendar-check'],
            ['Clear prices', 'The price you see is the price we talk about.', 'fa-solid fa-tag'],
            ['Help until handover', 'Loan, registration and handover support.', 'fa-solid fa-handshake'],
        ] as $i => [$title, $text, $icon]) {
            self::$model::create(['title' => $title, 'description' => $text, 'icon' => $icon, 'display_order' => $i + 1, 'is_active' => 'yes']);
        }
    }
}
