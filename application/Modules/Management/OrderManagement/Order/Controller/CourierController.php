<?php

namespace Modules\Management\OrderManagement\Order\Controller;

use App\Http\Controllers\Controller as BaseController;
use App\Support\Steadfast;
use Illuminate\Http\Request;
use Modules\Management\OrderManagement\Order\Database\Models\Model as Order;

/** How an order travels: with Steadfast, or delivered by the shop itself. */
class CourierController extends BaseController
{
    public function settings()
    {
        return entityResponse(['ready' => Steadfast::ready(), 'hint' => Steadfast::hint()]);
    }

    /** Keys are saved only after Steadfast accepted them. */
    public function saveSettings(Request $request)
    {
        $keys = $request->validate(['api_key' => 'required|string|max:200', 'secret_key' => 'required|string|max:200']);

        return $this->attempt(function () use ($keys) {
            $balance = Steadfast::balance(trim($keys['api_key']), trim($keys['secret_key']));
            Steadfast::saveKeys(trim($keys['api_key']), trim($keys['secret_key']));

            return ['ready' => true, 'hint' => Steadfast::hint(), 'balance' => $balance];
        });
    }

    public function removeSettings()
    {
        Steadfast::saveKeys(null, null);

        return entityResponse(['ready' => false, 'hint' => null]);
    }

    public function balance()
    {
        return $this->attempt(fn () => ['balance' => Steadfast::balance()]);
    }

    public function send(Request $request, string $slug)
    {
        $data  = $request->validate([
            'courier' => 'required|in:steadfast,self',
            'cod'     => 'required_if:courier,steadfast|nullable|numeric|min:0|max:9999999',
            'note'    => 'nullable|string|max:400',
            'person'  => 'nullable|string|max:150',
        ]);
        $order = Order::where('slug', $slug)->firstOrFail();
        if (in_array($order->order_status, ['delivered', 'cancelled', 'returned'], true)) {
            return messageResponse('এই অর্ডার আর পাঠানো যাবে না, এটা শেষ হয়ে গেছে।', [], 422, 'error');
        }

        // one click wins: a second one (or another tab) must not book the same parcel twice
        if (!Order::whereKey($order->id)->whereNull('courier')->update(['courier' => $data['courier'], 'courier_sent_at' => now()])) {
            return messageResponse('এই অর্ডার আগেই পাঠানো হয়েছে।', [], 409, 'error');
        }

        return $this->attempt(function () use ($order, $data) {
            try {
                $parcel = $data['courier'] === 'steadfast' ? Steadfast::book($order, (float) $data['cod'], $data['note'] ?? null) : null;
            } catch (\Throwable $e) {
                Order::whereKey($order->id)->update(['courier' => null, 'courier_sent_at' => null]);
                throw $e;
            }

            $order->refresh()->update([
                'courier_consignment_id' => $parcel['consignment_id'] ?? null,
                'courier_tracking_code'  => $parcel['tracking_code'] ?? null,
                'courier_status'         => $parcel ? ($parcel['status'] ?? 'in_review') : null,
                'courier_cod'            => $parcel ? $data['cod'] : null,
                'courier_person'         => $parcel ? null : ($data['person'] ?? null),
                'order_status'           => 'shipped',
            ]);

            return $order;
        });
    }

    public function refresh(string $slug)
    {
        $order = Order::where('slug', $slug)->where('courier', 'steadfast')->whereNotNull('courier_consignment_id')->firstOrFail();

        return $this->attempt(function () use ($order) {
            Steadfast::refresh($order);

            return $order;
        });
    }

    /** Undo here only. A parcel booked at Steadfast must be cancelled in their panel too. */
    public function cancel(string $slug)
    {
        $order = Order::where('slug', $slug)->whereNotNull('courier')->firstOrFail();
        $order->update(array_fill_keys(['courier', 'courier_consignment_id', 'courier_tracking_code', 'courier_status', 'courier_cod', 'courier_person', 'courier_sent_at', 'courier_checked_at'], null)
            + ($order->order_status === 'shipped' ? ['order_status' => 'processing'] : []));

        return entityResponse($order);
    }

    private function attempt(callable $work)
    {
        try {
            return entityResponse($work());
        } catch (\DomainException $e) {
            return messageResponse($e->getMessage(), [], 422, 'error');
        }
    }
}
