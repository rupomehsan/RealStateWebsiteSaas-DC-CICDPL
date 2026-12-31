<?php

namespace Modules\Management\SaaSManagement\PlatformAdmin\Controller;

use App\Http\Controllers\Controller as BaseController;
use App\Http\Middleware\IdentifyTenant;
use App\Tenancy\Billing;
use App\Tenancy\ChangePlan;
use App\Tenancy\MagicLink;
use App\Tenancy\TenantData;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Modules\Management\OrderManagement\Order\Database\Models\Model as Order;
use Modules\Management\ProductManagement\Product\Database\Models\Model as Product;
use Modules\Management\SaaSManagement\Plan\Database\Models\Model as Plan;
use Modules\Management\SaaSManagement\PlatformAdmin\Database\Models\AuditLogModel as Audit;
use Modules\Management\SaaSManagement\Subscription\Database\Models\InvoiceModel as Invoice;
use Modules\Management\SaaSManagement\Subscription\Database\Models\Model as Subscription;
use Modules\Management\SaaSManagement\Tenant\Database\Models\Model as Tenant;
use Modules\Management\UserManagement\User\Database\Models\Model as User;

/** Platform admin: manage shops. Every change is written to the audit log. */
class TenantAdminController extends BaseController
{
    public function show(int $id)
    {
        $tenant = Tenant::with(['plan', 'domains', 'subscription.plan', 'subscription.nextPlan'])->findOrFail($id);

        $usage = tenancy()->runAs($tenant, fn () => [
            'products'          => Product::count(),
            'orders_total'      => Order::count(),
            'orders_this_month' => Order::where('created_at', '>=', now()->startOfMonth())->count(),
            'users'             => User::count(),
        ]);

        return entityResponse([
            'tenant'   => $tenant,
            'owner'    => ($ownerId = $tenant->ownerId()) ? tenancy()->runAs($tenant, fn () => User::find($ownerId, ['id', 'name', 'email'])) : null,
            'usage'    => $usage,
            'invoices' => Invoice::where('tenant_id', $tenant->id)->latest('id')->limit(20)->get(),
            'audit'    => Audit::with('admin:id,name')->where('tenant_id', $tenant->id)->latest('id')->limit(20)->get(),
            'shop_url' => tenant_url($tenant, '/'),
        ]);
    }

    public function suspend(Request $request, int $id)
    {
        [$tenant, $sub] = $this->load($id);
        $sub?->update(['status' => 'suspended']);
        $tenant->update(['status' => 'suspended', 'suspended_at' => now()]);
        $this->audit($request, 'tenant.suspend', $tenant, $request->only('reason'));

        return messageResponse('ওয়েবসাইট সাসপেন্ড করা হয়েছে', $tenant->fresh());
    }

    /** Show or hide the shop in the list of sites on its package page. */
    public function onSite(Request $request, int $id)
    {
        $show   = $request->validate(['show' => 'required|boolean'])['show'];
        $tenant = Tenant::findOrFail($id);
        $tenant->update(['meta' => array_merge($tenant->meta ?? [], ['hide_on_site' => !$show])]);
        $this->audit($request, 'tenant.on-site', $tenant, ['show' => (bool) $show]);

        return messageResponse('Saved', $tenant->fresh());
    }

    /** Re-open a shop. Optionally grant extra days on the current period. */
    public function activate(Request $request, int $id)
    {
        $data = $request->validate(['days' => 'nullable|integer|min:1|max:365']);
        [$tenant, $sub] = $this->load($id);

        if ($sub) {
            $end = $sub->current_period_end && $sub->current_period_end->isFuture() ? $sub->current_period_end : now();
            $sub->update([
                'status'             => 'active',
                'current_period_end' => !empty($data['days']) && !$sub->isLifetime() ? $end->copy()->addDays($data['days']) : $sub->current_period_end,
                'cancel_at'          => null,
            ]);
        }
        $tenant->update(['status' => 'active', 'suspended_at' => null]);
        $this->audit($request, 'tenant.activate', $tenant, $data);

        return messageResponse('ওয়েবসাইট চালু করা হয়েছে', $tenant->fresh());
    }

    public function extendTrial(Request $request, int $id)
    {
        $data = $request->validate(['days' => 'required|integer|min:1|max:90']);
        [$tenant, $sub] = $this->load($id);

        if (!$sub || $sub->isLifetime() || !in_array($sub->status, ['trialing', 'suspended'], true) || $sub->invoices()->where('status', 'paid')->exists()) {
            return messageResponse('শুধু ট্রায়ালে থাকা (কখনো পেমেন্ট করেনি এমন) ওয়েবসাইটের ট্রায়াল বাড়ানো যায়।', [], 422, 'error');
        }

        $from = $sub->current_period_end && $sub->current_period_end->isFuture() ? $sub->current_period_end : now();
        $end  = $from->copy()->addDays($data['days']);

        $sub->update(['status' => 'trialing', 'current_period_end' => $end]);
        $tenant->update(['status' => 'trialing', 'trial_ends_at' => $end, 'suspended_at' => null]);
        $this->audit($request, 'tenant.extend_trial', $tenant, $data);

        return messageResponse('ট্রায়াল বাড়ানো হয়েছে', $tenant->fresh());
    }

    /** Admin override: switch plan without an invoice. */
    public function changePlan(Request $request, int $id)
    {
        $data = $request->validate(['plan_id' => 'required|exists:plans,id', 'billing_cycle' => ['nullable', Rule::in(Billing::CYCLES)]]);
        [$tenant, $sub] = $this->load($id);

        $plan = Plan::findOrFail($data['plan_id']);

        if (!$sub) {
            $tenant->update(['plan_id' => $plan->id]);
            $this->audit($request, 'tenant.change_plan', $tenant, ['to' => $plan->slug]);
        } else {
            if (isset($data['billing_cycle'])) {
                Billing::setCycle($sub, $data['billing_cycle']);
                $this->audit($request, 'tenant.billing_cycle', $tenant, ['cycle' => $data['billing_cycle']]);
            }
            ChangePlan::apply($sub, $plan, 'platform', $request->user('sanctum')->id);
        }

        return messageResponse('প্ল্যান বদলানো হয়েছে', $tenant->fresh('plan'));
    }

    /**
     * One-time link into the shop owner's admin panel (for support).
     * Always on the system address: it works before the customer's own domain does,
     * and it is the same site as the platform, so the browser lets it keep its login
     * inside the platform's frame.
     */
    public function impersonate(Request $request, int $id)
    {
        $tenant = Tenant::findOrFail($id);
        if (!$ownerId = $tenant->ownerId()) {
            return messageResponse('এই ওয়েবসাইটের কোনো Owner নেই।', [], 422, 'error');
        }

        $adminId = $request->user('sanctum')->id;
        $url     = MagicLink::url($tenant, $ownerId, '/admin#/dashboard', $adminId);
        $system  = $tenant->slug . '.' . config('tenancy.base_domain');
        $url     = preg_replace('#^(https?://)[^/:]+#', '$1' . $system, $url);
        $this->audit($request, 'impersonate.link', $tenant);

        return messageResponse(__('লিংক :minutes মিনিট ও একবারের জন্য কাজ করবে', ['minutes' => MagicLink::MINUTES]), ['url' => $url]);
    }

    /** Delete a shop for good. The admin types its slug, so a slip of the mouse cannot do it. */
    public function destroy(Request $request, int $id)
    {
        $tenant = Tenant::findOrFail($id);
        $request->validate(['confirm' => ['required', Rule::in([$tenant->slug])]], ['confirm.*' => __('নিশ্চিত করতে ওয়েবসাইটের নামটি হুবহু লিখুন।')]);

        $was = $tenant->only('name', 'slug');
        TenantData::destroy($tenant);
        Audit::record($request->user('sanctum')->id, 'tenant.delete', $id, $was);

        return messageResponse('ওয়েবসাইট চিরতরে মুছে ফেলা হয়েছে');
    }

    /** @return array{0: Tenant, 1: ?Subscription} */
    private function load(int $id): array
    {
        $tenant = Tenant::findOrFail($id);
        IdentifyTenant::forgetHost($tenant->primaryDomain());

        return [$tenant, Subscription::where('tenant_id', $tenant->id)->latest('id')->first()];
    }

    private function audit(Request $request, string $action, Tenant $tenant, array $payload = []): void
    {
        Audit::record($request->user('sanctum')->id, $action, $tenant->id, $payload);
    }
}
