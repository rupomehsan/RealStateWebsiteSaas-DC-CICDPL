<?php

namespace Tests\Feature\Saas;

use App\Tenancy\PackageContent;
use Illuminate\Support\Facades\DB;
use Modules\Management\CMSManagement\HeroSection\Database\Models\Model as Hero;
use Modules\Management\ProductManagement\Product\Database\Models\Model as Product;
use Tests\TenancyTestCase;

/** Sample content of the Basic demo shop: any kind of product, video first, and safe to refresh. */
class SampleContentTest extends TenancyTestCase
{
    public function test_the_basic_sample_has_a_video_and_files_that_exist(): void
    {
        $shop = $this->makeTenant('sample-a', 'active', 'basic');
        PackageContent::provision($shop);
        PackageContent::addSample($shop);

        tenancy()->runAs($shop, function () {
            $hero = Hero::first();
            $this->assertSame('video', $hero->type);
            foreach ([$hero->video_url, $hero->background_image, '/saas/landing/hero-phone.mp4', '/saas/landing/hero-phone.jpg'] as $file) {
                $this->assertFileExists(public_path(ltrim($file, '/')));
            }
        });

        $page = json_encode($this->getJson($this->shopUrl($shop, 'api/v1/public/homepage-cms'))->assertOk()->json(), JSON_UNESCAPED_UNICODE);
        foreach (['ঘড়ি', 'ওয়াচ', 'ATM', 'default.png'] as $word) {
            $this->assertStringNotContainsString($word, $page);
        }
    }

    public function test_refresh_replaces_only_content_nobody_edited_and_keeps_ids(): void
    {
        $shop = $this->makeTenant('sample-b', 'active', 'basic');
        $other = $this->makeTenant('sample-c', 'active', 'basic');
        PackageContent::provision($shop);
        PackageContent::addSample($shop);
        PackageContent::provision($other);
        PackageContent::addSample($other);

        [$heroId, $productId] = tenancy()->runAs($shop, fn () => [Hero::first()->id, Product::first()->id]);

        // the old sample of both shops; the owner of the first one wrote an own hero
        DB::table('products')->update(['name' => 'Old sample']);
        DB::table('hero_sections')->where('tenant_id', $shop->id)->update(['heading' => 'Mine', 'updated_at' => now()->addHour()]);

        $done = PackageContent::refreshUntouched($shop);

        tenancy()->runAs($shop, function () use ($heroId, $productId) {
            $this->assertSame([[$heroId, 'Mine']], Hero::get()->map(fn ($h) => [$h->id, $h->heading])->all());
            $this->assertSame([$productId], Product::pluck('id')->all());
            $this->assertNotSame('Old sample', Product::first()->name);
        });
        $this->assertNotContains(\Modules\Management\SaaSManagement\Tenant\Database\Seeders\Basic\HeroSeeder::class, $done);
        $this->assertSame('Old sample', tenancy()->runAs($other, fn () => Product::first()->name), 'other shops untouched');
    }

    public function test_refresh_keeps_sub_categories_under_their_parent(): void
    {
        $shop = $this->makeTenant('sample-d', 'active', 'medium');
        PackageContent::provision($shop);
        PackageContent::addSample($shop);
        $links = fn () => DB::table('product_categories')->where('tenant_id', $shop->id)->orderBy('id')->pluck('parent_category_id', 'id')->all();

        $before = $links();
        $this->assertNotEmpty(array_filter($before));
        PackageContent::refreshUntouched($shop);
        $this->assertSame($before, $links());
    }
}
