<?php

namespace Modules\Management\MarketingManagement\Marketing\Controller;

use App\Http\Controllers\Controller as Base;
use App\Support\Crm;
use App\Support\Pager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Management\CrmManagement\CustomerNextContactDate\Database\Models\Model as FollowUp;
use Modules\Management\CustomerManagement\Customer\Database\Models\Model as Customer;
use Modules\Management\MarketingManagement\Marketing\Database\Models\Lead;
use Modules\Management\OrderManagement\Order\Database\Models\Model as Order;

/** Visitors who wrote their number at the checkout and left. Status: new, followed (a call is planned), dropped, converted (ordered) */
class UnfinishedController extends Base
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            abort_unless(Crm::on(), 403, 'This feature is not included in your package.');

            return $next($request);
        });
    }

    public function index(Request $request)
    {
        $data = $request->validate(['tab' => 'nullable|in:new,followed,converted,dropped', 'page' => 'nullable|integer|min:1']);
        $tab  = $data['tab'] ?? 'new';
        $page = $this->tab($tab)->latest('id')->paginate(Pager::size($request));
        $rows = $page->getCollection();
        $orders    = Order::whereIn('id', $rows->pluck('order_id')->filter())->get(['id', 'slug', 'order_number', 'total_amount'])->keyBy('id');
        $customers = Customer::whereIn('phone_key', $rows->map(fn ($l) => Crm::phoneKey($l->phone))->filter()->unique())->orderBy('id')->pluck('id', 'phone_key');

        return entityResponse([
            'items' => $rows->map(fn ($l) => [
                'id' => $l->id, 'name' => $l->name, 'phone' => $l->phone, 'products' => $l->product_name, 'from' => $l->attribution['utm_source'] ?? null, 'time' => $l->created_at?->toIso8601String(),
                'customer_id' => $customers[Crm::phoneKey($l->phone)] ?? null,
                'order' => ($o = $orders[$l->order_id] ?? null) ? ['slug' => $o->slug, 'number' => $o->order_number, 'total' => $o->total_amount] : null,
            ]),
            ...Pager::info($page), 'today' => Crm::today(),
            'counts' => ['new' => $this->tab('new')->count(), 'followed' => $this->tab('followed')->count()],
        ]);
    }

    /** follow: a day to call, shown on the Follow-ups page of the CRM; drop: not needed; back: into the list again */
    public function change(Request $request, int $id)
    {
        $data = $request->validate(['action' => 'required|in:follow,drop,back', 'next_date' => 'required_if:action,follow|nullable|date_format:Y-m-d|after_or_equal:' . Crm::today(), 'why' => 'nullable|string|max:500']);
        DB::transaction(function () use ($data, $id) {
            $lead = Lead::where('status', '!=', 'converted')->lockForUpdate()->findOrFail($id);
            FollowUp::where('contact_status', 'pending')->where('source', "lead:$id")->delete();
            if ($data['action'] === 'follow') {
                $key = Crm::phoneKey($lead->phone);
                if (!$key) {
                    throw ValidationException::withMessages(['phone' => 'This is not a usable phone number.']);
                }
                $customer = Crm::find($key) ?? Customer::create(['name' => $lead->name, 'phone_number' => $key, 'status' => 'active']);
                FollowUp::create(['customer_id' => $customer->id, 'employee_id' => auth()->id(), 'next_date' => $data['next_date'], 'note' => $data['why'] ?? null, 'source' => "lead:$id",
                    'contact_status' => 'pending', 'reminded_at' => $data['next_date'] <= Crm::today() ? now() : null, 'status' => 'active']);
            }
            $lead->update(['status' => ['follow' => 'followed', 'drop' => 'dropped', 'back' => 'new'][$data['action']]]);
        });

        return entityResponse(['id' => $id]);
    }

    private function tab(string $tab)
    {
        $wait = Lead::WAIT_MINUTES;

        return match ($tab) {
            // everybody who orders is a lead for a moment; only those who came back later count here
            'converted' => Lead::where('status', 'converted')->whereExists(fn ($q) => $q->selectRaw('1')->from('orders')->whereColumn('orders.id', 'marketing_leads.order_id')->whereRaw("orders.created_at > DATE_ADD(marketing_leads.created_at, INTERVAL $wait MINUTE)")),
            'new'       => Lead::where('status', 'new')->where('created_at', '<=', now()->subMinutes($wait))
                ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('orders')->whereColumn('orders.tenant_id', 'marketing_leads.tenant_id')->whereColumn('orders.customer_phone', 'marketing_leads.phone')->whereColumn('orders.created_at', '>=', 'marketing_leads.created_at')),
            default     => Lead::where('status', $tab),
        };
    }
}
