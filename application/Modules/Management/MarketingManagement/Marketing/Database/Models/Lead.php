<?php

namespace Modules\Management\MarketingManagement\Marketing\Database\Models;

use App\Support\Crm;
use Illuminate\Database\Eloquent\Model;
use Modules\Management\CrmManagement\CustomerNextContactDate\Database\Models\Model as FollowUp;
use Modules\Management\OrderManagement\Order\Database\Models\Model as Order;

class Lead extends Model
{
    use \App\Tenancy\Concerns\BelongsToTenant;
    use \App\Support\BumpsShopCache;      // a change here drops the shop's read cache

    protected $table = 'marketing_leads';
    protected $guarded = [];
    protected $casts = ['attribution' => 'array'];

    /** Until then the visitor may still be filling in the form */
    public const WAIT_MINUTES = 15;

    /** The visitor ordered after all: no longer unfinished, and nobody has to call them */
    public static function ordered(Order $order): void
    {
        try {
            $leads = static::whereIn('phone', array_filter([$order->customer_phone, Crm::phoneKey($order->customer_phone)]))->whereIn('status', ['new', 'followed'])->pluck('id');
            if ($leads->isEmpty()) {
                return;
            }
            static::whereIn('id', $leads)->update(['status' => 'converted', 'order_id' => $order->id]);
            if (Crm::on()) {
                FollowUp::where('contact_status', 'pending')->whereIn('source', $leads->map(fn ($id) => "lead:$id"))->delete();
            }
        } catch (\Throwable $e) {
            report($e);                                  // the order itself is already saved
        }
    }
}
