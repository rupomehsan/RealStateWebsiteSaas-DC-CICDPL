<?php

namespace App\Support;

use App\Models\CustomerAccount;
use App\Support\Accounts\Books;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Modules\Management\CrmManagement\Crm\Database\Models\SettingModel as Setting;
use Modules\Management\CrmManagement\CustomerNextContactDate\Database\Models\Model as FollowUp;
use Modules\Management\CustomerManagement\Customer\Database\Models\Model as Customer;
use Modules\Management\OrderManagement\Order\Database\Models\Model as Order;
use Modules\Management\OrderManagement\Order\Database\Models\OrderLogModel as OrderLog;
use Modules\Management\OrderManagement\SaleReturn\Database\Models\Model as SaleReturn;

/**
 * Customers of a Professional shop: one per phone number, made from the orders by themselves (website, counter, typed by hand).
 * An order belongs to the account that placed it, otherwise to the customer with its phone number.
 */
class Crm
{
    /** Somebody who has not bought for this many days "has not come for long" */
    public const AWAY_DAYS = 90;
    private const TIMEZONE  = 'Asia/Dhaka';
    /** A call plans itself only for what happened in the last days: switching it on never fills the list with old orders */
    private const FRESH_DAYS = 7;

    private const RULES = [
        'delivered' => ['on' => true, 'days' => 3, 'why' => 'মাপ ও কাপড় ঠিক আছে কি না জানুন'],
        'away'      => ['on' => true, 'days' => self::AWAY_DAYS, 'why' => 'অনেকদিন কেনেননি, নতুন কালেকশনের কথা জানান'],
    ];
    private const TEXTS = [
        ['title' => 'নতুন কালেকশন', 'text' => "আসসালামু আলাইকুম {নাম},\n{দোকান}-এ নতুন কালেকশন এসেছে। ছবি দেখতে চাইলে জানাবেন।"],
        ['title' => 'মাপ ঠিক আছে তো?', 'text' => "আসসালামু আলাইকুম {নাম},\nআপনার অর্ডারটি হাতে পেয়েছেন নিশ্চয়ই। মাপ ও কাপড় ঠিক আছে তো? কোনো সমস্যা হলে জানাবেন।\n{দোকান}"],
        ['title' => 'বাকির কথা', 'text' => "আসসালামু আলাইকুম {নাম},\n{দোকান}-এ আপনার {বাকি} বাকি আছে। সুবিধামতো পরিশোধ করলে উপকার হয়। ধন্যবাদ।"],
        ['title' => 'ধন্যবাদ', 'text' => "আসসালামু আলাইকুম {নাম},\nআমাদের কাছ থেকে কেনার জন্য ধন্যবাদ। আবার আসবেন।\n{দোকান}"],
    ];

    public static function on(): bool
    {
        return tenancy()->check() && CurrentPackage::key() === 'pro';
    }

    public static function today(): string
    {
        return now(self::TIMEZONE)->toDateString();
    }

    /** The moment a day begins in the shop, as the database writes time */
    public static function dayStart(string $day): \Illuminate\Support\Carbon
    {
        return \Illuminate\Support\Carbon::parse($day, self::TIMEZONE)->startOfDay()->setTimezone(config('app.timezone'));
    }

    /** One spelling per number: 01712345678 for a Bangladeshi mobile, only the digits for any other */
    public static function phoneKey(?string $phone): ?string
    {
        $phone  = strtr((string) $phone, array_combine(['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'], range(0, 9)));
        $digits = preg_replace('/\D+/', '', $phone);

        return CustomerAccount::normalizePhone($phone) ?? (preg_match('/^(?!0+$)\d{7,15}$/', $digits) ? $digits : null);
    }

    /** The live customer with this number; one with a storefront account goes first */
    public static function find(?string $phone): ?Customer
    {
        $key = self::phoneKey($phone);

        return $key ? Customer::where('phone_key', $key)->orderByRaw('user_id IS NULL')->orderBy('id')->first() : null;
    }

    /** Runs once the order is safely saved. Trouble here never stops a sale: saas:crm tries again. */
    public static function later(int $orderId): void
    {
        $tenant = tenancy()->get();
        if (!$tenant) {
            return;
        }
        DB::afterCommit(fn () => tenancy()->runAs($tenant, function () use ($orderId) {
            try {
                if (self::on() && $order = Order::withTrashed()->find($orderId)) {
                    self::link($order);
                }
            } catch (\Throwable $e) {
                report($e);
            }
        }));
    }

    public static function link(Order $order): void
    {
        $customer = $order->customer_account_id ? Customer::withTrashed()->where('user_id', $order->customer_account_id)->first() : null;
        $key      = self::phoneKey($order->customer_phone);
        if (!$customer && $key) {
            // two orders of a new buyer at the same moment make one customer
            $customer = Cache::lock('crm:' . tenancy()->id() . ':' . $key, 10)->block(5, fn () => self::find($key)
                ?? Customer::onlyTrashed()->where('phone_key', $key)->latest('id')->first()
                ?? Customer::create(['name' => $order->customer_name, 'phone_number' => $key, 'email' => $order->customer_email, 'address' => $order->delivery_address,
                    'division' => $order->delivery_division, 'district' => $order->delivery_district, 'thana' => $order->delivery_thana, 'status' => 'active']));
        }
        if ($customer?->trashed()) {
            $customer->restore();                    // they bought again
        }
        if ($customer && !$customer->name && $order->customer_name) {
            $customer->update(['name' => $order->customer_name]);
        }
        // straight to the table: no events, and "updated at" of the order stays
        Order::withTrashed()->whereKey($order->id)->toBase()->update(['customer_id' => $customer->id ?? 0]);
    }

    /** Orders and customers from before, and whatever was missed. True when nothing is left. */
    public static function catchUp(int $limit = 500): bool
    {
        foreach (Customer::withTrashed()->whereNull('phone_key')->whereNotNull('phone_number')->where('phone_number', '!=', '')->limit($limit)->get(['id', 'phone_number']) as $c) {
            Customer::withTrashed()->whereKey($c->id)->toBase()->update(['phone_key' => self::phoneKey($c->phone_number) ?? '']);
        }
        $waiting = Order::whereNull('customer_id')->latest('id')->limit($limit)->get();        // the newest first: their name and address are the right ones
        foreach ($waiting as $order) {
            try {
                self::link($order);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return $waiting->count() < $limit;
    }

    /** Per customer: orders that count, first and last, and what was really bought (delivered, less what was given back) */
    public static function totals(): \Illuminate\Database\Eloquent\Builder
    {
        $back = SaleReturn::whereNull('undone_at')->groupBy('order_id')->selectRaw('order_id, SUM(amount) as back');

        return Order::query()->leftJoinSub($back, 'r', 'r.order_id', '=', 'orders.id')->where('orders.customer_id', '>', 0)->whereNotIn('orders.order_status', ['cancelled', 'returned'])
            ->groupBy('orders.customer_id')
            ->selectRaw("orders.customer_id, COUNT(*) as orders_count, MAX(orders.created_at) as last_at, SUM(CASE WHEN orders.order_status = 'delivered' THEN orders.total_amount - COALESCE(r.back, 0) ELSE 0 END) as bought");
    }

    /** @return array<int, float> order id => what the customer still owes on it (counter sales; a courier's money is not theirs) */
    public static function dues(): array
    {
        if (Books::book()) {
            return Books::open('customer_due')->filter(fn ($d) => $d->total > 0 && str_starts_with($d->party, 'order:'))
                ->mapWithKeys(fn ($d) => [(int) substr($d->party, 6) => $d->total])->all();
        }

        return Order::where('source', 'pos')->where('order_status', 'delivered')->where('payment_status', '!=', 'paid')->get()
            ->mapWithKeys(fn ($o) => [$o->id => PosService::due($o)])->filter()->all();
    }

    public static function segment(int $orders, ?string $lastAt): string
    {
        return match (true) {
            !$orders                                      => 'none',
            $lastAt < now()->subDays(self::AWAY_DAYS)->toDateTimeString() => 'away',
            $orders === 1                                 => 'new',
            default                                       => 'regular',
        };
    }

    /** The shop's own rules and texts, or the ready ones */
    public static function settings(): array
    {
        $own = Setting::first();

        return ['rules' => array_replace_recursive(self::RULES, $own->rules ?? []), 'texts' => $own->texts ?? self::TEXTS];
    }

    /** Orders of the same customer before this one: did they take their parcels? */
    public static function history(int $customerId, ?int $exceptOrder = null): array
    {
        $n = Order::where('customer_id', $customerId)->when($exceptOrder, fn ($q) => $q->whereKeyNot($exceptOrder))->groupBy('order_status')->selectRaw('order_status, COUNT(*) as n')->toBase()->pluck('n', 'order_status');

        return ['total' => (int) $n->sum(), 'delivered' => (int) ($n['delivered'] ?? 0), 'returned' => (int) ($n['returned'] ?? 0), 'cancelled' => (int) ($n['cancelled'] ?? 0)];
    }

    /** Calls that plan themselves: some days after an online order was delivered, and when somebody has not bought for long */
    public static function plan(): int
    {
        $rules = self::settings()['rules'];
        $made  = 0;
        $busy  = fn () => FollowUp::where('contact_status', 'pending')->select('customer_id');
        $add   = function (int $customer, string $source, string $why) use (&$made) {
            // also when the owner took it off the list: it does not come back
            if (!FollowUp::withTrashed()->where('source', $source)->exists()) {
                FollowUp::create(['customer_id' => $customer, 'next_date' => self::today(), 'note' => $why, 'contact_status' => 'pending', 'source' => $source, 'status' => 'active']);
                $made++;
            }
        };
        if ($rules['delivered']['on']) {
            $until = now()->subDays($rules['delivered']['days']);
            $logs  = OrderLog::where('activity_type', 'status_change')->where('new_status', 'delivered')->whereBetween('created_at', [$until->copy()->subDays(self::FRESH_DAYS), $until])->select('order_id');
            // at the counter they tried it on: only what was sent. One call per customer, however many parcels
            Order::whereIn('id', $logs)->where('order_status', 'delivered')->where(fn ($q) => $q->whereNull('source')->orWhere('source', '!=', 'pos'))
                ->whereIn('customer_id', Customer::select('id'))->whereNotIn('customer_id', $busy())->latest('id')->get(['id', 'customer_id'])->unique('customer_id')
                ->each(fn ($o) => $add($o->customer_id, "order:$o->id", $rules['delivered']['why']));
        }
        if ($rules['away']['on']) {
            $until = now()->subDays($rules['away']['days']);
            self::totals()->whereIn('orders.customer_id', Customer::select('id'))->whereNotIn('orders.customer_id', $busy())
                ->havingRaw('MAX(orders.created_at) BETWEEN ? AND ?', [$until->copy()->subDays(self::FRESH_DAYS), $until])->toBase()->get()
                ->each(fn ($t) => $add($t->customer_id, "away:$t->customer_id:" . substr($t->last_at, 0, 10), $rules['away']['why']));
        }

        return $made;
    }

    /** Rings once for the calls whose day has come */
    public static function remind(): int
    {
        if (now(self::TIMEZONE)->hour < 9) {
            return 0;
        }
        $due = FollowUp::where('contact_status', 'pending')->whereDate('next_date', '<=', self::today())->whereNull('reminded_at')
            ->whereIn('customer_id', Customer::select('id'))->orderBy('next_date')->get();
        if ($due->isEmpty()) {
            return 0;
        }
        $names = Customer::whereIn('id', $due->pluck('customer_id'))->get()->map(fn ($c) => $c->name ?: $c->phone_number)->filter();
        FollowUp::whereIn('id', $due->pluck('id'))->update(['reminded_at' => now()]);
        AdminBell::ring(tenancy()->id(), AdminBell::FOLLOW_UP, 'follow-ups', $names->take(3)->implode(', ') . ($names->count() > 3 ? ' +' . ($names->count() - 3) : ''));

        return $due->count();
    }
}
