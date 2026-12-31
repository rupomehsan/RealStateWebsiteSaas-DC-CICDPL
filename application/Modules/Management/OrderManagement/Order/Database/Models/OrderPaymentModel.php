<?php

namespace Modules\Management\OrderManagement\Order\Database\Models;

use Illuminate\Database\Eloquent\Model as EloquentModel;

class OrderPaymentModel extends EloquentModel
{
    use \App\Tenancy\Concerns\BelongsToTenant;   // SaaS: rows belong to one shop
    protected $table = "order_payments";
    protected $guarded = [];

    protected static function booted()
    {
        static::created(fn ($data) => \App\Support\Accounts\Books::later(fn () => \App\Support\Accounts\Posting::payment($data->id)));
    }
}