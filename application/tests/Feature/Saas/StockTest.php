<?php

namespace Tests\Feature\Saas;

use Illuminate\Support\Str;
use Modules\Management\InventoryManagement\Stock\Database\Models\MovementModel as Movement;
use Modules\Management\OrderManagement\Order\Database\Models\Model as Order;
use Modules\Management\ProductManagement\Attribute\Database\Models\AttributeOptionModel as Option;
use Modules\Management\ProductManagement\Attribute\Database\Models\Model as Attribute;
use Modules\Management\ProductManagement\Product\Database\Models\Model as Product;
use Tests\TenancyTestCase;

/** One stock for the website, the counter and purchases, per size and colour */
class StockTest extends TenancyTestCase
{
    private $shop;
    private string $token;
    private array $options;

    private function open(string $slug): void
    {
        $this->shop = $this->makeTenant($slug, 'active', 'pro');
        $this->makeOwner($this->shop);
        $this->token   = $this->loginToken($this->shop);
        $this->options = tenancy()->runAs($this->shop, function () {
            $ids = [];
            foreach (['Color' => ['Black', 'Red'], 'Size' => ['52', '54']] as $name => $values) {
                $attribute = Attribute::create(['name' => $name, 'is_active' => 'yes']);
                foreach ($values as $value) {
                    $ids[] = Option::create(['attribute_id' => $attribute->id, 'option_value' => $value, 'is_active' => 'yes'])->id;
                }
            }

            return $ids;
        });
    }

    private function api(string $method, string $path, array $data = [])
    {
        return $this->freshAuth()->withToken($this->token)->json($method, $this->shopUrl($this->shop, "api/v1/$path"), $data);
    }

    private function row(string $color, string $size, array $more = []): array
    {
        return $more + ['options' => ['Color' => $color, 'Size' => $size], 'quantity' => 5, 'on' => true];
    }

    private function product(array $rows, array $more = []): Product
    {
        $slug = $this->api('POST', 'products/store', $more + ['name' => 'Borka ' . Str::random(4), 'sku' => 'BK', 'regular_price' => 1000, 'attribute_option_ids' => $this->options, 'variants' => json_encode($rows)])->assertCreated()->json('data.slug');

        return tenancy()->runAs($this->shop, fn () => Product::with('variants')->where('slug', $slug)->first());
    }

    private function left(int $variant): int
    {
        return tenancy()->runAs($this->shop, fn () => (int) \Modules\Management\ProductManagement\Product\Database\Models\VariantModel::withTrashed()->find($variant)->quantity);
    }

    private function order(array $items)
    {
        return $this->postJson($this->shopUrl($this->shop, 'api/v1/public/place-order'), ['customer_name' => 'Rina', 'customer_phone' => '01712345678', 'delivery_address' => 'Dhaka', 'shipping_charge' => 60, 'items' => $items]);
    }

    public function test_sizes_have_their_own_stock_and_price(): void
    {
        $this->open('stock-a');
        $product = $this->product([$this->row('Black', '52'), $this->row('Black', '54', ['quantity' => 2]), $this->row('Red', '52', ['regular_price' => 1200]), $this->row('Red', '54', ['on' => false])], ['sales_price' => 900]);
        [$b52, $b54, $r52] = $product->variants->pluck('id')->all();

        $this->assertSame([12, 900.0, 1200.0], [(int) $product->quantity, (float) $product->price_from, (float) $product->price_to]);
        $this->withoutVite()->get($this->shopUrl($this->shop, "product/$product->slug"))->assertInertia(fn ($p) => $p->has('product.variants', 3)
            ->where('product.variants.0.price', 900)->where('product.variants.0.old', 1000)->where('product.variants.2.price', 1200)->where('product.variants.2.old', null));

        // the price comes from the chosen one, and it must be a real one
        $item = fn (string $color, string $size, int $n = 1) => ['product_id' => $product->id, 'quantity' => $n, 'selected_attributes' => ['Color' => $color, 'Size' => $size]];
        $this->order([['product_id' => $product->id, 'quantity' => 1]])->assertStatus(422);
        $this->order([$item('Red', '54')])->assertStatus(422);
        $this->order([$item('Black', '54', 3)])->assertStatus(422);
        $this->order([$item('Black', '54', 2), $item('Red', '52')])->assertCreated()->assertJsonPath('total_amount', 3060);
        $this->assertSame([5, 0, 4], [$this->left($b52), $this->left($b54), $this->left($r52)]);

        // cancelled: exactly those come back; a second change does nothing; revived: taken again; deleted: back
        $slug   = tenancy()->runAs($this->shop, fn () => Order::latest('id')->value('slug'));
        $status = fn (string $to) => $this->api('POST', "orders/update/$slug", ['order_status' => $to])->assertSuccessful();
        $status('cancelled');
        $status('returned');
        $this->assertSame([2, 5], [$this->left($b54), $this->left($r52)]);
        $status('confirmed');
        $this->assertSame([0, 4], [$this->left($b54), $this->left($r52)]);
        $this->api('POST', 'orders/bulk-action', ['action' => 'soft_delete', 'ids' => [tenancy()->runAs($this->shop, fn () => Order::latest('id')->value('id'))]])->assertSuccessful();
        $this->assertSame([2, 5], [$this->left($b54), $this->left($r52)]);
        $this->assertSame(12, (int) tenancy()->runAs($this->shop, fn () => Product::find($product->id)->quantity));

        // the history adds up to the number of today
        $this->assertSame(2, (int) tenancy()->runAs($this->shop, fn () => Movement::where('variant_id', $b54)->sum('change')));
    }

    public function test_the_form_changes_only_what_was_edited(): void
    {
        $this->open('stock-b');
        $product = $this->product([$this->row('Black', '52', ['code' => '890001']), $this->row('Black', '54')]);
        [$b52, $b54] = $product->variants->pluck('id')->all();
        $save = fn (array $rows) => $this->api('POST', "products/update/$product->slug", ['name' => 'B', '_has_attribute_options' => 1, 'attribute_option_ids' => $this->options, 'quantity' => 999, 'variants' => json_encode($rows)]);

        // a sale made while the form was open is not undone
        $this->order([['product_id' => $product->id, 'quantity' => 1, 'selected_attributes' => ['Color' => 'Black', 'Size' => '52']]])->assertCreated();
        $save([$this->row('Black', '52', ['quantity' => 5, 'quantity_was' => 5]), $this->row('Black', '54', ['quantity' => 8, 'quantity_was' => 5])])->assertSuccessful();
        $this->assertSame([4, 8], [$this->left($b52), $this->left($b54)]);
        // one is taken out of the table
        $save([$this->row('Black', '52', ['quantity' => 4, 'quantity_was' => 4])])->assertSuccessful();
        $this->assertSame(4, (int) tenancy()->runAs($this->shop, fn () => Product::find($product->id)->quantity));
        // a barcode belongs to one product
        $this->product([$this->row('Red', '52', ['code' => '890002'])]);
        $save([$this->row('Black', '52', ['code' => '890002'])])->assertStatus(422);
        $save([$this->row('Black', '52', ['regular_price' => 'abc'])])->assertStatus(422);
        // values that are not options of this shop are left out, and without rows it is a plain product again
        $save([$this->row('Green', '99')])->assertSuccessful();
        $this->assertFalse((bool) tenancy()->runAs($this->shop, fn () => Product::find($product->id)->has_variant));
    }

    public function test_buying_counting_and_profit(): void
    {
        $this->open('stock-c');
        $product = $this->product([$this->row('Black', '52', ['quantity' => 10, 'cost' => 500])]);
        $variant = $product->variants[0]->id;
        $plain   = tenancy()->runAs($this->shop, fn () => Product::create(['name' => 'Scarf', 'regular_price' => 300, 'quantity' => 0, 'status' => 'active']));

        $this->api('GET', 'inventory/purchases/items?q=BK-1')->assertOk()->assertJsonPath('data.0.variants.0.exact', true);
        $lines = [['product_id' => $product->id, 'variant_id' => $variant, 'quantity' => 10, 'cost' => 700], ['product_id' => $plain->id, 'quantity' => 4, 'cost' => 100]];
        $this->api('POST', 'inventory/purchases', ['date' => '2026-12-29', 'lines' => [['variant_id' => null] + $lines[0]]])->assertStatus(422);
        $id = $this->api('POST', 'inventory/purchases', ['date' => '2026-12-29', 'extra' => 50, 'lines' => $lines])->assertCreated()->assertJsonPath('data.total', 7450)->json('data.id');
        $this->assertSame(10, $this->left($variant), 'ordered goods are not in the shop yet');
        $this->api('POST', "inventory/purchases/$id/receive")->assertOk()->assertJsonPath('data.state', 'received');
        $this->api('POST', "inventory/purchases/$id/receive")->assertStatus(422);
        $this->api('POST', "inventory/purchases/$id", ['date' => '2026-12-29', 'lines' => $lines])->assertStatus(422);
        $this->assertSame(20, $this->left($variant));

        // average cost 600: two sold for 1000 each earn 800
        $this->order([['product_id' => $product->id, 'quantity' => 2, 'selected_attributes' => ['Color' => 'Black', 'Size' => '52']]])->assertCreated();
        $this->api('GET', 'inventory/report')->assertOk()->assertJsonPath('data.sales', 2000)->assertJsonPath('data.cost', 1200)->assertJsonPath('data.profit', 800)
            ->assertJsonPath('data.top.0.variant', 'Black / 52')->assertJsonPath('data.worth.pieces', 22)->assertJsonPath('data.worth.cost', 18 * 600 + 400);

        $adjust = fn (array $data) => $this->api('POST', 'inventory/adjust', $data + ['product_id' => $product->id, 'variant_id' => $variant]);
        $adjust(['reason' => 'damage', 'quantity' => 3, 'note' => 'Torn'])->assertOk()->assertJsonPath('data.stock', 15);
        $adjust(['reason' => 'lost', 'quantity' => 99])->assertStatus(422);
        $adjust(['reason' => 'count', 'quantity' => 4])->assertOk()->assertJsonPath('data.stock', 4);
        $adjust(['reason' => 'sale', 'quantity' => 1])->assertStatus(422);
        $adjust(['reason' => 'count', 'quantity' => 4, 'variant_id' => null])->assertStatus(422);
        $this->api('GET', 'inventory/stock?show=low')->assertJsonPath('data.total', 2)->assertJsonPath('data.items.0.stock', 4);
        $this->api('GET', "inventory/movements?variant_id=$variant")->assertJsonPath('data.total', 5)->assertJsonPath('data.items.0.reason', 'count')->assertJsonPath('data.items.0.balance', 4);
        // the list of the panel: rows per page, page numbers and words
        $this->api('GET', "inventory/movements?variant_id=$variant&limit=2&page=3")->assertJsonCount(1, 'data.items')->assertJsonPath('data.pages', 3)->assertJsonPath('data.list.from', 5)->assertJsonPath('data.list.to', 5)->assertJsonPath('data.list.per_page', 2)->assertJsonCount(5, 'data.list.links');
        $this->api('GET', 'inventory/movements?limit=5000')->assertJsonPath('data.list.per_page', 10);
        $this->api('GET', 'inventory/movements?q=scar')->assertJsonPath('data.total', 1)->assertJsonPath('data.items.0.product', 'Scarf');
        $this->api('GET', 'inventory/movements?q=bk-1')->assertJsonPath('data.total', 5);

        // the counter sells the same goods: by the label of one size
        $this->api('POST', 'pos/open', ['opening_cash' => 0])->assertOk();
        $this->api('GET', 'pos/products?q=bk-1')->assertJsonPath('data.items.0.scanned', $variant);
        $sale = fn (array $item) => $this->api('POST', 'pos/sales', ['token' => (string) Str::uuid(), 'items' => [$item + ['product_id' => $product->id, 'quantity' => 1]], 'payments' => [['method' => 'cash', 'amount' => 1000]]]);
        $sale([])->assertStatus(422);
        $made = $sale(['options' => ['Color' => 'Black', 'Size' => '52']])->assertCreated()->json('data.id');
        $this->assertSame(3, $this->left($variant));
        $this->api('POST', "pos/sales/$made/return", ['method' => 'cash'])->assertOk();
        $this->assertSame(4, $this->left($variant));
    }

    public function test_other_packages_and_other_shops_are_not_touched(): void
    {
        $medium  = $this->makeTenant('stock-d', 'active', 'medium');
        $product = tenancy()->runAs($medium, fn () => Product::create(['name' => 'Mug', 'regular_price' => 100, 'quantity' => 3, 'status' => 'active']));
        $this->postJson($this->shopUrl($medium, 'api/v1/public/place-order'), ['customer_name' => 'A', 'customer_phone' => '01712345678', 'delivery_address' => 'D', 'shipping_charge' => 60, 'items' => [['product_id' => $product->id, 'quantity' => 2]]])->assertCreated();
        $this->assertSame(3, (int) tenancy()->runAs($medium, fn () => Product::find($product->id)->quantity));

        $this->open('stock-e');
        $this->api('POST', 'inventory/adjust', ['product_id' => $product->id, 'reason' => 'count', 'quantity' => 0])->assertStatus(422);
    }
}
