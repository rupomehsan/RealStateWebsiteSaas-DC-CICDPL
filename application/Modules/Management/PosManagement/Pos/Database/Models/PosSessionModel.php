<?php

namespace Modules\Management\PosManagement\Pos\Database\Models;

use Illuminate\Database\Eloquent\Model;

/** One opening of the cash drawer by one person */
class PosSessionModel extends Model
{
    use \App\Tenancy\Concerns\BelongsToTenant;   // SaaS: rows belong to one shop

    protected $table = 'pos_sessions';
    protected $guarded = [];
    protected $casts = ['opening_cash' => 'float', 'expected_cash' => 'float', 'closing_cash' => 'float', 'opened_at' => 'datetime', 'closed_at' => 'datetime'];

    protected static function booted()
    {
        static::updated(fn ($data) => $data->wasChanged('closed_at') && \App\Support\Accounts\Books::later(fn () => \App\Support\Accounts\Posting::session($data->id)));
    }
}
