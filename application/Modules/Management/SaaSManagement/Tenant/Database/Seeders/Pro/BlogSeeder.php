<?php

namespace Modules\Management\SaaSManagement\Tenant\Database\Seeders\Pro;

use Illuminate\Database\Seeder;
use Modules\Management\BlogManagement\BlogCategory\Database\Models\Model as BlogCategory;

class BlogSeeder extends Seeder
{
    public static $model = \Modules\Management\BlogManagement\Blog\Database\Models\Model::class;

    public function run(): void
    {
        $category = BlogCategory::query()->orderBy('id')->first()
            ?? BlogCategory::create(['name' => 'Shopping tips', 'sort_order' => 1, 'is_active' => 1]);

        $posts = [
            ['5 things to check before you shop online', '<p>The description, photos, price, delivery charge and return rules. Checking these five things before you order saves trouble.</p><p>Also see if the shop shows its phone number and address.</p>'],
            ['How to choose the right size', '<p>Compare your measurements with the size chart. If you are between two sizes, take the larger one.</p>'],
        ];

        foreach ($posts as [$title, $content]) {
            self::$model::create([
                'title' => $title, 'content' => $content, 'blog_category_id' => $category->id,
                'is_published' => 1, 'publish_date' => now()->toDateString(), 'status' => 'active',
            ]);
        }
    }
}
