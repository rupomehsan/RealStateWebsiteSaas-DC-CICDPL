<?php

namespace Modules\Management\SaaSManagement\Tenant\Database\Seeders\Basic;

use Illuminate\Database\Seeder;

class FaqSeeder extends Seeder
{
    public static $model = \Modules\Management\FAQManagement\FAQ\Database\Models\Model::class;

    public function run(): void
    {
        $faqs = [
            ['Product', 'Will the product look like the photos?', 'Yes. Every product is checked before it is sent. Take a look when it arrives, then pay.'],
            ['Order', 'How do I order?', 'Enter your name, mobile number and address in the order form on this page and confirm. We will call you to confirm the order.'],
            ['Delivery', 'How many days does delivery take?', 'Usually 1-2 working days inside Dhaka and 3-5 working days outside Dhaka.'],
            ['Payment', 'How do I pay?', 'You pay when you receive the product (cash on delivery).'],
            ['Payment', 'Do I have to pay in advance?', 'No, no advance payment is needed.'],
            ['Complaints', 'How do I get a replacement or return?', 'If anything is wrong with the product, contact us within 7 days of delivery.'],
        ];

        foreach ($faqs as $i => [$category, $question, $answer]) {
            self::$model::create([
                'question' => $question, 'answer' => $answer, 'category' => $category,
                'display_order' => $i + 1, 'is_active' => 'yes', 'view_count' => 0, 'helpful_count' => 0,
            ]);
        }
    }
}
