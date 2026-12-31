<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Management\InventoryManagement\Stock\Database\Models\MovementModel as Movement;
use Modules\Management\OrderManagement\Order\Database\Models\Model as Order;
use Modules\Management\OrderManagement\Order\Database\Models\OrderItemModel as Item;
use Modules\Management\ProductManagement\Product\Database\Models\Model as Product;
use Modules\Management\ProductManagement\Product\Database\Models\VariantModel as Variant;

/**
 * The one way a stock number changes (Professional): sales, purchases, returns and corrections all come through move(),
 * so the history is complete. A product with variants has the sum of them as its own number, which every list reads.
 */
final class Stock
{
    public const REASONS = ['opening', 'purchase', 'sale', 'pos', 'cancel', 'return', 'count', 'damage', 'lost', 'found'];
    /** The ones a person may choose */
    public const BY_HAND = ['count', 'damage', 'lost', 'found'];
    private const GONE = ['cancelled', 'returned'];

    public static function on(): bool
    {
        return CurrentPackage::key() === 'pro';
    }

    /** @return int|null what is left, or null for a product whose stock is not counted */
    public static function move(int $productId, ?int $variantId, int $change, string $reason, array $more = [], bool $strict = false): ?int
    {
        return DB::transaction(function () use ($productId, $variantId, $change, $reason, $more, $strict) {
            $product = Product::withTrashed()->whereKey($productId)->lockForUpdate()->first();
            $row     = $variantId ? Variant::withTrashed()->where('product_id', $productId)->whereKey($variantId)->lockForUpdate()->first() : $product;
            // sold before the product got variants: nobody knows which one it was
            if (!$product || !$row || $row->quantity === null || (!$variantId && $product->has_variant)) {
                return null;
            }
            $left = (int) $row->quantity + $change;
            if ($strict && $left < 0) {
                $name = $product->name . ($variantId ? ' (' . $row->label() . ')' : '');
                throw new StockShort(__(':name: স্টকে আছে :left টি।', ['name' => $name, 'left' => max(0, (int) $row->quantity)]));
            }
            if ($change !== 0) {
                $row->newQueryWithoutScopes()->whereKey($row->getKey())->update(['quantity' => $left]);
                Movement::create($more + ['product_id' => $productId, 'variant_id' => $variantId, 'change' => $change, 'balance' => $left, 'reason' => $reason, 'user_id' => auth('api')->id()]);
                $variantId ? self::refresh($product) : ShopCache::bump();
            }

            return $left;
        });
    }

    /** Sets a counted number; an empty one stops the counting */
    public static function set(int $productId, ?int $variantId, ?int $quantity, string $reason, array $more = []): void
    {
        DB::transaction(function () use ($productId, $variantId, $quantity, $reason, $more) {
            $row = ($variantId ? Variant::where('product_id', $productId)->whereKey($variantId) : Product::whereKey($productId))->lockForUpdate()->firstOrFail();
            if ($quantity === null || $row->quantity === null) {
                $row->newQueryWithoutScopes()->whereKey($row->getKey())->update(['quantity' => $quantity === null ? null : 0]);
            }
            if ($quantity !== null) {
                self::move($productId, $variantId, $quantity - (int) $row->quantity, $reason, $more);
            }
            self::refresh($productId);
        });
    }

    /** Number and price range of a product from its variants */
    public static function refresh(Product|int $product): void
    {
        $product  = $product instanceof Product ? $product : Product::withTrashed()->findOrFail($product);
        $variants = $product->has_variant ? Variant::active()->where('product_id', $product->id)->get() : collect();
        $prices   = $variants->map(fn ($v) => $v->finalPrice($product));
        $data     = ['price_from' => $prices->min(), 'price_to' => $prices->max()];
        if ($product->has_variant) {
            $data['quantity'] = $variants->contains(fn ($v) => $v->quantity === null) ? null : $variants->sum(fn ($v) => max(0, $v->quantity));
        }
        Product::withTrashed()->whereKey($product->id)->toBase()->update($data);
        ShopCache::bump();
    }

    /* ───────────── selling ───────────── */

    /** The variant a buyer chose, or null when the choice is not complete */
    public static function variant(Product $product, ?array $options): ?Variant
    {
        $options = array_map('strval', array_filter($options ?? [], 'is_scalar'));

        return $product->variants->first(fn (Variant $v) => $v->status === 'active' && $v->options && !array_diff_assoc(array_map('strval', $v->options), $options));
    }

    /** Price and variant of one line of an order. @throws StockShort when the size or colour is missing */
    public static function line(Product $product, ?array $options): array
    {
        if (!self::on() || !$product->has_variant) {
            return ['variant_id' => null, 'unit_price' => $product->finalPrice(), 'unit_cost' => self::cost($product)];
        }
        $variant = self::variant($product, $options) ?? throw new StockShort(__(':name: আগে সাইজ বা রং বেছে নিন।', ['name' => $product->name]));

        return ['variant_id' => $variant->id, 'unit_price' => $variant->finalPrice($product), 'unit_cost' => self::cost($product, $variant)];
    }

    public static function cost(Product $product, ?Variant $variant = null): ?float
    {
        $cost = $variant?->cost ?? $product->avg_cost_price ?? $product->last_purchase_price;

        return $cost === null ? null : (float) $cost;
    }

    /** Takes the goods of an order out of the stock. @throws StockShort */
    public static function take(Order $order, bool $strict = true): void
    {
        if (!self::on() || $order->stock_state === 'taken') {
            return;
        }
        DB::transaction(function () use ($order, $strict) {
            // always in the same order, so two sales never wait for each other
            foreach (self::goods($order) as [$product, $variant, $quantity]) {
                self::move($product, $variant, -$quantity, $order->source === 'pos' ? 'pos' : 'sale', ['order_id' => $order->id], $strict);
            }
            self::mark($order, 'taken');
        });
    }

    public static function giveBack(Order $order, string $reason): void
    {
        if ($order->stock_state !== 'taken') {
            return;
        }
        DB::transaction(function () use ($order, $reason) {
            foreach (self::goods($order) as [$product, $variant, $quantity]) {
                self::move($product, $variant, $quantity, $reason, ['order_id' => $order->id]);
            }
            self::mark($order, 'back');
        });
    }

    /** The order got another status: cancelled and returned goods come back, a revived order takes them again */
    public static function follow(Order $order): void
    {
        $gone = in_array($order->order_status, self::GONE, true);
        if ($gone) {
            self::giveBack($order, $order->order_status === 'returned' ? 'return' : 'cancel');
        } elseif ($order->stock_state === 'back') {
            self::take($order, false);
        }
    }

    private static function goods(Order $order): Collection
    {
        return Item::where('order_id', $order->id)->whereNotNull('product_id')->get()->groupBy(fn ($i) => $i->product_id . '-' . $i->variant_id)
            ->map(fn ($rows) => [(int) $rows[0]->product_id, $rows[0]->variant_id ? (int) $rows[0]->variant_id : null, (int) $rows->sum('quantity')])
            ->sortBy(fn ($g) => sprintf('%012d-%012d', $g[0], $g[1] ?? 0))->values();
    }

    private static function mark(Order $order, string $state): void
    {
        Order::withTrashed()->whereKey($order->id)->toBase()->update(['stock_state' => $state]);
        $order->stock_state = $state;
        $order->syncOriginalAttribute('stock_state');
    }

    /* ───────────── buying ───────────── */

    /** Goods arrive: the number goes up and the average cost follows */
    public static function receive(int $productId, ?int $variantId, int $quantity, float $cost, array $more = []): void
    {
        DB::transaction(function () use ($productId, $variantId, $quantity, $cost, $more) {
            $product = Product::whereKey($productId)->lockForUpdate()->firstOrFail();
            $row     = $variantId ? Variant::where('product_id', $productId)->whereKey($variantId)->lockForUpdate()->firstOrFail() : $product;
            $old     = $variantId ? $row->cost : $product->avg_cost_price;
            $had     = max(0, (int) $row->quantity);
            $average = $old === null ? $cost : round(($had * $old + $quantity * $cost) / ($had + $quantity), 2);

            $row->newQueryWithoutScopes()->whereKey($row->getKey())->update(($variantId ? ['cost' => $average] : ['avg_cost_price' => $average]) + ($row->quantity === null ? ['quantity' => 0] : []));
            Product::whereKey($productId)->toBase()->update(['last_purchase_price' => $cost]);
            // goods that lay here without a buying price get one now
            $old === null && $had > 0 && !$product->is_demo && Accounts\Books::later(fn () => Accounts\Posting::newCost($product->name, $had, null, $cost));
            self::move($productId, $variantId, $quantity, 'purchase', $more + ['unit_cost' => $cost]);
        });
    }
}
