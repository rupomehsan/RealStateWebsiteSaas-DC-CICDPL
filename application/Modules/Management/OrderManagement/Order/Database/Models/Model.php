<?php

namespace Modules\Management\OrderManagement\Order\Database\Models;

use Illuminate\Database\Eloquent\Model as EloquentModel;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Model extends EloquentModel
{
    use \App\Tenancy\Concerns\BelongsToTenant;   // SaaS: rows belong to one shop
    use \App\Support\BumpsShopCache;      // a change here drops the shop's read cache

    use HasFactory, SoftDeletes;

    protected $table = "orders";
    protected $guarded = [];
    // Money is decimal(12,2) in the database and a plain number in JSON
    protected $casts = [
        'subtotal' => 'float',
        'shipping_charge' => 'float',
        'discount_amount' => 'float',
        'total_amount' => 'float',
    ];

    /** Who is changing the status right now: '' = decided from the logged-in user ('admin' or 'system'), or 'customer' */
    public static string $actor = '';

    protected static function booted()
    {
        // The order form of the panel has text editors, but the customer's page, the mails and the courier need plain words
        static::saving(function ($data) {
            foreach (['delivery_address', 'special_notes', 'admin_notes'] as $field) {
                if ($data->isDirty($field) && str_contains((string) $data->$field, '<')) {
                    $data->$field = \App\Support\PlainText::of($data->$field);
                }
            }
        });

        // goods booked back piece by piece decide the status themselves (App\Support\SaleReturns)
        static::updating(function ($data) {
            if ($data->isDirty('order_status') && !\App\Support\SaleReturns::$working && \App\Support\SaleReturns::any($data->id)) {
                throw new \DomainException(__('এই অর্ডারের কিছু মাল ফেরত নেওয়া হয়েছে। স্ট্যাটাস বদলাতে আগে "রিটার্ন ও রিফান্ড" পেজ থেকে ফেরতটা বাতিল করুন।'));
            }
        });

        // Every status change is kept with its time: the customer's tracking page is built from these
        static::updated(function ($data) {
            // (a new order has no old status: its start is the order's own created_at)
            if ($data->wasChanged('order_status') && $data->getOriginal('order_status') !== null) {
                OrderLogModel::create([
                    'order_id'      => $data->id,
                    'activity_type' => 'status_change',
                    'old_status'    => $data->getOriginal('order_status'),
                    'new_status'    => $data->order_status,
                    'performed_by'  => static::$actor === 'customer' ? null : auth()->id(),
                    'action_source' => static::$actor ?: (auth()->check() ? 'admin' : 'system'),
                    'title'         => 'Order ' . $data->order_status,
                ]);
                // a cancelled / returned order stops counting in the customer's totals
                if ($data->customer_account_id) {
                    \App\Models\CustomerAccount::find($data->customer_account_id)?->refreshTotals();
                }
                // cancelled and returned goods come back into the stock
                \App\Support\Stock::follow($data);
            }
        });

        // the books follow a delivered sale: what it says now is compared with what was written before
        static::saved(function ($data) {
            if ($data->wasRecentlyCreated || $data->wasChanged(['order_status', 'total_amount', 'shipping_charge', 'discount_amount', 'vat', 'tax'])) {
                \App\Support\Accounts\Books::later(fn () => \App\Support\Accounts\Posting::order($data->id));
            }
        });

        // the buyer becomes a customer by themselves (App\Support\Crm)
        static::saved(function ($data) {
            if ($data->wasRecentlyCreated || $data->wasChanged(['customer_phone', 'customer_account_id'])) {
                \App\Support\Crm::later($data->id);
            }
        });

        // a deleted order that never went out gives its goods back; restoring it takes them again
        static::deleted(function ($data) {
            if (!in_array($data->order_status, ['shipped', 'delivered'], true)) {
                \App\Support\Stock::giveBack($data, 'cancel');
            }
        });
        static::restored(fn ($data) => in_array($data->order_status, ['cancelled', 'returned'], true) || \App\Support\Stock::follow($data));

        static::created(function ($data) {
            $random_no = random_int(100, 999) . $data->id . random_int(100, 999);
            $slug = $data->title ?? $data->name ?? 'item';
            $slug = $slug . " " . $random_no;
            $data->slug = Str::slug($slug);
            if (strlen($data->slug) > 50) {
                $data->slug = substr($data->slug, strlen($data->slug) - 50, strlen($data->slug));
            }
            if (auth()->check()) {
                $data->creator = auth()->user()->id ?? null;
            }
            $data->save();
        });
    }

    public function scopeActive($q)
    {
        return $q->where('status', 'active');
    }

    public function scopeInactive($q)
    {
        return $q->where('status', 'inactive');
    }

    public function customerAccount()
    {
        return $this->belongsTo(\Modules\Management\CustomerManagement\CustomerAccount\Database\Models\Model::class, 'customer_account_id');
    }

    public function customerAccountTotals(): void
    {
        $this->customer_account_id && \App\Models\CustomerAccount::find($this->customer_account_id)?->refreshTotals();
    }

    public function logs()
    {
        return $this->hasMany(OrderLogModel::class, 'order_id');
    }

    public function order_items()
    {
        return $this->hasMany(OrderItemModel::class, 'order_id');
    }

}