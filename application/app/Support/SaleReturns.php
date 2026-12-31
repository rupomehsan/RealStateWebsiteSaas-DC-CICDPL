<?php

namespace App\Support;

use App\Support\Accounts\Books;
use App\Support\Accounts\Posting;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Management\OrderManagement\Order\Database\Models\Model as Order;
use Modules\Management\OrderManagement\Order\Database\Models\OrderItemModel as Item;
use Modules\Management\OrderManagement\Order\Database\Models\OrderPaymentModel as Payment;
use Modules\Management\OrderManagement\SaleReturn\Database\Models\ItemModel as ReturnItem;
use Modules\Management\OrderManagement\SaleReturn\Database\Models\Model as SaleReturn;

/**
 * Goods and / or money given back on a delivered order, all of it or a part. Stock, drawer and books follow by themselves.
 * An exchange is a return plus a new sale.
 */
final class SaleReturns
{
    /** True while a return itself changes the status of its order */
    public static bool $working = false;

    public static function any(int $orderId): bool
    {
        return SaleReturn::where('order_id', $orderId)->whereNull('undone_at')->exists();
    }

    /** Money the returns took off an order */
    public static function given(int $orderId): float
    {
        return (float) (self::sums([$orderId])[$orderId] ?? 0);
    }

    /** @return array<int, float> order id => amount */
    public static function sums(array $orderIds): array
    {
        return SaleReturn::whereIn('order_id', $orderIds)->whereNull('undone_at')->groupBy('order_id')->selectRaw('order_id, SUM(amount) as total')->toBase()->pluck('total', 'order_id')->map(fn ($v) => (float) $v)->all();
    }

    /** @return array<int, int> order item id => pieces that came back */
    public static function pieces(int $orderId): array
    {
        return ReturnItem::whereIn('sale_return_id', SaleReturn::where('order_id', $orderId)->whereNull('undone_at')->select('id'))
            ->groupBy('order_item_id')->selectRaw('order_item_id, SUM(quantity) as n')->toBase()->pluck('n', 'order_item_id')->map(fn ($n) => (int) $n)->all();
    }

    /** What the buyer (or the courier) still has to pay for this order */
    public static function due(Order $order): float
    {
        return $order->source === 'pos' ? PosService::due($order) : (Books::book() ? max(0, Books::balance('courier_due', "order:$order->id")) : 0.0);
    }

    /** @param array $data validated by the controller */
    public static function make(array $data): SaleReturn
    {
        return DB::transaction(function () use ($data) {
            $order = Order::whereKey($data['order_id'])->lockForUpdate()->firstOrFail();
            if ($order->order_status !== 'delivered') {
                self::refuse('order_id', 'Only a delivered order can be returned here. For an order on its way, change its status to Cancelled or Returned.');
            }
            $sold   = Item::where('order_id', $order->id)->orderBy('product_id')->orderBy('variant_id')->get()->keyBy('id');
            $back   = self::pieces($order->id);
            $amount = round((float) ($data['amount'] ?? 0), 2);
            $rows   = collect($data['items'] ?? [])->filter(fn ($r) => (int) $r['quantity'] > 0);
            foreach ($rows->groupBy('id') as $id => $list) {
                $left = ($sold[$id]->quantity ?? 0) - ($back[$id] ?? 0);
                if ($list->sum('quantity') > $left) {
                    self::refuse('items', ($sold[$id]->product_name ?? 'A product') . ": at most $left can come back.");
                }
            }
            if ($rows->isEmpty() && $amount <= 0) {
                self::refuse('items', 'Choose what came back, or how much money you gave back.');
            }
            $most = round($order->total_amount - self::given($order->id), 2);
            if ($amount > $most) {
                self::refuse('amount', 'You can give back ৳' . number_format($most) . ' at most.');
            }
            if ($data['method'] === 'due' && $amount > self::due($order)) {
                self::refuse('amount', 'Only ৳' . number_format(self::due($order)) . ' is still to be paid on this order.');
            }

            $pieces = array_sum($back) + $rows->sum('quantity');
            $closes = $rows->isNotEmpty() && $pieces >= $sold->sum('quantity');
            $return = SaleReturn::create(['order_id' => $order->id, 'amount' => $amount, 'method' => $data['method'], 'closes_order' => $closes, 'note' => $data['note'] ?? null, 'user_id' => auth('api')->id()]);
            foreach ($rows as $row) {
                ReturnItem::create(['sale_return_id' => $return->id, 'order_item_id' => $row['id'], 'quantity' => (int) $row['quantity'], 'condition' => $row['condition'] ?? 'good']);
                // damaged goods left the stock with the sale and stay out of it
                if (($row['condition'] ?? 'good') === 'good') {
                    self::stock($order, $sold[$row['id']], (int) $row['quantity']);
                }
            }
            if ($amount > 0 && $data['method'] !== 'due') {
                $return->update(['payment_id' => self::pay($order, $data['method'], -$amount)->id]);
            }
            if ($closes) {
                self::status($order, 'returned', 'back');
            }
            $order->customerAccountTotals();
            Books::later(fn () => Posting::saleReturn($return->id));

            return $return;
        });
    }

    /** Written down by mistake: goods, money and status go back to how they were */
    public static function undo(SaleReturn $return): SaleReturn
    {
        return DB::transaction(function () use ($return) {
            $order  = Order::whereKey($return->order_id)->lockForUpdate()->firstOrFail();
            $return = SaleReturn::with('items')->whereKey($return->id)->lockForUpdate()->firstOrFail();
            if ($return->undone_at) {
                self::refuse('return', 'This was already taken back.');
            }
            $sold = Item::where('order_id', $order->id)->get()->keyBy('id');
            foreach ($return->items->where('condition', 'good') as $row) {
                isset($sold[$row->order_item_id]) && self::stock($order, $sold[$row->order_item_id], -$row->quantity);
            }
            if ($return->payment_id) {
                self::pay($order, $return->method, $return->amount);
            }
            $return->update(['undone_at' => now()]);
            if ($order->order_status === 'returned') {
                self::status($order, 'delivered', 'taken');
            }
            $order->customerAccountTotals();
            Books::later(fn () => Posting::saleReturn($return->id));

            return $return;
        });
    }

    /** Goods whose stock never went down with this sale do not go up either */
    private static function stock(Order $order, Item $item, int $change): void
    {
        $counted = $order->stock_state !== null && $item->product_id;
        $counted && Stock::move((int) $item->product_id, $item->variant_id ? (int) $item->variant_id : null, $change, 'return', ['order_id' => $order->id]);
    }

    private static function pay(Order $order, string $method, float $amount): Payment
    {
        // cash that leaves the drawer while it is open belongs to its count
        $session = $method === 'cash' ? PosService::session((int) auth('api')->id()) : null;

        return PosService::pay($order, ['payment_through' => $method, 'amount' => $amount, 'store_amount' => $amount] + ($amount < 0 ? ['payment_status' => 'refunded'] : []), $session);
    }

    private static function status(Order $order, string $status, string $stock): void
    {
        self::$working = true;
        try {
            // the pieces were moved above, so the status must not move them a second time
            if ($order->stock_state !== null) {
                Order::whereKey($order->id)->toBase()->update(['stock_state' => $stock]);
                $order->stock_state = $stock;
                $order->syncOriginalAttribute('stock_state');
            }
            $order->update(['order_status' => $status, 'payment_status' => $status === 'returned' ? 'refunded' : (self::due($order) > 0 ? 'pending' : 'completed')]);
        } finally {
            self::$working = false;
        }
    }

    private static function refuse(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
