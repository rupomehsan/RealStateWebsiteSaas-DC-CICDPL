<?php

namespace Modules\Management\SaaSManagement\Signup\Controller;

use App\Http\Controllers\Controller as BaseController;
use App\Support\MarketingPage;
use App\Support\SiteContent;
use App\Tenancy\Billing;
use App\Tenancy\DomainVerifier;
use App\Tenancy\MagicLink;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Modules\Mail\OTPSendMail;
use Modules\Management\SaaSManagement\Plan\Database\Models\Model as Plan;
use Modules\Management\SaaSManagement\Tenant\Actions\RegisterTenant;

/**
 * Self-service signup on the central domain:
 *   plans → check slug → e-mail OTP → register (shop is provisioned) → magic login
 */
class Controller extends BaseController
{
    public const OTP_MINUTES = 15;

    /** GET /signup — the form, inside the marketing site's header and footer */
    public function page()
    {
        $plans = self::publicPlans();

        return view('saas.marketing.signup', MarketingPage::data('/signup') + ['signup' => [
            'plans'      => $plans,
            'freeMonths' => Plan::freeMonths($plans),
            'texts'      => SiteContent::signupTexts(),
            'baseDomain' => config('tenancy.base_domain'),
        ]]);
    }

    /** GET /api/saas/plans */
    public function plans()
    {
        return entityResponse(self::publicPlans());
    }

    /** GET /api/saas/check-slug?slug= */
    public function checkSlug(Request $request)
    {
        $slug    = strtolower(trim((string) $request->query('slug')));
        $problem = RegisterTenant::slugProblem($slug);

        return entityResponse([
            'slug'      => $slug,
            'available' => $problem === null,
            'message'   => $problem ? __($problem) : __('নামটি পাওয়া যাচ্ছে ✓'),
            'url'       => $slug . '.' . config('tenancy.base_domain'),
        ]);
    }

    /** GET /api/saas/check-domain?domain= : the customer's own domain, typed in any form (https://www.shop.com/x) */
    public function checkDomain(Request $request)
    {
        $domain  = DomainVerifier::normalise((string) $request->query('domain'));
        $problem = DomainVerifier::problem($domain);

        return entityResponse([
            'domain'    => $domain,
            'available' => $problem === null,
            'message'   => $problem ? __($problem) : __('ডোমেইনটি যোগ করা যাবে ✓'),
        ]);
    }

    /** POST /api/saas/signup/send-otp {email} */
    public function sendOtp(Request $request)
    {
        $data = $request->validate(['email' => 'required|email|max:150']);
        $otp  = (string) random_int(100000, 999999);

        DB::table('otp_codes')->whereNull('tenant_id')->where('email', $data['email'])->delete();
        DB::table('otp_codes')->insert([
            'tenant_id'     => null,                       // central signup OTP
            'email'         => $data['email'],
            'otp'           => $otp,
            'type'          => null,
            'validate_till' => now()->addMinutes(self::OTP_MINUTES),
            'created_at'    => now(),
            'updated_at'    => now(),
        ]);

        try {
            Mail::to($data['email'])->send(new OTPSendMail($otp, platform: true));
        } catch (\Throwable $e) {
            report($e);
            if (!app()->isLocal()) {
                return messageResponse(__('ইমেইল পাঠানো যায়নি। কিছুক্ষণ পরে আবার চেষ্টা করুন।'), [], 503, 'error');
            }
        }

        // Local development has no real mailbox: show the code
        return messageResponse(__('আপনার ইমেইলে ৬ অঙ্কের কোড পাঠানো হয়েছে।'), app()->isLocal() ? ['otp' => $otp] : []);
    }

    /** POST /api/saas/signup */
    public function register(Request $request)
    {
        $request->merge(['domain' => DomainVerifier::normalise((string) $request->input('domain')) ?: null]);

        $data = $request->validate([
            'shop_name'     => 'required|string|max:150',
            'slug'          => ['required', 'string', function ($attr, $value, $fail) {
                if ($problem = RegisterTenant::slugProblem($value)) {
                    $fail(__($problem));
                }
            }],
            // Optional: the shop opens on {slug}.{base} at once, the own domain follows after its DNS records
            'domain'        => ['nullable', 'string', function ($attr, $value, $fail) use ($request) {
                if ($problem = DomainVerifier::problem($value)) {
                    $fail(__($problem));
                } elseif (!Plan::where('slug', (string) $request->input('plan'))->first()?->limit('custom_domain')) {
                    $fail(__('এই প্ল্যানে নিজের ডোমেইন নেই।'));
                }
            }],
            'owner_name'    => 'required|string|max:30',
            'email'         => 'required|email|max:50',        // users.email is varchar(50)
            'phone'         => 'required|string|max:20',
            'password'      => 'required|string|min:8|confirmed',
            'plan'          => ['required', Rule::exists('plans', 'slug')->where('is_active', true)],
            'billing_cycle' => ['nullable', Rule::in(Billing::CYCLES), function ($attr, $value, $fail) use ($request) {
                if (!Plan::where('slug', (string) $request->input('plan'))->first()?->sells($value)) {
                    $fail(__('এই প্ল্যানে আজীবনের দাম নেই।'));
                }
            }],
            'otp'           => 'required|digits:6',
            'accept_terms'  => 'accepted',
        ]);

        $otpRow = DB::table('otp_codes')
            ->whereNull('tenant_id')
            ->where('email', $data['email'])
            ->where('otp', $data['otp'])
            ->where('validate_till', '>=', now())
            ->first();

        if (!$otpRow) {
            return response()->json(['status' => 'error', 'message' => __('কোডটি ভুল বা মেয়াদোত্তীর্ণ।'), 'errors' => ['otp' => [__('কোডটি ভুল বা মেয়াদোত্তীর্ণ।')]]], 422);
        }

        ['tenant' => $tenant, 'owner' => $owner] = RegisterTenant::execute(['own_domain' => $data['domain'] ?? null] + $data);

        DB::table('otp_codes')->where('id', $otpRow->id)->delete();

        // The queue fills the shop within a second or two: let the owner arrive in a finished one
        for ($i = 0; $i < 20 && $tenant->refresh()->status === 'pending'; $i++) {
            usleep(250_000);
        }

        return messageResponse(__('ওয়েবসাইট তৈরি হয়েছে!'), [
            'slug'     => $tenant->slug,
            'shop_url' => tenant_url($tenant, '/'),
            'redirect' => MagicLink::url($tenant, $owner->id, '/admin#/dashboard'),
        ], 201);
    }

    private static function publicPlans()
    {
        return Plan::active()->orderBy('sort_order')
            ->get(['id', 'name', 'slug', 'package', 'price_monthly', 'price_yearly', 'price_lifetime', 'trial_days', 'limits', 'tagline', 'highlights', 'is_featured']);
    }
}
