<?php

namespace Modules\Management\PromoCodeManagement\PromoCode\Services;

use App\Support\Crm;
use Illuminate\Database\Eloquent\Builder;
use Modules\Management\OrderManagement\Order\Database\Models\Model as Order;
use Modules\Management\ProductManagement\Product\Database\Models\Model as Product;
use Modules\Management\ProductManagement\ProductCategory\Database\Models\Model as Category;
use Modules\Management\PromoCodeManagement\PromoCode\Database\Models\Model as PromoCode;

/**
 * Single source of truth for promo-code validation and discount maths.
 * Used by the public "apply promo" endpoint (preview) and by place-order
 * (authoritative, server-side) so the two can never disagree.
 */
class PromoService
{
    /**
     * Validate a promo code against a subtotal.
     *
     * @param  array{lines?: array<int, array{product_id: int, total_price: float}>, phone?: ?string, account?: ?int}  $buyer  what is bought and by whom, as far as it is known
     * @return array{ok: bool, discount: float, code: ?string, message: string, status: int, used_up?: bool}
     */
    public static function evaluate(?string $rawCode, float $subtotal, array $buyer = []): array
    {
        $code = strtoupper(trim((string) $rawCode));

        if ($code === '') {
            return self::fail(__('প্রোমো কোড লিখুন।'), 422);
        }

        // Basic and Medium have no promo codes: one left from before gives nothing either
        if (!\App\Support\CurrentPackage::allows('promo-code-view')) {
            return self::fail(__('অবৈধ প্রোমো কোড।'), 404);
        }

        $promo = PromoCode::where('code', $code)
            ->where('status', 'active')
            ->where('is_active', 'yes')
            ->first();

        if (!$promo) {
            return self::fail(__('অবৈধ প্রোমো কোড।'), 404);
        }

        if ($promo->valid_from && now()->lt($promo->valid_from)) {
            return self::fail(__('এই প্রোমো কোড এখনো চালু হয়নি।'), 422);
        }

        if ($promo->valid_until && now()->gt($promo->valid_until)) {
            return self::fail(__('প্রোমো কোডের মেয়াদ শেষ হয়ে গেছে।'), 422);
        }

        if ($promo->minimum_order_amount && $subtotal < (float) $promo->minimum_order_amount) {
            return self::fail(__('ন্যূনতম অর্ডার ৳:amount হতে হবে।', ['amount' => $promo->minimum_order_amount]), 422);
        }

        // counted from the orders themselves, so a cancelled order gives its use back
        if ($promo->max_usage && self::uses($promo)->count() >= $promo->max_usage) {
            return ['used_up' => true] + self::fail(__('এই প্রোমো কোডের ব্যবহার সীমা শেষ।'), 422);
        }

        if ($promo->max_usage_per_customer && self::usesOf($promo, $buyer) >= $promo->max_usage_per_customer) {
            return ['used_up' => true] + self::fail(__('আপনি এই প্রোমো কোড আগেই ব্যবহার করেছেন।'), 422);
        }

        // a code for some categories gives its discount on the products of those only
        $only = self::categories($promo);
        if ($only && isset($buyer['lines'])) {
            $subtotal = self::subtotalIn($only, $buyer['lines']);
            if ($subtotal <= 0) {
                return self::fail(__('কার্টের পণ্যে এই প্রোমো কোড চলে না।'), 422);
            }
        }

        if ($promo->discount_type === 'percentage') {
            $discount = ($subtotal * (float) $promo->discount_value) / 100;
            if ($promo->maximum_discount_amount && $discount > (float) $promo->maximum_discount_amount) {
                $discount = (float) $promo->maximum_discount_amount;
            }
        } else {
            $discount = (float) $promo->discount_value;
        }

        $discount = round(min(max($discount, 0), $subtotal));

        return [
            'ok'       => true,
            'discount' => $discount,
            'code'     => $code,
            'message'  => __('ছাড় প্রযোজ্য হয়েছে — ৳:amount', ['amount' => $discount]),
            'status'   => 200,
        ];
    }

    /** Two buyers at the same moment cannot both take the last use. Call it first inside the transaction of the order. */
    public static function lock(string $rawCode): void
    {
        PromoCode::where('code', strtoupper(trim($rawCode)))->lockForUpdate()->first();
    }

    /** Orders that used the code (cancelled ones do not count) */
    public static function uses(PromoCode $promo): Builder
    {
        return Order::where('promo_code_used', $promo->code)->where('order_status', '!=', 'cancelled')->where('created_at', '>=', $promo->created_at);
    }

    /** Categories the code is for, by id; none means every product */
    public static function categories(PromoCode $promo): array
    {
        $ids = json_decode((string) $promo->applicable_categories, true);

        return is_array($ids) ? array_values(array_filter(array_map('intval', $ids))) : [];
    }

    private static function usesOf(PromoCode $promo, array $buyer): int
    {
        $phone   = Crm::phoneKey($buyer['phone'] ?? null);
        $account = $buyer['account'] ?? null;
        if (!$phone && !$account) {
            return 0;                                    // not known yet; asked again when the order is placed
        }

        return self::uses($promo)->toBase()->get(['customer_phone', 'customer_account_id'])
            ->filter(fn ($o) => ($account && (int) $o->customer_account_id === (int) $account) || ($phone && Crm::phoneKey($o->customer_phone) === $phone))->count();
    }

    /** A sub-category belongs to its parent: a code for the parent works there too */
    private static function subtotalIn(array $only, array $lines): float
    {
        $parents  = Category::pluck('parent_category_id', 'id');
        $category = Product::whereIn('id', array_column($lines, 'product_id'))->pluck('category_id', 'id');
        $sum      = 0.0;
        foreach ($lines as $line) {
            $id = $category[$line['product_id']] ?? null;
            for ($step = 0; $id && $step < 10; $step++, $id = $parents[$id] ?? null) {
                if (in_array((int) $id, $only, true)) {
                    $sum += (float) $line['total_price'];
                    break;
                }
            }
        }

        return $sum;
    }

    private static function fail(string $message, int $status): array
    {
        return ['ok' => false, 'discount' => 0, 'code' => null, 'message' => $message, 'status' => $status];
    }
}
