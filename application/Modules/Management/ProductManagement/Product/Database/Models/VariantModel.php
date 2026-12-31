<?php

namespace Modules\Management\ProductManagement\Product\Database\Models;

use Illuminate\Database\Eloquent\Model as EloquentModel;
use Illuminate\Database\Eloquent\SoftDeletes;

/** One combination of a product, like black / 52. Its stock is only changed through App\Support\Stock. */
class VariantModel extends EloquentModel
{
    use \App\Tenancy\Concerns\BelongsToTenant;   // SaaS: rows belong to one shop
    use SoftDeletes;

    protected $table = 'product_combinations';
    protected $guarded = [];
    protected $casts = ['options' => 'array', 'regular_price' => 'float', 'sales_price' => 'float', 'cost' => 'float', 'quantity' => 'integer'];

    protected static function booted()
    {
        // another buying price makes the goods in the shop worth more or less
        static::updated(function ($data) {
            $product = $data->wasChanged('cost') && $data->quantity > 0 ? Model::find($data->product_id) : null;
            if ($product && !$product->is_demo) {
                $fallback = \App\Support\Stock::cost($product);
                [$old, $new] = [$data->getOriginal('cost') ?? $fallback, $data->cost ?? $fallback];
                \App\Support\Accounts\Books::later(fn () => \App\Support\Accounts\Posting::newCost($product->name . ' (' . $data->label() . ')', (int) $data->quantity, $old === null ? null : (float) $old, $new));
            }
        });
    }

    public function scopeActive($q)
    {
        return $q->where('status', 'active');
    }

    /** "Black / 52" */
    public function label(): string
    {
        return implode(' / ', array_map('strval', array_values($this->options ?? [])));
    }

    public static function combination(array $options): string
    {
        ksort($options);

        return md5(json_encode(array_map('strval', $options), JSON_UNESCAPED_UNICODE));
    }

    /** Before a discount: the own price, else that of the product */
    public function fullPrice(Model $product): float
    {
        return (float) ($this->regular_price ?? $product->regular_price ?? 0);
    }

    /** What the buyer pays. A variant with a price of its own does not take over the product's sale price. */
    public function finalPrice(Model $product): float
    {
        $full = $this->fullPrice($product);
        $sale = (float) ($this->sales_price ?? ($this->regular_price === null ? $product->sales_price : 0) ?? 0);

        return $sale > 0 && $sale < $full ? $sale : $full;
    }

    /** What a shop page or the counter needs to know */
    public function forSale(Model $product): array
    {
        $price = $this->finalPrice($product);
        $full  = $this->fullPrice($product);

        return ['id' => $this->id, 'options' => $this->options, 'price' => $price, 'old' => $full > $price ? $full : null, 'stock' => $this->quantity, 'image' => $this->image, 'sku' => $this->sku];
    }
}
