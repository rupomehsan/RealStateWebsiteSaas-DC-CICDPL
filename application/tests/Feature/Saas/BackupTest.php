<?php

namespace Tests\Feature\Saas;

use App\Support\DemoProducts;
use App\Support\ShopCache;
use App\Tenancy\TenantData;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Modules\Management\OrderManagement\Order\Database\Models\Model as Order;
use Modules\Management\OrderManagement\Order\Database\Models\OrderItemModel as Item;
use Modules\Management\ProductManagement\Attribute\Database\Models\AttributeOptionModel as Option;
use Modules\Management\ProductManagement\Attribute\Database\Models\Model as Attribute;
use Modules\Management\ProductManagement\Product\Database\Models\Model as Product;
use Modules\Management\ProductManagement\ProductCategory\Database\Models\Model as Category;
use Tests\TenancyTestCase;

/** The "Download & backup" menu: pictures by kind, lists for Excel, demo products, clear cache. */
class BackupTest extends TenancyTestCase
{
    private function shop(string $slug): array
    {
        $shop = $this->makeTenant($slug);
        $this->makeOwner($shop);

        return [$shop, $this->loginToken($shop)];
    }

    private function zip($response): array
    {
        $file = $response->assertOk()->baseResponse->getFile()->getPathname();
        $zip  = new \ZipArchive();
        $zip->open($file);
        $all = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $all[$zip->getNameIndex($i)] = $zip->getFromIndex($i);
        }
        $zip->close();
        @unlink($file);

        return $all;
    }

    public function test_pictures_come_by_kind(): void
    {
        [$a, $token] = $this->shop('bk-a');
        $dir = TenantData::uploadDir($a->id);
        foreach (['product/p.jpg', 'CMSManagement/HeroSection/h.jpg', 'CMSManagement/Testimonial/t.jpg', 'settings/logo.png'] as $name) {
            File::ensureDirectoryExists(dirname("$dir/$name"));
            file_put_contents("$dir/$name", $name);
        }
        // a picture that came with the shop, and two paths that must not get out
        $shared = 'uploads/bk-shared-test';
        File::ensureDirectoryExists(public_path($shared));
        file_put_contents(public_path("$shared/s.jpg"), 'shared');
        File::ensureDirectoryExists(TenantData::uploadDir(999999) . '/product');
        file_put_contents(TenantData::uploadDir(999999) . '/product/theirs.jpg', 'theirs');
        tenancy()->runAs($a, fn () => Product::create(['name' => 'P', 'regular_price' => 10, 'status' => 'active', 'image' => ["$shared/s.jpg", 'uploads/tenants/999999/product/theirs.jpg', 'uploads/bk-shared-test/../tenants/999999/product/theirs.jpg']]));

        try {
            $get = fn (string $path) => $this->freshAuth()->withToken($token)->get($this->shopUrl($a, 'api/v1/saas/' . $path));
            $this->assertEqualsCanonicalizing(['product/p.jpg', 'bk-shared-test/s.jpg'], array_keys($this->zip($get('export/pictures/products'))));
            $this->assertSame(['CMSManagement/HeroSection/h.jpg'], array_keys($this->zip($get('export/pictures/banners'))));
            $this->assertEqualsCanonicalizing(['CMSManagement/Testimonial/t.jpg', 'settings/logo.png'], array_keys($this->zip($get('export/pictures/other'))));
            $this->assertCount(5, $this->zip($get('export/pictures')));
            $get('export/pictures/blog')->assertNotFound();
            $get('export/pictures/nonsense')->assertNotFound();

            $rows = collect($get('backup')->assertOk()->json('data.pictures'))->pluck('count', 'key');
            $this->assertSame([5, 2, 1, 2, 0], [$rows['all'], $rows['products'], $rows['banners'], $rows['other'], $rows['blog']]);
        } finally {
            File::deleteDirectory($dir);
            File::deleteDirectory(public_path($shared));
            File::deleteDirectory(TenantData::uploadDir(999999));
        }
    }

    public function test_lists_hold_this_shop_only_and_no_formula(): void
    {
        [$a, $token] = $this->shop('bk-b');
        [$b] = $this->shop('bk-c');
        tenancy()->runAs($a, function () {
            Product::create(['name' => 'বোরকা', 'regular_price' => 10, 'status' => 'active']);
            Order::create(['customer_name' => '=cmd|calc', 'customer_phone' => '01700000000', 'delivery_address' => 'Dhaka', 'subtotal' => 10, 'shipping_charge' => 0, 'total_amount' => 10]);
        });
        tenancy()->runAs($b, fn () => Product::create(['name' => 'Not mine', 'regular_price' => 10, 'status' => 'active']));

        $get   = fn (string $path) => $this->freshAuth()->withToken($token)->get($this->shopUrl($a, 'api/v1/saas/' . $path));
        $files = $this->zip($get('export/lists'));
        $this->assertCount(6, $files);
        $this->assertStringContainsString('বোরকা', $files['products.csv']);
        $this->assertStringNotContainsString('Not mine', implode('', $files));
        $this->assertStringContainsString("'=cmd|calc", $files['orders.csv']);

        $this->assertNull($get('backup')->json('data.last_backup_at'));
        $get('export')->assertOk();
        $this->assertNotNull($get('backup')->json('data.last_backup_at'));
    }

    public function test_demo_products_are_made_and_only_they_are_removed(): void
    {
        [$a, $token] = $this->shop('bk-d');
        [$b, $other] = $this->shop('bk-e');
        [$mine, $ticked, $cat] = tenancy()->runAs($a, function () {
            foreach (['Size' => ['50', '52', '54', '56'], 'Color' => ['Black', 'Red', 'Blue']] as $name => $values) {
                $attribute = Attribute::create(['name' => $name, 'status' => 'active']);
                foreach ($values as $value) {
                    Option::create(['attribute_id' => $attribute->id, 'option_value' => $value, 'status' => 'active']);
                }
            }

            return [Product::create(['name' => 'Mine', 'regular_price' => 10, 'status' => 'active']), Product::create(['name' => 'Ticked', 'sku' => 'T1', 'is_demo' => 1, 'regular_price' => 10, 'status' => 'active']), Category::create(['category_name' => 'Cat', 'status' => 'active'])];
        });
        $theirCat = tenancy()->runAs($b, fn () => Category::create(['category_name' => 'Theirs', 'status' => 'active']));
        $post = fn ($shop, $token, string $path, array $body = []) => $this->freshAuth()->withToken($token)->postJson($this->shopUrl($shop, 'api/v1/saas/' . $path), $body);

        $post($a, $token, 'demo-products', ['count' => 5, 'kind' => 'mixed', 'category_id' => $theirCat->id])->assertStatus(422);
        $post($a, $token, 'demo-products', ['count' => 500, 'kind' => 'mixed'])->assertStatus(422);
        $post($a, $token, 'demo-products', ['count' => 20, 'kind' => 'mixed', 'category_id' => $cat->id])->assertCreated()->assertJsonPath('data.made', 20);
        $post($b, $other, 'demo-products', ['count' => 5, 'kind' => 'home'])->assertCreated();

        $sold = tenancy()->runAs($a, function () {
            $this->assertSame(20, DemoProducts::query()->count());
            $this->assertSame(20, DemoProducts::query()->distinct()->count('name'));
            $shirt = DemoProducts::query()->with('variants')->where('has_variant', 1)->first();
            $this->assertCount(6, $shirt->variants);          // three sizes, two colours
            $this->assertSame((int) $shirt->quantity, (int) $shirt->variants->sum('quantity'));
            foreach (DemoProducts::query()->get() as $product) {
                $this->assertFileExists(public_path($product->images()[0]));
                $this->assertSame((int) $product->quantity, (int) DB::table('stock_movements')->where('product_id', $product->id)->sum('change'));
            }
            $order = Order::create(['customer_name' => 'K', 'customer_phone' => '01700000000', 'delivery_address' => 'Dhaka', 'subtotal' => 10, 'shipping_charge' => 0, 'total_amount' => 10]);
            Item::create(['order_id' => $order->id, 'product_id' => $shirt->id, 'product_name' => $shirt->name, 'quantity' => 1, 'unit_price' => 10, 'total_price' => 10]);

            return $shirt->id;
        });

        $post($a, $token, 'demo-products/remove')->assertOk()->assertJsonPath('data.removed', 20);
        tenancy()->runAs($a, function () use ($mine, $ticked, $sold) {
            $this->assertEqualsCanonicalizing([$mine->id, $ticked->id], Product::pluck('id')->all());
            $this->assertEqualsCanonicalizing([$mine->id, $ticked->id, $sold], Product::withTrashed()->pluck('id')->all());
            $this->assertSame([$sold], DB::table('stock_movements')->where('tenant_id', tenancy()->id())->distinct()->pluck('product_id')->all());
        });
        $this->assertSame(5, tenancy()->runAs($b, fn () => DemoProducts::query()->count()));
        // they have no category, and the shop page still counts them
        $this->withoutVite();
        $this->assertSame(5, $this->get($this->shopUrl($b, 'shop'))->assertOk()->viewData('page')['props']['all']);
    }

    public function test_clear_cache_drops_the_cache_of_this_shop_only(): void
    {
        config(['cache.shop_enabled' => true]);
        [$a, $token] = $this->shop('bk-f');
        [$b] = $this->shop('bk-g');
        $read = fn ($shop, $value) => tenancy()->runAs($shop, function () use ($value) {
            app()->forgetInstance('shop-cache.memo');

            return ShopCache::remember('bk-test', 60, fn () => $value);
        });
        $read($a, 'old');
        $read($b, 'old');
        $this->postJson($this->shopUrl($a, 'api/v1/saas/clear-cache'))->assertUnauthorized();
        $this->assertSame('old', $read($a, 'new'));
        $this->freshAuth()->withToken($token)->postJson($this->shopUrl($a, 'api/v1/saas/clear-cache'))->assertOk();
        $this->assertSame('new', $read($a, 'new'));
        $this->assertSame('old', $read($b, 'new'));
    }
}
