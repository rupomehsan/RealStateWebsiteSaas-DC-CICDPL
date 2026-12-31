<?php
namespace Modules\Management\FAQManagement\FAQ\Database\Seeders;

use Illuminate\Database\Seeder as SeederClass;
use Faker\Factory as Faker;

class Seeder extends SeederClass
{
    /**
     * Run the database seeds.
     php artisan db:seed --class="Modules\Management\FAQManagement\FAQ\Database\Seeders\Seeder"
     */
    static $model = \Modules\Management\FAQManagement\FAQ\Database\Models\Model::class;

    public function run(): void
    {

        $faqs = [
            [
                'question'      => 'Do you offer home delivery?',
                'answer'        => 'Yes, we deliver to your home inside and outside Dhaka. The delivery charge depends on the area.',
                'category'      => 'Delivery',
                'display_order' => 1,
            ],
            [
                'question'      => 'How soon will I get my order?',
                'answer'        => 'Usually within 1-2 working days inside Dhaka and 3-5 working days outside Dhaka.',
                'category'      => 'Delivery',
                'display_order' => 2,
            ],
            [
                'question'      => 'How can I cancel an order?',
                'answer'        => 'Contact us by WhatsApp or phone before the order is sent out and we will cancel it.',
                'category'      => 'Order',
                'display_order' => 3,
            ],
            [
                'question'      => 'How do I pay?',
                'answer'        => 'You pay in cash when you receive the product (cash on delivery).',
                'category'      => 'Payment',
                'display_order' => 4,
            ],
            [
                'question'      => 'Will the product look like the photos?',
                'answer'        => 'Yes. Every product is checked before it is sent. Take a look when it arrives, then pay.',
                'category'      => 'Product',
                'display_order' => 5,
            ],
            [
                'question'      => 'Is there a minimum order?',
                'answer'        => 'The minimum order is ৳200. We may not be able to deliver smaller orders.',
                'category'      => 'Order',
                'display_order' => 6,
            ],
            [
                'question'      => 'Can I add a special request?',
                'answer'        => 'Yes, write it in the "Special instructions" field of the order form.',
                'category'      => 'Order',
                'display_order' => 7,
            ],
            [
                'question'      => 'Where do I find your offers?',
                'answer'        => 'We share our offers on our Facebook page and WhatsApp.',
                'category'      => 'Offers',
                'display_order' => 8,
            ],
            [
                'question'      => 'What if the product arrives damaged?',
                'answer'        => 'Contact us right away. We will send it again or refund you.',
                'category'      => 'Complaints',
                'display_order' => 9,
            ],
            [
                'question'      => 'Do you take bulk orders?',
                'answer'        => 'Yes. For bulk orders contact us by phone or WhatsApp and ask for a special price.',
                'category'      => 'Order',
                'display_order' => 10,
            ],
        ];

        foreach ($faqs as $faq) {
            self::$model::create([
                'question'      => $faq['question'],
                'answer'        => $faq['answer'],
                'category'      => $faq['category'],
                'display_order' => $faq['display_order'],
                'is_active'     => 'yes',
                'view_count'    => 0,
                'helpful_count' => 0,
            ]);
        }
    }
}