<?php

namespace App\Http\Controllers;

use Modules\Management\ProductManagement\Product\Database\Models\Model as Product;
use Modules\Management\ProductManagement\ProductCategory\Database\Models\Model as Category;
use Modules\Management\WebsiteManagement\CustomPage\Database\Models\Model as CustomPage;

/** Categories, custom pages and products a button of the Professional shop can lead to (LinkInput.vue in the panel). */
class LinkTargetsController extends Controller
{
    public function __invoke()
    {
        $list = fn (string $model, string $title, string $kind, string $path) => $model::active()
            ->whereNotNull('slug')->whereNotNull($title)->orderBy($title)->limit(1000)->pluck($title, 'slug')
            ->map(fn ($name, $slug) => ['label' => "$kind: $name", 'value' => "$path/$slug"])->values();

        return response()->json(['status' => 'success', 'data' => [
            ...$this->categories(),
            ...$list(CustomPage::class, 'page_title', 'Page', '/page'),
            ...$list(Product::class, 'name', 'Product', '/product'),
        ]]);
    }

    /** Main categories first, each followed by its own sub-categories */
    private function categories(): array
    {
        $all  = Category::active()->whereNotNull('slug')->orderBy('display_order')->orderBy('id')->get(['id', 'slug', 'category_name', 'parent_category_id']);
        $row  = fn ($c, string $name) => ['label' => "Category: $name", 'value' => "/category/$c->slug"];
        $main = $all->filter(fn ($c) => !$all->contains('id', $c->parent_category_id));

        return $main->flatMap(fn ($c) => [$row($c, $c->category_name),
            ...$all->where('parent_category_id', $c->id)->map(fn ($sub) => $row($sub, "$c->category_name › $sub->category_name"))])->values()->all();
    }
}
