<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\DB;
use Modules\Management\ProductManagement\Product\Database\Models\Model as Product;
use Modules\Management\ProductManagement\Product\Database\Models\VariantModel as Variant;

/** The table of sizes and colours in the product form */
final class Variants
{
    public const LIMIT = 300;
    private const MONEY = ['regular_price' => 'Price', 'sales_price' => 'Discount price', 'cost' => 'Buying price'];

    /** Validation of the posted JSON; $slug is the product being edited */
    public static function rule(?string $slug): Closure
    {
        return function (string $field, mixed $value, Closure $fail) use ($slug) {
            $rows = json_decode((string) $value, true);
            if (!is_array($rows) || count($rows) > self::LIMIT) {
                return $fail('A product can have at most ' . self::LIMIT . ' combinations.');
            }
            $own   = $slug ? Product::where('slug', $slug)->value('id') : null;
            $codes = [];
            foreach ($rows as $row) {
                if (!is_array($row) || !is_array($row['options'] ?? null) || !$row['options'] || count($row['options']) > 10) {
                    return $fail('One of the combinations is not complete.');
                }
                $name = implode(' / ', array_filter($row['options'], 'is_scalar'));
                foreach (self::MONEY as $key => $label) {
                    if (($v = $row[$key] ?? null) !== null && $v !== '' && (!is_numeric($v) || $v < 0 || $v > 9999999999)) {
                        return $fail("$name: $label must be a number.");
                    }
                }
                if (($v = $row['quantity'] ?? null) !== null && $v !== '' && (filter_var($v, FILTER_VALIDATE_INT) === false || abs((int) $v) > 999999999)) {
                    return $fail("$name: Stock must be a whole number.");
                }
                foreach (array_unique(array_filter([trim((string) ($row['sku'] ?? '')), trim((string) ($row['code'] ?? ''))])) as $code) {
                    if (mb_strlen($code) > 100 || isset($codes[mb_strtolower($code)])) {
                        return $fail("$name: the SKU or barcode \"$code\" is used twice.");
                    }
                    $codes[mb_strtolower($code)] = $code;
                }
            }
            $taken = $codes ? Variant::when($own, fn ($q) => $q->where('product_id', '!=', $own))->where(fn ($q) => $q->whereIn('sku', array_values($codes))->orWhereIn('code', array_values($codes)))->first() : null;
            if ($taken) {
                $fail('Another product already uses the SKU or barcode "' . (isset($codes[mb_strtolower((string) $taken->sku)]) ? $taken->sku : $taken->code) . '".');
            }
        };
    }

    /** Saves the table as posted: rows that are gone are put away, stock differences go into the history */
    public static function save(Product $product, array $rows): void
    {
        DB::transaction(function () use ($product, $rows) {
            $allowed = $product->attributeOptions()->with('attribute')->get()->filter(fn ($o) => $o->attribute)->groupBy(fn ($o) => $o->attribute->name)->map(fn ($list) => $list->pluck('option_value')->map(fn ($v) => (string) $v)->all());
            $rows    = array_values(array_filter($rows, fn ($row) => collect($row['options'])->every(fn ($value, $name) => in_array((string) $value, $allowed[$name] ?? [], true))));
            $known   = Variant::withTrashed()->where('product_id', $product->id)->get()->keyBy('combination');
            $keep    = [];
            Product::whereKey($product->id)->toBase()->update(['has_variant' => $rows ? 1 : 0]);
            $product->has_variant = $rows ? 1 : 0;
            $product->syncOriginalAttribute('has_variant');

            foreach ($rows as $i => $row) {
                $options = array_map('strval', $row['options']);
                $key     = Variant::combination($options);
                $variant = $known[$key] ?? new Variant(['product_id' => $product->id, 'combination' => $key, 'quantity' => 0]);
                $new     = !$variant->exists || $variant->trashed();
                $number  = fn (string $name) => ($row[$name] ?? '') === '' ? null : (float) $row[$name];
                $sku     = trim((string) ($row['sku'] ?? ''));

                $variant->fill([
                    'options' => $options, 'regular_price' => $number('regular_price'), 'sales_price' => $number('sales_price'), 'cost' => $number('cost'),
                    'sku' => $sku ?: ($product->sku ? $product->sku . '-' . ($i + 1) : null), 'code' => trim((string) ($row['code'] ?? '')) ?: null,
                    'image' => in_array($row['image'] ?? null, $product->images(), true) ? $row['image'] : null,
                    'position' => $i, 'status' => ($row['on'] ?? true) ? 'active' : 'inactive',
                ]);
                $variant->deleted_at = null;
                $variant->save();
                $keep[] = $variant->id;

                $asked = ($row['quantity'] ?? '') === '' ? null : (int) $row['quantity'];
                $was   = ($row['quantity_was'] ?? '') === '' ? null : (int) $row['quantity_was'];
                if ($new) {
                    Stock::set($product->id, $variant->id, $asked, 'opening');
                } elseif ($asked === null || $variant->quantity === null || $was === null) {
                    $asked === $variant->quantity || Stock::set($product->id, $variant->id, $asked, 'count');
                } elseif ($asked !== $was) {
                    // only what was changed here: sales made while the form was open stay counted
                    Stock::move($product->id, $variant->id, $asked - $was, 'count');
                }
            }

            foreach ($known->whereNotIn('id', $keep) as $old) {
                if (!$old->trashed()) {
                    $old->quantity && Stock::move($product->id, $old->id, -$old->quantity, 'count', ['note' => 'Combination removed']);
                    $old->delete();
                }
            }
            Stock::refresh($product);
        });
    }
}
