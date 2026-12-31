<?php

namespace Modules\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Middleware\SetLocale;
use App\Support\CurrentPackage;
use App\Support\MarketingPage;
use App\Support\SiteContent;
use Inertia\Inertia;
use Modules\Management\SaaSManagement\Plan\Database\Models\Model as Plan;
use Modules\Management\SaaSManagement\PlatformReview\Database\Models\Model as Review;
use Modules\Management\SaaSManagement\Tenant\Database\Models\Model as Tenant;

class FrontendController extends Controller
{
    public function HomePage()
    {
        // Central domain (no shop): the platform's marketing homepage
        if (!tenancy()->check()) {
            // Only the platform's page: a shop chooses its language itself
            return app(SetLocale::class)->handle(request(), fn () => $this->marketingHome(), 'url');
        }

        return app(EstateController::class)->home();
    }

    /** GET /terms, /privacy, /refund, /help: whole documents, one file per language */
    public function legalPage(string $page)
    {
        $params = SiteContent::pageParams($page === 'help' ? Plan::namesWithFeature('custom_domain') : null);
        $html   = SiteContent::page($page, $params);

        return $html === null
            ? response()->view(SiteContent::pageView($page, app()->getLocale()), $params + ['page' => $page])
            : response()->view('saas.legal.custom', ['page' => $page, 'html' => $html, 'changedAt' => SiteContent::updatedAt('page.' . $page)]);
    }

    private function marketingHome()
    {
        $data        = MarketingPage::data('/');
        $domainPlans = Plan::namesWithFeature('custom_domain');

        return response()->view('saas.marketing.home', $data + [
            'domainPlans' => $domainPlans,
            // stock, accounts and CRM exist only in this package
            'fullPlans'   => ($names = Plan::namesOfPackage('pro')) ? ucfirst($names) : null,
            'faq'         => SiteContent::faq(['days' => $data['num']($data['trialDays']), 'plans' => $domainPlans]),
            // local development only: quick links to the demo shops
            'devShops'    => app()->isLocal() ? Tenant::orderBy('id')->limit(10)->get(['name', 'slug']) : collect(),
        ]);
    }

    /** GET /packages/{slug}: one package with its features, the sites running on it and customer reviews */
    public function packagePage(string $slug)
    {
        $data = MarketingPage::data('/packages/' . $slug);
        $plan = $data['plans']->firstWhere('slug', $slug) ?? abort(404);

        return response()->view('saas.marketing.package', $data + [
            'plan'    => $plan,
            'shops'   => MarketingPage::shops($plan),
            'reviews' => Review::forPlan($plan->id)->limit(30)->get(),
        ]);
    }
}
