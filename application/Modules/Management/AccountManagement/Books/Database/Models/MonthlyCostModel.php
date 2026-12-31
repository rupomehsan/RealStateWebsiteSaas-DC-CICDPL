<?php

namespace Modules\Management\AccountManagement\Books\Database\Models;

use Illuminate\Database\Eloquent\Model;

/** A cost that comes back every month: rent, wages … */
class MonthlyCostModel extends Model
{
    use \App\Tenancy\Concerns\BelongsToTenant;   // SaaS: rows belong to one shop

    protected $table = 'monthly_costs';
    protected $guarded = [];
    protected $casts = ['amount' => 'float'];
}
