<?php

namespace Modules\Management\SaaSManagement\Tenant\Database\Seeders\Estate;

use Illuminate\Database\Seeder;

/** Example content of our own demo websites. A real customer starts empty. */
class InquirySeeder extends Seeder
{
    public static $model = \Modules\Management\EstateManagement\Inquiry\Database\Models\Model::class;

    public function run(): void
    {
        $properties = \Modules\Management\EstateManagement\Property\Database\Models\Model::orderBy('id')->limit(3)->pluck('id');
        foreach ([['Demo visitor 1', 'visit', 'new'], ['Demo visitor 2', 'price', 'contacted'], ['Demo visitor 3', 'booking', 'negotiating']] as $i => [$name, $kind, $stage]) {
            self::$model::create(['name' => $name, 'phone' => '0180000000' . ($i + 1), 'inquiry_type' => $kind, 'lead_stage' => $stage, 'property_id' => $properties[$i] ?? null,
                'visit_date' => $kind === 'visit' ? now()->addDays(2)->toDateString() : null, 'message' => 'I would like to know more about this property.']);
        }
    }
}
