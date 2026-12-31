<?php

namespace Modules\Management\OrderManagement\SaleReturn\Controller;

use App\Http\Controllers\Controller as BaseController;
use App\Support\Accounts\Chart;
use App\Support\Pager;
use App\Support\SaleReturns;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Modules\Management\OrderManagement\Order\Database\Models\Model as Order;
use Modules\Management\OrderManagement\Order\Database\Models\OrderItemModel as Item;
use Modules\Management\OrderManagement\SaleReturn\Database\Models\Model as SaleReturn;
use Modules\Management\UserManagement\User\Database\Models\Model as User;

/** Order management → Returns & refunds */
class Controller extends BaseController
{
    public function index(Request $request)
    {
        $q    = trim((string) ($request->validate(['q' => 'nullable|string|max:100', 'page' => 'nullable|integer|min:1'])['q'] ?? ''));
        $page = SaleReturn::with('items')->when($q !== '', fn ($w) => $w->whereIn('order_id', $this->search($q)->select('id')))->latest('id')->paginate(Pager::size($request));
        $rows   = $page->getCollection();
        $orders = Order::withTrashed()->whereIn('id', $rows->pluck('order_id'))->get()->keyBy('id');
        $items  = Item::whereIn('id', $rows->flatMap->items->pluck('order_item_id'))->get()->keyBy('id');
        $people = User::whereIn('id', $rows->pluck('user_id')->filter())->pluck('name', 'id');

        return entityResponse([
            'items' => $rows->map(fn ($r) => [
                'id' => $r->id, 'time' => $r->created_at->toIso8601String(), 'order' => $orders[$r->order_id]?->order_number, 'customer' => $orders[$r->order_id]?->customer_name, 'phone' => $orders[$r->order_id]?->customer_phone,
                'goods' => $r->items->map(fn ($i) => ['name' => $this->name($items[$i->order_item_id] ?? null), 'quantity' => $i->quantity, 'damaged' => $i->condition !== 'good']),
                'amount' => $r->amount, 'method' => $r->method, 'note' => $r->note, 'undone' => (bool) $r->undone_at, 'by' => $people[$r->user_id] ?? null,
            ]),
            ...Pager::info($page),
        ]);
    }

    /** Delivered orders by number, name or phone */
    public function find(Request $request)
    {
        $q = trim($request->validate(['q' => 'required|string|min:2|max:100'])['q']);

        return entityResponse($this->search($q)->where('order_status', 'delivered')->latest('id')->limit(10)->get()
            ->map(fn ($o) => ['id' => $o->id, 'number' => $o->order_number, 'customer' => $o->customer_name, 'phone' => $o->customer_phone, 'total' => $o->total_amount, 'time' => $o->created_at->toIso8601String()]));
    }

    public function order(int $id)
    {
        $order = Order::with('order_items')->findOrFail($id);
        $back  = SaleReturns::pieces($id);

        return entityResponse([
            'id' => $order->id, 'number' => $order->order_number, 'customer' => $order->customer_name, 'phone' => $order->customer_phone, 'delivered' => $order->order_status === 'delivered',
            'total' => $order->total_amount, 'given' => SaleReturns::given($id), 'due' => SaleReturns::due($order), 'shipping' => $order->shipping_charge,
            // a discount on the whole order is shared by its goods
            'share' => $order->subtotal > 0 ? max(0, $order->total_amount - $order->shipping_charge) / $order->subtotal : 1,
            'items' => $order->order_items->map(fn ($i) => ['id' => $i->id, 'name' => $this->name($i), 'price' => $i->unit_price, 'left' => $i->quantity - ($back[$i->id] ?? 0), 'quantity' => $i->quantity]),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'order_id'          => ['required', 'integer', tenant_exists('orders')],
            'items'             => 'nullable|array|max:400',
            'items.*.id'        => 'required|integer',
            'items.*.quantity'  => 'required|integer|min:0|max:100000',
            'items.*.condition' => 'nullable|in:good,damaged',
            'amount'            => 'nullable|numeric|min:0|max:9999999999',
            'method'            => ['required', Rule::in([...Chart::MONEY, 'due'])],
            'note'              => 'nullable|string|max:500',
        ]);

        return entityResponse(['id' => SaleReturns::make($data)->id], 201);
    }

    public function undo(int $id)
    {
        return entityResponse(['id' => SaleReturns::undo(SaleReturn::findOrFail($id))->id]);
    }

    private function search(string $q)
    {
        $like = '%' . addcslashes($q, '%_\\') . '%';

        return Order::query()->where(fn ($w) => $w->where('order_number', 'like', $like)->orWhere('customer_phone', 'like', $like)->orWhere('customer_name', 'like', $like));
    }

    private function name(?Item $item): string
    {
        $options = $item && is_array($item->selected_attributes) ? implode(' / ', array_filter($item->selected_attributes, 'is_scalar')) : '';

        return ($item->product_name ?? '—') . ($options ? " ($options)" : '');
    }
}
