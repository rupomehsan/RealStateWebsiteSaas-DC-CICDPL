<?php

namespace Modules\Management\SaaSManagement\Tenant\Database\Seeders\Estate;

use Illuminate\Database\Seeder;

/** Example content of our own demo websites. A real customer starts empty. */
class AgentSeeder extends Seeder
{
    public static $model = \Modules\Management\EstateManagement\Agent\Database\Models\Model::class;

    public function run(): void
    {
        foreach ([['Demo Agent One', 'Head of Sales'], ['Demo Agent Two', 'Property Consultant'], ['Demo Agent Three', 'Rental Consultant']] as $i => [$name, $job]) {
            self::$model::create(['name' => $name, 'designation' => $job, 'phone' => '0170000000' . ($i + 1), 'whatsapp' => '0170000000' . ($i + 1),
                'email' => 'agent' . ($i + 1) . '@example.com', 'bio' => 'Knows the area well and answers quickly.', 'display_order' => $i + 1]);
        }
    }
}
