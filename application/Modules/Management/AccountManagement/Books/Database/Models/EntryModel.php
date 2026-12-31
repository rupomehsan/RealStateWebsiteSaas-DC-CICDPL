<?php

namespace Modules\Management\AccountManagement\Books\Database\Models;

use Illuminate\Database\Eloquent\Model;

/** One thing that happened. Never changed or deleted: a mistake is put right by an opposite entry */
class EntryModel extends Model
{
    use \App\Tenancy\Concerns\BelongsToTenant;   // SaaS: rows belong to one shop

    protected $table = 'ledger_entries';
    protected $guarded = [];
    protected $casts = ['amount' => 'float', 'date' => 'date:Y-m-d'];

    public function voucher(): string
    {
        return $this->series . '-' . $this->number;
    }

    public function lines()
    {
        return $this->hasMany(LineModel::class, 'entry_id');
    }
}
