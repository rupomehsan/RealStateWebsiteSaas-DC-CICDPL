<?php

namespace Modules\Controllers\Frontend;

use App\Support\AdminBell;
use App\Jobs\SendOrderMail;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use App\Models\CustomerAccount;
use Modules\Management\OrderManagement\Order\Database\Models\Model as Order;
use Modules\Management\OrderManagement\Order\Database\Models\OrderItemModel;
use Modules\Management\ProductManagement\Product\Database\Models\Model as Product;
use Modules\Management\DeliveryManagement\DeliveryArea\Database\Models\Model as DeliveryArea;
use Modules\Management\MarketingManagement\Marketing\Database\Models\Lead;
use Modules\Management\PromoCodeManagement\PromoCode\Services\PromoService;
use Modules\Management\PromoCodeManagement\PromoCode\Services\PromoUsedUp;

class PublicOrderController extends Controller
{
    /**
     * Shipping charges accepted when the shop has no delivery areas configured.
     * Mirrors the storefront defaults in HomePage/Store/initial_state.ts.
     */
    private const DEFAULT_SHIPPING_CHARGES = [60, 120];

    public function placeOrder(Request $request)
    {
        $validated = $request->validate([
            'customer_name'    => 'required|string|max:255',
            'customer_phone'   => 'required|string|max:20',
            'customer_email'   => 'nullable|email|max:255',
            'delivery_address' => 'required|string',
            'delivery_area_id' => 'nullable|integer',
            'delivery_division'=> 'nullable|string|max:100',
            'delivery_district'=> 'nullable|string|max:100',
            'delivery_thana'   => 'nullable|string|max:100',
            // Client-side totals are accepted for backwards compatibility but are NOT trusted:
            // every amount below is recalculated on the server.
            'shipping_charge'  => 'required|numeric|min:0',
            'subtotal'         => 'nullable|numeric|min:0',
            'discount_amount'  => 'nullable|numeric|min:0',
            'promo_code_used'  => 'nullable|string|max:100',
            'total_amount'     => 'nullable|numeric|min:0',
            'special_notes'    => 'nullable|string',
            // Professional shops (session route only): sign the buyer up while ordering
            'create_account'   => 'nullable|boolean',
            'password'         => 'nullable|required_if:create_account,1,true|string|min:6|max:100',
            'attribution'      => 'nullable|array',
            'items'            => 'required|array|min:1',
            'items.*.product_id'   => 'required|integer',
            'items.*.product_name' => 'nullable|string',
            'items.*.quantity'     => 'required|integer|min:1|max:1000',
            'items.*.unit_price'   => 'nullable|numeric|min:0',
            'items.*.total_price'  => 'nullable|numeric|min:0',
            'items.*.selected_attributes' => 'nullable|array',
        ]);

        // ── 0) Who is ordering: a signed-in shop customer, a guest, or a guest who is signing up now ──
        $account    = $request->hasSession() ? Auth::guard('customer')->user() : null;
        $newAccount = null;
        if (!$account && $request->hasSession() && $request->boolean('create_account')) {
            $phone = CustomerAccount::normalizePhone($validated['customer_phone']);
            if (!$phone) {
                return response()->json(['status' => 'error', 'message' => __('সঠিক মোবাইল নম্বর দিন, যেমন 01712345678।')], 422);
            }
            if (CustomerAccount::phoneTaken($phone)) {
                return response()->json(['status' => 'error', 'message' => __('এই নম্বরে আগে থেকেই একটি অ্যাকাউন্ট আছে। লগইন করুন।')], 422);
            }
            if (CustomerAccount::emailTaken($validated['customer_email'] ?? null)) {
                return response()->json(['status' => 'error', 'message' => __('এই ইমেইলে আগে থেকেই একটি অ্যাকাউন্ট আছে।')], 422);
            }
            $newAccount = ['phone' => $phone];
        }

        // ── 1) Prices from the database, never from the request ────────────────
        $products = Product::query()
            ->where('status', 'active')
            ->whereIn('id', collect($validated['items'])->pluck('product_id')->unique())
            ->with('variants')
            ->get()
            ->keyBy('id');

        $lines    = [];
        $subtotal = 0.0;

        foreach ($validated['items'] as $item) {
            $product = $products->get($item['product_id']);

            if (!$product) {
                return response()->json([
                    'status'  => 'error',
                    'message' => __('একটি পণ্য আর পাওয়া যাচ্ছে না। পেজ রিফ্রেশ করে আবার চেষ্টা করুন।'),
                ], 422);
            }

            try {
                $line = \App\Support\Stock::line($product, $item['selected_attributes'] ?? null);
            } catch (\App\Support\StockShort $e) {
                return response()->json(['status' => 'error', 'message' => $e->getMessage()], 422);
            }
            $unit      = $line['unit_price'];
            $lineTotal = $unit * (int) $item['quantity'];
            $subtotal += $lineTotal;

            $lines[] = [
                'product_id'   => $product->id,
                'variant_id'   => $line['variant_id'],
                'unit_cost'    => $line['unit_cost'],
                'product_name' => $product->name,
                'quantity'     => (int) $item['quantity'],
                'unit_price'   => $unit,
                'total_price'  => $lineTotal,
                'selected_attributes' => $item['selected_attributes'] ?? null,
            ];
        }

        // ── 2) Shipping from the shop's delivery areas ───────────────────────────
        // Division / district / station chosen at checkout: the shop's own areas decide the charge
        if (!empty($validated['delivery_district']) || !empty($validated['delivery_division'])) {
            $area = DeliveryArea::match($validated['delivery_division'] ?? null, $validated['delivery_district'] ?? null, $validated['delivery_thana'] ?? null);
            if (!$area) {
                return response()->json([
                    'status'  => 'error',
                    'message' => __('এই এলাকায় আমরা এখন ডেলিভারি দিই না।'),
                ], 422);
            }
            $validated['delivery_area_id'] = $area->id;
        }
        $shipping = self::resolveShipping($validated);
        if ($shipping === null) {
            return response()->json([
                'status'  => 'error',
                'message' => __('ডেলিভারি এলাকা সঠিক নয়। আবার নির্বাচন করুন।'),
            ], 422);
        }

        // ── 3) Discount recalculated with the same rules as apply-promo ─────────
        $promoCode = $validated['promo_code_used'] ?? null;
        $buyer     = ['lines' => $lines, 'phone' => $validated['customer_phone'], 'account' => $account?->id];
        $promo     = $promoCode ? PromoService::evaluate($promoCode, $subtotal, $buyer) : null;
        if (!empty($promo['used_up'])) {
            // the price on the buyer's screen had this discount: tell them instead of charging more
            return response()->json(['status' => 'error', 'message' => $promo['message'], 'promo' => 'used_up'], 422);
        }
        $discount  = $promo['discount'] ?? 0;
        $total     = max(0, $subtotal + $shipping - $discount);

        try {
            $orderNumber = 'ORD-' . strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 8)) . '-' . date('ymd');

            $order = DB::transaction(function () use ($validated, $request, $orderNumber, $lines, $subtotal, $shipping, $discount, $promoCode, $total, $buyer, &$account, $newAccount) {
                if ($discount > 0) {
                    PromoService::lock($promoCode);
                    $again = PromoService::evaluate($promoCode, $subtotal, $buyer);
                    if (!empty($again['used_up'])) {
                        throw new PromoUsedUp($again['message']);
                    }
                }
                if ($newAccount) {
                    $account = CustomerAccount::register([
                        'name'     => $validated['customer_name'],
                        'phone'    => $newAccount['phone'],
                        'email'    => $validated['customer_email'] ?? null,
                        'password' => $validated['password'],
                        'division' => $validated['delivery_division'] ?? null,
                        'district' => $validated['delivery_district'] ?? null,
                        'thana'    => $validated['delivery_thana'] ?? null,
                        'address'  => $validated['delivery_address'],
                    ]);
                }
                $order = Order::create([
                    'order_number'     => $orderNumber,
                    'customer_account_id' => $account?->id,
                    'customer_name'    => $validated['customer_name'],
                    'customer_phone'   => $validated['customer_phone'],
                    'customer_email'   => $validated['customer_email'] ?? null,
                    'delivery_address' => $validated['delivery_address'],
                    'delivery_area_id' => $validated['delivery_area_id'] ?? null,
                    'delivery_division'=> $validated['delivery_division'] ?? null,
                    'delivery_district'=> $validated['delivery_district'] ?? null,
                    'delivery_thana'   => $validated['delivery_thana'] ?? null,
                    'subtotal'         => $subtotal,
                    'shipping_charge'  => $shipping,
                    'discount_amount'  => $discount,
                    'promo_code_used'  => $discount > 0 ? strtoupper(trim($promoCode)) : null,
                    'total_amount'     => $total,
                    'special_notes'    => $validated['special_notes'] ?? null,
                    'payment_method'   => 'cash_on_delivery',
                    'payment_status'   => 'pending',
                    'order_status'     => 'pending',
                    'source'           => 'website',
                    'ip_address'       => $request->ip(),
                    'user_agent'       => mb_substr((string) $request->userAgent(), 0, 500),
                    ...collect($validated['attribution'] ?? [])
                        ->only(\Modules\Management\MarketingManagement\Marketing\Controller\Controller::ATTR)
                        ->map(fn ($v) => is_scalar($v) ? mb_substr((string) $v, 0, 480) : null)->all(),
                    'status'           => 'active',
                ]);

                foreach ($lines as $line) {
                    OrderItemModel::create($line + ['order_id' => $order->id, 'status' => 'active']);
                }

                \App\Support\Stock::take($order);

                return $order;
            });

            $account?->refreshTotals();
            if ($newAccount && $account) {
                // the buyer who just signed up is signed in, so the order shows under My orders
                app(CustomerAccountController::class)->signIn($request, $account, true);
            }

            $this->sendOrderNotification($order);
            AdminBell::ring($order->tenant_id, AdminBell::ORDER_PLACED, $order->slug, "{$order->order_number} · {$order->customer_name} · ৳" . number_format((float) $total));
            Lead::ordered($order);
            \App\Jobs\SendFacebookPurchase::dispatch($order->id);

            return response()->json([
                'status'       => 'success',
                'message'      => __('অর্ডার সফলভাবে দেওয়া হয়েছে!'),
                'order_number' => $order->order_number,
                'total_amount' => $total,
                'account'      => (bool) $account,
            ], 201);

        } catch (PromoUsedUp $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage(), 'promo' => 'used_up'], 422);
        } catch (\App\Support\StockShort $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 422);
        } catch (\Exception $e) {
            report($e);
            return response()->json([
                'status'  => 'error',
                'message' => __('অর্ডার দেওয়া সম্ভব হয়নি। আবার চেষ্টা করুন।'),
            ], 500);
        }
    }

    protected function sendOrderNotification(Order $order)
    {
        try {
            SendOrderMail::dispatch($order->id);
        } catch (\Throwable $e) {
            Log::error('Order notification email failed: ' . $e->getMessage());
        }
    }

    public function applyPromo(Request $request)
    {
        $request->validate([
            'code'     => 'required|string',
            'subtotal' => 'required|numeric|min:0',
            'items'    => 'nullable|array|max:200',
            'items.*.product_id'  => 'required|integer',
            'items.*.total_price' => 'required|numeric|min:0',
        ]);

        // Only a preview: the order works everything out again from the database. Whether a phone number used the code
        // before is asked there too, so nobody can try out other people's numbers here.
        $result = PromoService::evaluate($request->code, (float) $request->subtotal, $request->items ? ['lines' => $request->items] : []);

        if (!$result['ok']) {
            return response()->json(['status' => 'error', 'message' => $result['message']], $result['status']);
        }

        return response()->json([
            'status'   => 'success',
            'discount' => $result['discount'],
            'code'     => $result['code'],
            'message'  => $result['message'],
        ]);
    }

    public function deliveryAreas()
    {
        try {
            return \App\Support\ShopCache::response('public-delivery-areas', fn () => response()->json([
                'status' => 'success',
                'data'   => DeliveryArea::where('status', 'active')->get(['id', 'area_name', 'delivery_charge']),
            ]));
        } catch (\Exception $e) {
            return response()->json(['status' => 'success', 'data' => []]);
        }
    }

    /**
     * Returns the server-approved shipping charge, or null when the request
     * asks for a charge the shop does not offer.
     */
    private static function resolveShipping(array $validated): ?float
    {
        $areas = DeliveryArea::where('status', 'active')->get(['id', 'delivery_charge']);

        if (!empty($validated['delivery_area_id'])) {
            $area = $areas->firstWhere('id', (int) $validated['delivery_area_id']);
            return $area ? (float) $area->delivery_charge : null;
        }

        $allowed = $areas->isNotEmpty()
            ? $areas->pluck('delivery_charge')->map(fn ($c) => (float) $c)->all()
            : self::DEFAULT_SHIPPING_CHARGES;

        $requested = (float) $validated['shipping_charge'];

        foreach ($allowed as $charge) {
            if (abs((float) $charge - $requested) < 0.01) {
                return (float) $charge;
            }
        }

        return null;
    }
}
