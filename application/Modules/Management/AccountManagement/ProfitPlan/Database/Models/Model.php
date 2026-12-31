<?php

namespace Modules\Management\AccountManagement\ProfitPlan\Database\Models;

use Illuminate\Database\Eloquent\Model as EloquentModel;

/** What a shop typed into its profit calculator */
class Model extends EloquentModel
{
    use \App\Tenancy\Concerns\BelongsToTenant;   // SaaS: rows belong to one shop

    protected $table = 'profit_plans';
    protected $guarded = [];
    protected $casts = ['data' => 'array'];
}
