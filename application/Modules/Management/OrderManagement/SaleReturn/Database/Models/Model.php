<?php

namespace Modules\Management\OrderManagement\SaleReturn\Database\Models;

use Illuminate\Database\Eloquent\Model as EloquentModel;

/** Goods and / or money given back on an order */
class Model extends EloquentModel
{
    use \App\Tenancy\Concerns\BelongsToTenant;   // SaaS: rows belong to one shop

    protected $table = 'sale_returns';
    protected $guarded = [];
    protected $casts = ['amount' => 'float', 'closes_order' => 'boolean', 'undone_at' => 'datetime'];

    public function items()
    {
        return $this->hasMany(ItemModel::class, 'sale_return_id');
    }
}
