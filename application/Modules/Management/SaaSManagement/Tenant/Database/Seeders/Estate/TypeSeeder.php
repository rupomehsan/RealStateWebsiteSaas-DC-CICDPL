<?php

namespace Modules\Management\SaaSManagement\Tenant\Database\Seeders\Estate;

use Illuminate\Database\Seeder;

/** Example content of our own demo websites. A real customer starts empty. */
class TypeSeeder extends Seeder
{
    public static $model = \Modules\Management\EstateManagement\PropertyType\Database\Models\Model::class;

    public function run(): void
    {
        foreach ([['Apartment', 'fa-solid fa-building'], ['House', 'fa-solid fa-house-chimney'], ['Land', 'fa-solid fa-map-location-dot'], ['Office', 'fa-solid fa-briefcase'], ['Shop', 'fa-solid fa-store']] as $i => [$name, $icon]) {
            self::$model::create(['name' => $name, 'icon' => $icon, 'display_order' => $i + 1]);
        }
    }
}
