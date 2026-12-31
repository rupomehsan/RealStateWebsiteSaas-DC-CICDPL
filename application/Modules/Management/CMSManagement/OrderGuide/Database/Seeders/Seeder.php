<?php
namespace Modules\Management\CMSManagement\OrderGuide\Database\Seeders;

use Illuminate\Database\Seeder as SeederClass;
use Faker\Factory as Faker;

class Seeder extends SeederClass
{
    /**
     * Run the database seeds.
     php artisan db:seed --class="Modules\Management\CMSManagement\OrderGuide\Database\Seeders\Seeder"
     */
    static $model = \Modules\Management\CMSManagement\OrderGuide\Database\Models\Model::class;

    public function run(): void
    {

        self::$model::create([
            'title' => '📦 How to order',
            'content' => json_encode([
                'subtitle' => 'Two easy ways to order, choose the one you like',
                'whatsapp_heading' => 'Order on WhatsApp',
                'whatsapp_cta' => 'Contact us on WhatsApp',
                'whatsapp_steps' => [
                    '🛒 Choose the product in the order form',
                    '📝 Fill in your name, mobile number and address',
                    '🚚 Select the delivery area',
                    '💚 Tap the "Order on WhatsApp" button',
                    '✅ WhatsApp opens with your order ready, just press Send',
                ],
                'messenger_heading' => 'Order on Messenger',
                'messenger_cta' => 'Contact us on Messenger',
                'messenger_steps' => [
                    '🛒 Choose the product in the order form',
                    '📝 Fill in your name, mobile number and address',
                    '🚚 Select the delivery area',
                    '💙 Tap the button below or the Messenger icon in the navigation',
                    '📋 Your order is copied. Messenger opens, paste it and press Send',
                ],
            ]),
        ]);
    }
}