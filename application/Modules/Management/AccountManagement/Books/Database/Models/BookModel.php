<?php

namespace Modules\Management\AccountManagement\Books\Database\Models;

use Illuminate\Database\Eloquent\Model;

/** The books of a shop: one row, made when they are opened */
class BookModel extends Model
{
    use \App\Tenancy\Concerns\BelongsToTenant;   // SaaS: rows belong to one shop

    protected $table = 'ledger_books';
    protected $guarded = [];
    protected $casts = ['opened_at' => 'datetime', 'opening' => 'array'];
}
