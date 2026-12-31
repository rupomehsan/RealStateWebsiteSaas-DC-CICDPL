<?php

namespace App\Support;

use Modules\Management\SaaSManagement\Plan\Database\Models\Model as Plan;
use Modules\Management\SaaSManagement\Tenant\Database\Models\Model as Tenant;

/** What the platform's marketing pages (home, package pages) share. */
class MarketingPage
{
    /** Shops shown on a package page; the count above the list is always the full number. */
    private const SHOP_LIMIT = 300;

    public static function data(string $path): array
    {
        $isEn      = app()->getLocale() === 'en';
        $num       = fn ($n) => $isEn ? (string) $n : bangla_digits($n);       // Bangla digits on the Bangla page
        $plans     = Plan::active()->orderBy('sort_order')->get();
        $trialDays = (int) ($plans->max('trial_days') ?: config('tenancy.trial_days'));

        // package => demo shop link, only for demo shops that are open
        $open  = Tenant::with('plan')->whereIn('slug', config('tenancy.demo_shops'))->whereIn('status', ['trialing', 'active', 'past_due'])->get()->keyBy('slug');
        $demos = collect(config('tenancy.demo_shops'))->filter(fn ($slug) => $open->has($slug))->map(fn ($slug) => tenant_url($open[$slug], '/'));

        return [
            'isEn'       => $isEn,
            'home'       => $path === '/' ? '' : '/',                          // before "#pricing" and the like
            'pagePath'   => $path,
            'appName'    => SiteContent::name(),
            'fullName'   => SiteContent::fullName(),
            'contact'    => SiteContent::contact(),
            'plans'      => $plans,
            'trialDays'  => $trialDays,
            'freeMonths' => Plan::freeMonths($plans),
            'sameTrial'  => $plans->pluck('trial_days')->unique()->count() === 1 && $trialDays > 0,
            'demos'      => $demos,
            'demoUrl'    => $demos['medium'] ?? $demos->first(),
            'signupUrl'  => central_url('/signup'),
            'baseDomain' => config('tenancy.base_domain'),
            'ic'         => self::icon(...),
            'num'        => $num,
            'money'      => fn ($v) => $num(number_format((float) $v)),
        ];
    }

    /**
     * Every open shop on a plan, trials too, paid ones first. Shops the platform owner has hidden are left out
     * (platform admin → shop → Package page). Demo shops are not customers: the page shows the demo separately.
     *
     * @return array{count: int, list: \Illuminate\Support\Collection}
     */
    public static function shops(Plan $plan): array
    {
        $query = Tenant::where('plan_id', $plan->id)->whereIn('status', ['active', 'past_due', 'trialing'])
            ->whereNotIn('slug', config('tenancy.demo_shops'))
            ->where(fn ($q) => $q->whereNull('meta->hide_on_site')->orWhere('meta->hide_on_site', false));

        $request = request();
        $port    = in_array((int) $request->getPort(), [80, 443], true) ? '' : ':' . $request->getPort();
        $list    = (clone $query)->with('domains')->orderByRaw("status = 'trialing'")->latest('id')->limit(self::SHOP_LIMIT)->get()->map(function ($shop) use ($plan, $request, $port) {
            $own  = $shop->domains->first(fn ($d) => $d->is_primary && $d->verified_at);
            $host = $own && $plan->limit('custom_domain') ? $own->domain : $shop->slug . '.' . config('tenancy.base_domain');

            return ['name' => $shop->name, 'host' => $host, 'url' => $request->getScheme() . '://' . $host . $port . '/', 'own' => !str_ends_with($host, '.' . config('tenancy.base_domain'))];
        });

        return ['count' => $query->count(), 'list' => $list];
    }

    public static function icon(string $name, int $size = 22): string
    {
        return '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . self::ICONS[$name] . '</svg>';
    }

    private const ICONS = [
        'bolt'    => '<path d="M13 2 3 14h9l-1 8 10-12h-9l1-8z"/>',
        'layout'  => '<rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M9 21V9"/>',
        'building'=> '<rect x="4" y="2" width="16" height="20" rx="2"/><path d="M9 22v-4h6v4M8 6h.01M12 6h.01M16 6h.01M8 10h.01M12 10h.01M16 10h.01M8 14h.01M12 14h.01M16 14h.01"/>',
        'home'    => '<path d="m3 10 9-7 9 7v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M9 22v-9h6v9"/>',
        'pin'     => '<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0z"/><circle cx="12" cy="10" r="3"/>',
        'calendar'=> '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
        'mail'    => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/>',
        'cart'    => '<circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.7 13.4a2 2 0 0 0 2 1.6h9.7a2 2 0 0 0 2-1.6L23 6H6"/>',
        'truck'   => '<path d="M1 3h15v13H1zM16 8h4l3 3v5h-7V8z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/>',
        'tag'     => '<path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L2 12V2h10l8.6 8.6a2 2 0 0 1 0 2.8z"/><circle cx="7" cy="7" r="1.5"/>',
        'chart'   => '<path d="M3 3v18h18"/><path d="m19 9-5 5-4-4-3 3"/>',
        'globe'   => '<circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>',
        'users'   => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8"/>',
        'star'    => '<path d="m12 2 3.1 6.3 6.9 1-5 4.9 1.2 6.8L12 17.8 5.8 21l1.2-6.8-5-4.9 6.9-1z"/>',
        'search'  => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
        'phone'   => '<rect x="5" y="2" width="14" height="20" rx="2"/><path d="M12 18h.01"/>',
        'shield'  => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
        'lock'    => '<rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        'download'=> '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3"/>',
        'check'   => '<path d="M20 6 9 17l-5-5"/>',
        'x'       => '<path d="M18 6 6 18M6 6l12 12"/>',
        'card'    => '<rect x="1" y="4" width="22" height="16" rx="2"/><path d="M1 10h22"/>',
        'store'   => '<path d="M3 9 4.5 3h15L21 9M3 9v11h18V9M3 9h18M9 20v-6h6v6"/>',
        'megaphone'=> '<path d="M3 11v2a1 1 0 0 0 1 1h2l5 4V6L6 10H4a1 1 0 0 0-1 1zM15.5 8.5a5 5 0 0 1 0 7M18.4 5.6a9 9 0 0 1 0 12.8"/>',
        'box'     => '<path d="M21 16V8a2 2 0 0 0-1-1.7l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.7l7 4a2 2 0 0 0 2 0l7-4a2 2 0 0 0 1-1.7z"/><path d="M3.3 7 12 12l8.7-5M12 22V12"/>',
        'briefcase'=> '<rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/>',
    ];
}
