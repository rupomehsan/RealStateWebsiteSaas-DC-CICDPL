<?php

namespace Modules\Management\OrderManagement\SaleReturn\Database\Models;

use Illuminate\Database\Eloquent\Model;

/** How many pieces of one line of the order came back */
class ItemModel extends Model
{
    use \App\Tenancy\Concerns\BelongsToTenant;   // SaaS: rows belong to one shop

    protected $table = 'sale_return_items';
    protected $guarded = [];
}
