<?php
namespace Modules\Management\CMSManagement\HeroSection\Database\Seeders;

use Illuminate\Database\Seeder as SeederClass;

class Seeder extends SeederClass
{
    /**
     * Run the database seeds.
     php artisan db:seed --class="Modules\Management\CMSManagement\HeroSection\Database\Seeders\Seeder"
     */
    static $model = \Modules\Management\CMSManagement\HeroSection\Database\Models\Model::class;

    public function run(): void
    {

        // description: 1st line = subtext under the heading, remaining lines = small badge pills.
        $description = "Choose what you like, order in a minute and pay when it arrives. We deliver all over the country.";
          

        self::$model::create([
            'heading'          => 'Good products, simple ordering',
            'subheading'       => 'Order today',
            'description'      => $description,
            'button_text'      => 'Contact us',
            'button_link'      => '#menu',
            'background_image' => 'default.png',
            'image_alt_text'   => 'Shop banner',
            'text_color'       => '#ffffff',
            'background_color' => '#1a1a2e',
            'is_active'        => 'yes',
            'display_order'    => 1,
        ]);
    }
}