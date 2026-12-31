<?php

namespace Modules\Management\AccountManagement\Books\Database\Models;

use Illuminate\Database\Eloquent\Model;

/** One side of an entry */
class LineModel extends Model
{
    use \App\Tenancy\Concerns\BelongsToTenant;   // SaaS: rows belong to one shop

    protected $table = 'ledger_lines';
    protected $guarded = [];
    protected $casts = ['debit' => 'float', 'credit' => 'float'];
}
