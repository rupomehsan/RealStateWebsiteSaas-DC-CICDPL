<?php

namespace Modules\Management\MarketingManagement\Marketing\Controller;

use App\Http\Controllers\Controller as Base;
use App\Support\Crm;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Management\ProductManagement\ProductCategory\Database\Models\Model as Category;
use Modules\Management\PromoCodeManagement\PromoCode\Database\Models\Model as Promo;
use Modules\Management\PromoCodeManagement\PromoCode\Services\PromoService;

/** Promo codes, with what each one brought in. The rules themselves are in PromoService. */
class PromoController extends Base
{
    public function index()
    {
        $used = DB::table('orders')->join('promo_codes', fn ($j) => $j->on('promo_codes.tenant_id', '=', 'orders.tenant_id')->on('promo_codes.code', '=', 'orders.promo_code_used')->on('orders.created_at', '>=', 'promo_codes.created_at'))
            ->where('orders.tenant_id', tenancy()->id())->whereNull('orders.deleted_at')->where('orders.order_status', '!=', 'cancelled')->groupBy('promo_codes.id')
            ->selectRaw("promo_codes.id, COUNT(*) as n, SUM(CASE WHEN orders.order_status = 'returned' THEN 0 ELSE orders.total_amount END) as total, SUM(CASE WHEN orders.order_status = 'returned' THEN 0 ELSE orders.discount_amount END) as given")->get()->keyBy('id');

        return entityResponse([
            'items'      => Promo::latest('id')->get()->map(fn ($p) => $this->row($p, $used[$p->id] ?? null)),
            'categories' => Category::orderBy('category_name')->get(['id', 'category_name'])->map(fn ($c) => ['id' => $c->id, 'name' => $c->category_name]),
            'today'      => Crm::today(),
        ]);
    }

    public function save(Request $request, ?int $id = null)
    {
        $promo = $id ? Promo::findOrFail($id) : new Promo(['status' => 'active', 'is_active' => 'yes']);
        $data  = $request->validate([
            'code' => ['required', 'string', 'max:50', 'regex:/^[A-Za-z0-9_-]+$/'], 'about' => 'nullable|string|max:255',
            'type' => 'required|in:percentage,fixed', 'value' => 'required|numeric|min:1|max:' . ($request->type === 'percentage' ? 100 : 1000000),
            'most' => 'nullable|numeric|min:1|max:1000000', 'from_total' => 'nullable|numeric|min:0|max:10000000',
            'uses' => 'nullable|integer|min:1|max:1000000', 'each' => 'nullable|integer|min:1|max:1000',
            'first' => 'nullable|date_format:Y-m-d', 'last' => 'nullable|date_format:Y-m-d|after_or_equal:first',
            'categories' => 'nullable|array', 'categories.*' => ['integer', tenant_exists('product_categories')],
        ], ['code.regex' => 'Use only English letters and numbers in the code, like EID10.', 'last.after_or_equal' => 'The last day cannot be before the first day.']);
        $code = strtoupper($data['code']);
        $same = Promo::withTrashed()->where('code', $code)->when($id, fn ($q) => $q->whereKeyNot($id))->first();
        if ($same) {
            throw ValidationException::withMessages(['code' => $same->trashed() ? 'This code was used before and deleted. Please choose another one.' : 'There is already a code with this name.']);
        }
        if ($id && $code !== $promo->code && PromoService::uses($promo)->exists()) {
            throw ValidationException::withMessages(['code' => 'Buyers have already used this code, so its name stays. Make a new code instead.']);
        }
        $promo->fill([
            'code' => $code, 'description' => $data['about'] ?? null, 'discount_type' => $data['type'], 'discount_value' => $data['value'],
            'maximum_discount_amount' => $data['type'] === 'percentage' ? $data['most'] ?? null : null, 'minimum_order_amount' => $data['from_total'] ?? null,
            'max_usage' => $data['uses'] ?? null, 'max_usage_per_customer' => $data['each'] ?? null,
            'valid_from'  => empty($data['first']) ? null : Crm::dayStart($data['first']),
            'valid_until' => empty($data['last']) ? null : Crm::dayStart($data['last'])->addDay()->subSecond(),
            'applicable_categories' => empty($data['categories']) ? null : json_encode(array_values(array_unique(array_map('intval', $data['categories'])))),
        ])->save();

        return entityResponse(['id' => $promo->id], $id ? 200 : 201);
    }

    public function turn(Request $request, int $id)
    {
        $on = $request->validate(['on' => 'required|boolean'])['on'];
        Promo::findOrFail($id)->update(['is_active' => $on ? 'yes' : 'no'] + ($on ? ['status' => 'active'] : []));

        return entityResponse(['id' => $id]);
    }

    /** Orders that used it keep their discount */
    public function delete(int $id)
    {
        Promo::findOrFail($id)->delete();

        return entityResponse(['id' => $id]);
    }

    private function row(Promo $p, ?object $used): array
    {
        $day = fn ($at) => $at ? Carbon::parse($at)->setTimezone('Asia/Dhaka')->toDateString() : null;
        $n   = (int) ($used->n ?? 0);

        return [
            'id' => $p->id, 'code' => $p->code, 'about' => $p->description, 'type' => $p->discount_type, 'value' => (float) $p->discount_value, 'most' => $p->maximum_discount_amount, 'from_total' => $p->minimum_order_amount ?: null,
            'uses' => $p->max_usage ?: null, 'each' => $p->max_usage_per_customer ?: null, 'first' => $day($p->valid_from), 'last' => $day($p->valid_until), 'categories' => PromoService::categories($p),
            'used' => $n, 'sales' => round((float) ($used->total ?? 0), 2), 'given' => round((float) ($used->given ?? 0), 2), 'on' => $p->is_active === 'yes' && $p->status === 'active',
            'state' => match (true) {
                $p->is_active !== 'yes' || $p->status !== 'active'  => 'off',
                $p->valid_until && now()->gt($p->valid_until)       => 'ended',
                $p->max_usage && $n >= $p->max_usage                => 'used_up',
                $p->valid_from && now()->lt($p->valid_from)         => 'waiting',
                default                                             => 'running',
            },
        ];
    }
}
