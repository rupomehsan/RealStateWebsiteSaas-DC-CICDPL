<?php

namespace Modules\Management\AccountManagement\Books\Database\Models;

use Illuminate\Database\Eloquent\Model;

/** One place money or value can be: cash, stock, rent … */
class AccountModel extends Model
{
    use \App\Tenancy\Concerns\BelongsToTenant;   // SaaS: rows belong to one shop

    protected $table = 'ledger_accounts';
    protected $guarded = [];
    protected $casts = ['is_money' => 'boolean'];
}
