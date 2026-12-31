<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Modules\Management\InventoryManagement\Stock\Database\Models\MovementModel as Movement;
use Modules\Management\ProductManagement\Attribute\Database\Models\Model as Attribute;
use Modules\Management\ProductManagement\Product\Database\Models\Model as Product;

/** Made-up products to try the shop with, and their removal. Only what make() made is ever removed. */
final class DemoProducts
{
    public const LIMIT = 100;
    private const CODE = 'DEMO-';

    /** [name, picture, price, does it have sizes] */
    private const GOODS = [
        'clothes' => [['Cotton T-shirt', 't-shirt', 450, true], ['Panjabi', 'panjabi', 1450, true], ['Leather shoes', 'shoes', 2200, true], ['Hand bag', 'bag', 1250, false]],
        'gadgets' => [['Headphones', 'headphones', 1800, false], ['Smart watch', 'watch', 2950, false], ['Power bank', 'power-bank', 1350, false], ['Table lamp', 'lamp', 950, false]],
        'home'    => [['Pure honey 500g', 'honey', 550, false], ['Coffee mug', 'mug', 320, false], ['Mustard oil 1L', 'oil', 290, false], ['Notebook', 'notebook', 120, false]],
    ];

    public static function kinds(): array
    {
        return array_keys(self::GOODS);
    }

    /** A product somebody merely ticked "Demo product" on has another code, and stays. */
    public static function query(): Builder
    {
        return Product::where('is_demo', 1)->where('sku', 'like', self::CODE . '%');
    }

    public static function make(int $count, string $kind, ?int $categoryId): int
    {
        return DB::transaction(function () use ($count, $kind, $categoryId) {
            $goods   = $kind === 'mixed' ? array_merge(...array_map(null, ...array_values(self::GOODS))) : self::GOODS[$kind];
            $have    = self::query()->count();
            $count   = max(0, min($count, self::LIMIT - $have));
            $options = Stock::on() ? self::options() : [];
            for ($i = 0; $i < $count; $i++) {
                [$name, $picture, $price, $sized] = $goods[($have + $i) % count($goods)];
                $round   = intdiv($have + $i, count($goods));
                $sells   = $price + 50 * ($round % 5);
                $cost    = (float) round($sells * 0.65);
                $pieces  = 6 + 7 * $i % 30;
                $product = Product::create([
                    'name' => $name . ($round ? ' ' . ($round + 1) : '') . ' (demo)', 'image' => ["saas/demo-products/$picture.svg"],
                    'short_description' => 'A demo product, only to see how the shop looks.', 'description' => '<p>A demo product, only to see how the shop looks.</p>',
                    'regular_price' => $sells, 'sales_price' => $i % 3 === 0 ? round($sells * 0.9) : null, 'category_id' => $categoryId, 'quantity' => $pieces,
                    'avg_cost_price' => $cost, 'last_purchase_price' => $cost, 'is_demo' => 1, 'has_variant' => 0, 'status' => 'active',
                ]);
                Product::whereKey($product->id)->update(['sku' => self::CODE . $product->id]);
                $product->refresh();

                if ($sized && $options) {
                    $product->attributeOptions()->sync(array_merge(...array_column($options, 'ids')));
                    $rows = [[]];
                    foreach ($options as $option) {
                        $rows = array_merge(...array_map(fn ($row) => array_map(fn ($value) => $row + [$option['name'] => $value], $option['values']), $rows));
                    }
                    Variants::save($product, array_map(fn ($row, $at) => ['options' => $row, 'quantity' => 3 + $at * 2, 'cost' => $cost], $rows, array_keys($rows)));
                } elseif (Stock::on()) {
                    Movement::create(['product_id' => $product->id, 'change' => $pieces, 'balance' => $pieces, 'reason' => 'opening', 'user_id' => auth('api')->id()]);
                }
            }
            ShopCache::bump();

            return $count;
        });
    }

    /** The shop's own sizes (three) and colours (two), when it has them */
    private static function options(): array
    {
        $all = Attribute::active()->with('options')->get();

        return collect([['/size|সাইজ/iu', 3], ['/colou?r|রং|রঙ/iu', 2]])->map(function ($want) use ($all) {
            $attribute = $all->first(fn ($a) => preg_match($want[0], $a->name) && $a->options->isNotEmpty());
            $picked    = $attribute?->options->take($want[1]);

            return $attribute ? ['name' => $attribute->name, 'ids' => $picked->pluck('id')->all(), 'values' => $picked->pluck('option_value')->map(fn ($v) => (string) $v)->all()] : null;
        })->filter()->values()->all();
    }

    /** One that was sold or bought goes to the trash, so old orders and reports keep it; the others are gone with all that hangs on them. */
    public static function remove(): int
    {
        return DB::transaction(function () {
            $ids    = self::query()->pluck('id');
            $traded = collect(['order_items', 'product_purchase_order_products'])->flatMap(fn ($table) => DB::table($table)->whereIn('product_id', $ids)->pluck('product_id'))->unique();
            $unused = $ids->diff($traded)->values();

            foreach (['carts', 'wish_lists', 'wishlists'] as $table) {
                DB::table($table)->whereIn('product_id', $ids)->delete();
            }
            foreach (['product_attribute_options', 'product_combinations', 'stock_movements', 'reviews', 'product_question_answers', 'package_product_items', 'product_images', 'product_stocks'] as $table) {
                DB::table($table)->whereIn('product_id', $unused)->delete();
            }
            Product::whereIn('id', $unused)->forceDelete();
            Product::whereIn('id', $traded)->delete();
            ShopCache::bump();

            return $ids->count();
        });
    }
}
