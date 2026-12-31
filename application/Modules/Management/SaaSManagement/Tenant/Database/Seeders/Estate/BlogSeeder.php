<?php

namespace Modules\Management\SaaSManagement\Tenant\Database\Seeders\Estate;

use Illuminate\Database\Seeder;

/** Example content of our own demo websites. A real customer starts empty. */
class BlogSeeder extends Seeder
{
    public static $model = \Modules\Management\BlogManagement\Blog\Database\Models\Model::class;

    public function run(): void
    {
        $category = \Modules\Management\BlogManagement\BlogCategory\Database\Models\Model::firstOrCreate(['name' => 'Buying tips'], ['sort_order' => 1, 'is_active' => 1]);
        foreach ([
            ['Papers to check before you buy a flat', '<p>Ask for the deed, the mutation, the approved plan and the latest tax receipts. Have a lawyer read them before you pay.</p>', 1],
            ['Rent or buy: how to decide', '<p>Compare the monthly rent with the loan instalment, and think about how long you will stay in the area.</p>', 6],
        ] as [$title, $content, $picture]) {
            self::$model::create(['title' => $title, 'content' => $content, 'blog_category_id' => $category->id, 'thumbnail_image' => "saas/estate/{$picture}.svg",
                'is_published' => 1, 'publish_date' => now()->toDateString(), 'status' => 'active']);
        }
    }
}
