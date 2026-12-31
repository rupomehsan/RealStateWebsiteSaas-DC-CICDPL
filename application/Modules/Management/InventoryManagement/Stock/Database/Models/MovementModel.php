<?php

namespace Modules\Management\InventoryManagement\Stock\Database\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\Management\ProductManagement\Product\Database\Models\Model as Product;
use Modules\Management\ProductManagement\Product\Database\Models\VariantModel as Variant;

/** One line of the stock history; written by App\Support\Stock, never changed afterwards */
class MovementModel extends Model
{
    use \App\Tenancy\Concerns\BelongsToTenant;   // SaaS: rows belong to one shop

    protected $table = 'stock_movements';
    protected $guarded = [];
    protected $casts = ['unit_cost' => 'float'];

    protected static function booted()
    {
        // the value of what is found, lost or put in by hand: the buying price of this moment
        static::creating(function ($data) {
            if ($data->unit_cost === null && in_array($data->reason, ['opening', ...\App\Support\Stock::BY_HAND], true) && ($product = Product::withTrashed()->find($data->product_id))) {
                $data->unit_cost = \App\Support\Stock::cost($product, $data->variant_id ? Variant::withTrashed()->find($data->variant_id) : null);
            }
        });
        static::created(fn ($data) => \App\Support\Accounts\Books::later(fn () => \App\Support\Accounts\Posting::movement($data->id)));
    }
}
