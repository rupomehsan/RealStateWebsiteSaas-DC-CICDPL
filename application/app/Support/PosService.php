<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Management\OrderManagement\Order\Database\Models\Model as Order;
use Modules\Management\OrderManagement\Order\Database\Models\OrderItemModel as Item;
use Modules\Management\OrderManagement\Order\Database\Models\OrderPaymentModel as Payment;
use Modules\Management\PosManagement\Pos\Database\Models\PosSessionModel as Session;
use Modules\Management\ProductManagement\Product\Database\Models\Model as Product;

/**
 * Counter sales. Prices, discount, VAT and change are worked out here, never taken from the browser; the stock goes down
 * in the same transaction, and a sale is an ordinary order (source "pos", delivered), so every report counts it.
 */
final class PosService
{
    public const METHODS  = ['cash', 'bkash', 'nagad', 'rocket', 'card'];
    public const TIMEZONE = 'Asia/Dhaka';

    public static function session(int $userId): ?Session
    {
        return Session::where('user_id', $userId)->whereNull('closed_at')->latest('id')->first();
    }

    /** @param array $data validated by the controller */
    public static function sell(array $data, Session $session): Order
    {
        // the same sale sent twice (a double click, a slow network) is made once
        if ($made = Order::where('source', 'pos')->where('reference_code', $data['token'])->first()) {
            return $made;
        }

        try {
            return self::record($data, $session);
        } catch (StockShort $e) {
            self::refuse('items', $e->getMessage());
        }
    }

    private static function record(array $data, Session $session): Order
    {
        return DB::transaction(function () use ($data, $session) {
            Session::whereKey($session->id)->lockForUpdate()->first();
            $lines    = self::lines(collect($data['items']));
            $subtotal = round($lines->sum('total_price'), 2);

            $discount = (float) ($data['discount'] ?? 0);
            $discount = round(min($subtotal, ($data['discount_type'] ?? 'flat') === 'percent' ? $subtotal * min(100, $discount) / 100 : $discount), 2);
            $vat      = round(($subtotal - $discount) * (float) ($data['vat_percent'] ?? 0) / 100, 2);
            $exact    = $subtotal - $discount + $vat;
            $total    = round($exact);                               // whole taka at the counter

            $payments = self::payments(collect($data['payments'] ?? []), $total);
            $due      = round($total - $payments->sum('amount'), 2);
            $phone    = trim((string) ($data['customer_phone'] ?? ''));
            if ($due > 0 && $phone === '') {
                self::refuse('customer_phone', __('বাকি রাখতে হলে কাস্টমারের মোবাইল নম্বর দিন।'));
            }

            $order = Order::create([
                'order_number'    => 'POS-' . strtoupper(substr(str_replace('-', '', $data['token']), 0, 12)),   // the real one needs the id
                'reference_code'  => $data['token'],
                'source'          => 'pos',
                'order_from'      => 'pos',
                'pos_session_id'  => $session->id,
                'outlet_id'       => $session->outlet_id,
                'customer_name'   => trim((string) ($data['customer_name'] ?? '')) ?: __('দোকানের ক্রেতা'),
                'customer_phone'  => $phone ?: null,
                'customer_account_id' => ($known = \App\Models\CustomerAccount::normalizePhone($phone)) ? \App\Models\CustomerAccount::where('phone', $known)->value('id') : null,
                'subtotal'        => $subtotal,
                'shipping_charge' => 0,
                'discount_amount' => $discount,
                'vat'             => $vat,
                'round_off'       => round($total - $exact, 2),
                'total_amount'    => $total,
                'payment_method'  => $payments->pluck('payment_through')->unique()->implode(', ') ?: 'due',
                'payment_status'  => $due > 0 ? 'pending' : 'completed',
                'order_status'    => 'delivered',
                'delivery_method' => 'in_store',
                'delivered_date'  => now(self::TIMEZONE)->toDateString(),
                'special_notes'   => $data['note'] ?? null,
                'status'          => 'active',
            ]);
            $order->update(['order_number' => 'POS-' . now(self::TIMEZONE)->format('ymd') . '-' . $order->id]);

            foreach ($lines as $line) {
                Item::create($line + ['order_id' => $order->id, 'status' => 'active']);
            }
            Stock::take($order);
            foreach ($payments as $payment) {
                self::pay($order, $payment, $session);
            }
            $order->customerAccountTotals();

            return $order;
        });
    }

    /** A customer pays (part of) what was left open */
    public static function payDue(Order $order, string $method, float $amount, ?Session $session, ?string $trx = null): Order
    {
        return DB::transaction(function () use ($order, $method, $amount, $session, $trx) {
            $order = Order::whereKey($order->id)->lockForUpdate()->first();
            $due   = self::due($order);
            if ($due <= 0 || $order->order_status !== 'delivered') {
                self::refuse('amount', __('এই বিক্রিতে কোনো বাকি নেই।'));
            }
            if ($amount > $due) {
                self::refuse('amount', __('বাকি আছে ৳:due, এর বেশি নেওয়া যাবে না।', ['due' => number_format($due)]));
            }
            self::pay($order, ['payment_through' => $method, 'amount' => $amount, 'store_amount' => $amount, 'tran_id' => $trx], $session);
            if ($amount >= $due) {
                $order->update(['payment_status' => 'completed']);
            }

            return $order;
        });
    }

    /** The whole sale comes back: money out of the drawer; the stock follows the status (App\Support\Stock) */
    public static function takeBack(Order $order, string $method, Session $session): Order
    {
        return DB::transaction(function () use ($order, $method, $session) {
            $order = Order::whereKey($order->id)->lockForUpdate()->first();
            if ($order->order_status !== 'delivered') {
                self::refuse('sale', __('এই বিক্রি আগেই ফেরত নেওয়া হয়েছে।'));
            }
            if (SaleReturns::any($order->id)) {
                self::refuse('sale', __('এই বিক্রির কিছু মাল আগেই ফেরত এসেছে। বাকিটা "রিটার্ন ও রিফান্ড" পেজ থেকে ফেরত নিন।'));
            }
            if (($paid = self::paid($order)) > 0) {
                self::pay($order, ['payment_through' => $method, 'amount' => -$paid, 'store_amount' => -$paid, 'payment_status' => 'refunded'], $session);
            }
            $order->update(['order_status' => 'returned', 'payment_status' => 'refunded']);
            $order->customerAccountTotals();

            return $order;
        });
    }

    /** What was sold and taken in one opening of the drawer */
    public static function summary(Session $session): array
    {
        $by    = Payment::where('pos_session_id', $session->id)->selectRaw('payment_through, SUM(amount) as total')->groupBy('payment_through')->pluck('total', 'payment_through')->map(fn ($v) => round((float) $v, 2));
        $sales = Order::where('pos_session_id', $session->id)->where('order_status', '!=', 'returned');

        return [
            'sales'         => (clone $sales)->count(),
            'total'         => round((float) (clone $sales)->sum('total_amount'), 2),
            'payments'      => $by->all(),
            'expected_cash' => round($session->opening_cash + ($by['cash'] ?? 0), 2),
        ];
    }

    public static function paid(Order $order): float
    {
        return round((float) Payment::where('order_id', $order->id)->sum('amount'), 2);
    }

    public static function due(Order $order): float
    {
        $returned = SaleReturns::given($order->id);

        return $order->order_status === 'returned' && !$returned ? 0.0 : max(0, round((float) $order->total_amount - $returned - self::paid($order), 2));
    }

    private static function lines(Collection $items): Collection
    {
        $products = Product::active()->with('variants')->whereIn('id', $items->pluck('product_id')->unique())->get()->keyBy('id');

        return $items->map(function ($item) use ($products) {
            $product = $products->get($item['product_id']) ?? self::refuse('items', __('একটি পণ্য আর পাওয়া যাচ্ছে না।'));
            $line    = Stock::line($product, $item['options'] ?? null);

            return $line + [
                'product_id' => $product->id, 'product_name' => $product->name, 'quantity' => (int) $item['quantity'],
                'total_price' => round($line['unit_price'] * (int) $item['quantity'], 2),
                'selected_attributes' => ($item['options'] ?? null) ?: null,
            ];
        });
    }

    /** What each way of paying really brought in; the change comes out of the cash */
    private static function payments(Collection $given, float $total): Collection
    {
        $given = $given->filter(fn ($p) => (float) ($p['amount'] ?? 0) > 0);
        $other = round($given->where('method', '!=', 'cash')->sum('amount'), 2);
        $cash  = round($given->where('method', 'cash')->sum('amount'), 2);
        if ($other > $total) {
            self::refuse('payments', __('বিকাশ, নগদ বা কার্ডের টাকা মোট দামের বেশি হতে পারে না।'));
        }

        $rows = $given->where('method', '!=', 'cash')->map(fn ($p) => ['payment_through' => $p['method'], 'amount' => (float) $p['amount'], 'store_amount' => (float) $p['amount'], 'tran_id' => $p['trx'] ?? null])->values();
        if ($cash > 0 && ($kept = min($cash, round($total - $other, 2))) > 0) {
            $rows->push(['payment_through' => 'cash', 'amount' => $kept, 'store_amount' => $cash, 'tran_id' => null]);
        }

        return $rows;
    }

    public static function pay(Order $order, array $payment, ?Session $session): Payment
    {
        return Payment::create($payment + ['order_id' => $order->id, 'pos_session_id' => $session?->id, 'currency' => 'BDT', 'payment_status' => 'completed', 'tran_date' => now()->toDateTimeString(), 'status' => 'active']);
    }

    private static function refuse(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
