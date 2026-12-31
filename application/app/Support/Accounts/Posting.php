<?php

namespace App\Support\Accounts;

use App\Support\Stock;
use Illuminate\Support\Carbon;
use Modules\Management\AccountManagement\Books\Database\Models\BookModel as Book;
use Modules\Management\InventoryManagement\ProductPurchaseOrder\Database\Models\Model as Purchase;
use Modules\Management\InventoryManagement\ProductPurchaseOrder\Database\Models\ProductPurchaseOrderProductModel as PurchaseLine;
use Modules\Management\InventoryManagement\ProductSupplier\Database\Models\Model as Supplier;
use Modules\Management\InventoryManagement\Stock\Database\Models\MovementModel as Movement;
use Modules\Management\OrderManagement\Order\Database\Models\Model as Order;
use Modules\Management\OrderManagement\Order\Database\Models\OrderItemModel as Item;
use Modules\Management\OrderManagement\Order\Database\Models\OrderLogModel as Log;
use Modules\Management\OrderManagement\Order\Database\Models\OrderPaymentModel as Payment;
use Modules\Management\OrderManagement\SaleReturn\Database\Models\Model as SaleReturn;
use Modules\Management\PosManagement\Pos\Database\Models\PosSessionModel as Session;
use Modules\Management\ProductManagement\Product\Database\Models\Model as Product;
use Modules\Management\ProductManagement\Product\Database\Models\VariantModel as Variant;

/**
 * What the shop does, said in the language of the books. What happened before the books were opened is part of the
 * opening amounts and is left out here.
 */
final class Posting
{
    /** A way of paying => the account the money is in */
    public static function money(?string $method): string
    {
        return in_array($method, Chart::MONEY, true) ? $method : ($method === 'card' ? 'bank' : 'cash');
    }

    /** Who still has to bring the money of an order: the buyer at the counter, or whoever delivers it */
    public static function dueAccount(Order $order): string
    {
        return $order->source === 'pos' ? 'customer_due' : 'courier_due';
    }

    /* ───────────── sales ───────────── */

    /** A sale counts from the moment it is delivered; at the counter that is at once */
    public static function order(int $id): void
    {
        $order  = Order::withTrashed()->find($id);
        $opened = Books::book()?->opened_at;
        if (!$order || !$opened) {
            return;
        }
        // a sale of before the opening is in the opening amounts already: only a change of it is ours
        $sign  = self::counts($order, $order->order_status) - self::counts($order, self::statusAt($order, $opened));
        $lines = $sign ? self::sale($order, $sign) : [];
        Books::sync("order:$id", $order->source === 'pos' ? 'pos_sale' : 'web_sale', $lines, self::deliveredAt($order), ['person' => $order->customer_name, 'memo' => $order->order_number]);
    }

    private static function sale(Order $order, int $sign): array
    {
        [$total, $shipping, $discount] = [(float) $order->total_amount, (float) $order->shipping_charge, (float) $order->discount_amount];
        $vat  = (float) $order->vat + (float) $order->tax;
        $cost = self::cost($order);

        return array_map(fn ($l) => [$l[0], $l[1], $sign * $l[2]], [
            [self::dueAccount($order), "order:$order->id", $total],
            ['discount', null, $discount],
            ['sales', null, -($total + $discount - $shipping - $vat)],
            ['delivery_income', null, -$shipping],
            ['vat', null, -$vat],
            ['cogs', null, $cost['stock'] + $cost['other']],
            ['stock', null, -$cost['stock']],
            ['capital', null, -$cost['other']],
        ]);
    }

    /** Buying price of an order; "other" = goods whose stock is not counted, so they were never in the books as stock */
    private static function cost(Order $order): array
    {
        $sum   = ['stock' => 0.0, 'other' => 0.0];
        $taken = self::taken([$order->id]);
        foreach (Item::where('order_id', $order->id)->whereNotNull('unit_cost')->get() as $item) {
            $sum[isset($taken["$item->order_id-$item->product_id-$item->variant_id"]) ? 'stock' : 'other'] += $item->quantity * (float) $item->unit_cost;
        }

        return $sum;
    }

    /** The lines that really went out of the counted stock */
    private static function taken(array $orders): array
    {
        return Movement::whereIn('order_id', $orders)->whereIn('reason', ['sale', 'pos'])->distinct()->toBase()->get(['order_id', 'product_id', 'variant_id'])
            ->mapWithKeys(fn ($m) => ["$m->order_id-$m->product_id-$m->variant_id" => true])->all();
    }

    /** A returned order of which the goods were booked back piece by piece (saleReturn) stays a sale */
    private static function counts(Order $order, ?string $status): int
    {
        return (int) ($status === 'delivered' || ($status === 'returned' && SaleReturn::where('order_id', $order->id)->whereNull('undone_at')->exists()));
    }

    /** The status an order had at that moment, or null when it did not exist yet */
    private static function statusAt(Order $order, Carbon $moment): ?string
    {
        if ($order->created_at->gte($moment)) {
            return null;
        }
        $changes = Log::where('order_id', $order->id)->where('activity_type', 'status_change');

        return (clone $changes)->where('created_at', '<', $moment)->latest('id')->value('new_status')
            ?? (clone $changes)->where('created_at', '>=', $moment)->oldest('id')->value('old_status')
            ?? $order->order_status;
    }

    private static function deliveredAt(Order $order): Carbon
    {
        return Log::where('order_id', $order->id)->where('new_status', 'delivered')->latest('id')->first()?->created_at ?? $order->created_at;
    }

    /** Money taken at the counter; a minus is money given back */
    public static function payment(int $id): void
    {
        $payment = Payment::find($id);
        $order   = $payment ? Order::withTrashed()->find($payment->order_id) : null;
        if (!$order || $payment->created_at->lt(Books::book()->opened_at)) {
            return;
        }
        Books::sync("payment:$id", $payment->amount < 0 ? 'refund' : 'customer_payment', [
            [self::money($payment->payment_through), null, $payment->amount],
            [self::dueAccount($order), "order:$order->id", -$payment->amount],
        ], $payment->created_at, ['person' => $order->customer_name, 'memo' => $order->order_number]);
    }

    public static function saleReturn(int $id): void
    {
        $return = SaleReturn::with('items')->find($id);
        $order  = $return ? Order::withTrashed()->find($return->order_id) : null;
        if (!$order || $return->created_at->lt(Books::book()->opened_at)) {
            return;
        }
        $lines = [];
        if (!$return->undone_at) {
            $lines = [['sales_returns', null, $return->amount], [self::dueAccount($order), "order:$order->id", -$return->amount]];
            $taken = self::taken([$order->id]);
            $sold  = Item::whereIn('id', $return->items->pluck('order_item_id'))->get()->keyBy('id');
            foreach ($return->items as $row) {
                $item  = $sold[$row->order_item_id] ?? null;
                $value = $item ? $row->quantity * (float) $item->unit_cost : 0;
                $into  = $row->condition !== 'good' ? 'damage' : (isset($taken["$order->id-$item?->product_id-$item?->variant_id"]) ? 'stock' : 'capital');
                array_push($lines, [$into, null, $value], ['cogs', null, -$value]);
            }
        }
        Books::sync("return:$id", 'return', $lines, $return->created_at, ['person' => $order->customer_name, 'memo' => $order->order_number]);
    }

    /** The drawer was counted at closing time and did not match */
    public static function session(int $id): void
    {
        $session = Session::find($id);
        if (!$session?->closed_at || $session->closed_at->lt(Books::book()->opened_at)) {
            return;
        }
        $over = $session->closing_cash - $session->expected_cash;
        Books::sync("session:$id", 'cash_count', [['cash', null, $over], ['cash_short', null, -$over]], $session->closed_at, ['memo' => 'POS']);
    }

    /* ───────────── goods ───────────── */

    public static function purchase(int $id): void
    {
        $purchase = Purchase::withTrashed()->find($id);
        if (!$purchase) {
            return;
        }
        $opened = Books::book()->opened_at;
        $party  = 'supplier:' . ($purchase->product_supplier_id ?: 0);
        $more   = ['person' => Supplier::withTrashed()->whereKey($purchase->product_supplier_id)->value('name'), 'memo' => $purchase->code];
        $paid   = $purchase->paid_at ? Carbon::parse($purchase->paid_at) : null;
        $here   = $purchase->received_at ? Carbon::parse($purchase->received_at) : null;

        if ($paid?->gte($opened)) {
            $amount = $purchase->order_status === 'cancelled' ? 0 : (float) $purchase->paid_amount;
            Books::sync("purchase-payment:$id", 'supplier_payment', [['supplier_due', $party, $amount], [self::money($purchase->paid_from), null, -$amount]], $paid, $more);
        }
        if ($purchase->order_status === 'received' && $here?->gte($opened)) {
            $goods = (float) PurchaseLine::where('product_purchase_order_id', $id)->selectRaw('SUM(qty * purchase_price) as total')->value('total');
            [$off, $extra] = [(float) $purchase->discount_amount, (float) $purchase->other_charge_amount];
            Books::sync("purchase:$id", 'purchase', [
                ['stock', null, $goods], ['purchase_extra', null, $extra], ['purchase_discount', null, -$off], ['supplier_due', $party, -($goods + $extra - $off)],
            ], $here, $more);
        }
    }

    /** Damaged, lost, found or counted again, and goods a new product starts with */
    public static function movement(int $id): void
    {
        $m = Movement::find($id);
        if (!$m || !in_array($m->reason, ['opening', ...Stock::BY_HAND], true) || !$m->unit_cost || $m->created_at->lt(Books::book()->opened_at)) {
            return;
        }
        $product = Product::withTrashed()->find($m->product_id);
        if (!$product || $product->is_demo) {
            return;
        }
        $value = $m->change * $m->unit_cost;
        $other = match (true) {
            $m->reason === 'damage'                      => 'damage',
            // more goods without a purchase: the owner brought them in, it is no profit
            $m->reason === 'opening', $m->reason === 'count' && $value > 0 => 'capital',
            default                                      => 'stock_loss',
        };
        Books::sync("movement:$id", 'stock_change', [['stock', null, $value], [$other, null, -$value]], $m->created_at, ['person' => $product->name, 'memo' => $m->note], true);
    }

    /** The buying price of goods in the shop was filled in or corrected by hand */
    public static function newCost(string $name, int $pieces, ?float $old, ?float $new): void
    {
        $value = $pieces * (($new ?? 0) - ($old ?? 0));
        if (abs($value) >= 0.01) {
            Books::write('stock_change', [['stock', null, $value], [$old ? 'stock_loss' : 'capital', null, -$value]], Books::today(), ['source' => 'cost', 'person' => $name, 'memo' => 'Buying price changed']);
        }
    }

    /** What the goods in the shop, and those of orders not delivered yet, have cost */
    public static function stockWorth(): float
    {
        $cost   = 'COALESCE(products.avg_cost_price, products.last_purchase_price, 0)';
        $single = Product::where('has_variant', 0)->whereRaw('COALESCE(products.is_demo, 0) = 0')->where('quantity', '>', 0)->selectRaw("SUM(quantity * $cost) as total")->value('total');
        $many   = Variant::join('products', 'products.id', '=', 'product_combinations.product_id')->whereNull('products.deleted_at')->where('products.has_variant', 1)->whereRaw('COALESCE(products.is_demo, 0) = 0')->where('product_combinations.quantity', '>', 0)
            ->selectRaw("SUM(product_combinations.quantity * COALESCE(product_combinations.cost, $cost)) as total")->value('total');
        $way = 0.0;
        Order::where('source', '!=', 'pos')->where('stock_state', 'taken')->whereIn('order_status', ['pending', 'confirmed', 'processing', 'shipped'])->select('id')->chunkById(300, function ($orders) use (&$way) {
            $taken = self::taken($orders->pluck('id')->all());
            foreach (Item::whereIn('order_id', $orders->pluck('id'))->whereNotNull('unit_cost')->get() as $i) {
                $way += isset($taken["$i->order_id-$i->product_id-$i->variant_id"]) ? $i->quantity * (float) $i->unit_cost : 0;
            }
        });

        return round((float) $single + (float) $many + $way, 2);
    }

    /* ───────────── the first day ───────────── */

    /** Opens the books, or corrects the amounts they were opened with. What the shop knows itself is not asked. */
    public static function open(array $data): Book
    {
        return \Illuminate\Support\Facades\DB::transaction(function () use ($data) {
            $book  = Book::lockForUpdate()->first() ?? Book::create([]);
            $first = !$book->opened_at;
            $known = $first ? self::knownAtOpening() : $book->opening['known'];
            if ($first) {
                $book->opened_at = now();
            }
            $book->opening = ['typed' => $data, 'known' => $known];
            $book->save();

            $lines = [...$known, ['courier_due', null, (float) ($data['courier'] ?? 0)], ['decoration', null, (float) ($data['decoration'] ?? 0)], ['loan', null, -(float) ($data['loan'] ?? 0)]];
            foreach ($data['money'] ?? [] as $account => $amount) {
                $lines[] = [$account, null, (float) $amount];
            }
            foreach ($data['suppliers'] ?? [] as $row) {
                $lines[] = ['supplier_due', 'supplier:' . $row['id'], -(float) $row['amount']];
            }
            $lines[] = ['capital', null, -round(array_sum(array_column($lines, 2)), 2)];
            Books::sync('opening', 'opening', $lines, $book->opened_at);

            return $book;
        });
    }

    /** Goods, dues of counter sales, and purchases paid but not here yet */
    public static function knownAtOpening(): array
    {
        $lines = [['stock', null, self::stockWorth()]];
        $sales = Order::where('source', 'pos')->where('order_status', 'delivered')->where('payment_status', 'pending')->get();
        foreach ($sales as $order) {
            $lines[] = ['customer_due', "order:$order->id", \App\Support\PosService::due($order)];
        }
        foreach (Purchase::where('order_status', 'pending')->where('payment_status', '!=', 'due')->get() as $p) {
            $lines[] = ['supplier_due', 'supplier:' . ($p->product_supplier_id ?: 0), (float) ($p->paid_amount ?? $p->total)];
        }

        return $lines;
    }

    /* ───────────── catching up ───────────── */

    /** Goes over what changed since then once more; what is in the books already stays as it is */
    public static function catchUp(Carbon $since): void
    {
        $since = $since->max(Books::book()->opened_at);
        $each  = function ($query, string $column, callable $post) use ($since) {
            foreach ($query->where($column, '>=', $since)->orderBy('id')->pluck('id') as $id) {
                try {
                    $post($id);
                } catch (\Throwable $e) {
                    report($e);
                }
            }
        };
        $each(Order::withTrashed(), 'updated_at', self::order(...));
        $each(Payment::query(), 'created_at', self::payment(...));
        $each(SaleReturn::query(), 'updated_at', self::saleReturn(...));
        $each(Session::query(), 'closed_at', self::session(...));
        $each(Purchase::withTrashed(), 'updated_at', self::purchase(...));
        $each(Movement::query(), 'created_at', self::movement(...));
    }
}
