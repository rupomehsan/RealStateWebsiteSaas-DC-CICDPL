<?php

use App\Support\SiteContent;
use Illuminate\Support\Facades\Route;
use Modules\Management\SaaSManagement\PlatformAdmin\Controller\BulkController;
use Modules\Management\SaaSManagement\PlatformAdmin\Controller\Controller;
use Modules\Management\SaaSManagement\PlatformAdmin\Controller\InvoiceAdminController;
use Modules\Management\SaaSManagement\PlatformAdmin\Controller\MetricsController;
use Modules\Management\SaaSManagement\PlatformAdmin\Controller\NotificationController;
use Modules\Management\SaaSManagement\PlatformAdmin\Controller\PlanAdminController;
use Modules\Management\SaaSManagement\PlatformAdmin\Controller\ReviewAdminController;
use Modules\Management\SaaSManagement\PlatformAdmin\Controller\SettingsController;
use Modules\Management\SaaSManagement\PlatformAdmin\Controller\SiteContentController;
use Modules\Management\SaaSManagement\PlatformAdmin\Controller\TenantAdminController;
use Modules\Management\SaaSManagement\PlatformAdmin\Controller\TenantCreateController;

/*
|--------------------------------------------------------------------------
| Platform admin API — only on the main domain (tenancy.platform_domain)
|--------------------------------------------------------------------------
| Shop domains never match these routes, so they 404 there.
*/

Route::domain(config('tenancy.platform_domain'))->prefix('platform')->group(function () {
    Route::post('login', [Controller::class, 'login'])->middleware('throttle:platform-login');

    Route::middleware('platform')->group(function () {
        Route::post('logout', [Controller::class, 'logout']);
        Route::get('me', [Controller::class, 'me']);

        Route::get('notifications', [NotificationController::class, 'index']);
        Route::post('notifications/read', [NotificationController::class, 'read']);
        Route::post('notifications/auth', [NotificationController::class, 'auth']);

        Route::get('metrics', [MetricsController::class, 'index']);
        Route::get('audit-logs', [MetricsController::class, 'auditLogs']);

        Route::post('tenants/bulk', [BulkController::class, 'tenants']);
        Route::post('plans/bulk', [BulkController::class, 'plans']);
        Route::post('invoices/bulk', [BulkController::class, 'invoices']);

        Route::get('demo-shops', [Controller::class, 'demoShops']);
        Route::get('tenants', [Controller::class, 'tenants']);
        Route::post('tenants', [TenantCreateController::class, 'store']);
        Route::get('tenants/{id}/domains', [TenantCreateController::class, 'domains'])->whereNumber('id');
        Route::post('tenants/{id}/domains', [TenantCreateController::class, 'storeDomain'])->whereNumber('id');
        Route::post('tenants/{id}/domains/{domainId}/primary', [TenantCreateController::class, 'primaryDomain'])->whereNumber(['id', 'domainId']);
        Route::delete('tenants/{id}/domains/{domainId}', [TenantCreateController::class, 'destroyDomain'])->whereNumber(['id', 'domainId']);
        Route::get('tenants/{id}', [TenantAdminController::class, 'show'])->whereNumber('id');
        Route::delete('tenants/{id}', [TenantAdminController::class, 'destroy'])->whereNumber('id');
        Route::post('tenants/{id}/suspend', [TenantAdminController::class, 'suspend'])->whereNumber('id');
        Route::post('tenants/{id}/activate', [TenantAdminController::class, 'activate'])->whereNumber('id');
        Route::post('tenants/{id}/extend-trial', [TenantAdminController::class, 'extendTrial'])->whereNumber('id');
        Route::post('tenants/{id}/on-site', [TenantAdminController::class, 'onSite'])->whereNumber('id');
        Route::post('tenants/{id}/plan', [TenantAdminController::class, 'changePlan'])->whereNumber('id');
        Route::post('tenants/{id}/impersonate', [TenantAdminController::class, 'impersonate'])->whereNumber('id');

        Route::get('plans', [PlanAdminController::class, 'index']);
        Route::get('plans/{id}', [PlanAdminController::class, 'show'])->whereNumber('id');
        Route::post('plans', [PlanAdminController::class, 'store']);
        Route::put('plans/{id}', [PlanAdminController::class, 'update'])->whereNumber('id');

        Route::get('reviews', [ReviewAdminController::class, 'index']);
        Route::get('reviews/{id}', [ReviewAdminController::class, 'show'])->whereNumber('id');
        Route::post('reviews', [ReviewAdminController::class, 'store']);
        Route::put('reviews/{id}', [ReviewAdminController::class, 'update'])->whereNumber('id');
        Route::delete('reviews/{id}', [ReviewAdminController::class, 'destroy'])->whereNumber('id');

        Route::get('site', [SiteContentController::class, 'index']);
        Route::put('site/brand', [SiteContentController::class, 'brand']);
        Route::put('site/texts', [SiteContentController::class, 'texts']);
        Route::put('site/faq', [SiteContentController::class, 'faq']);
        Route::put('site/pages/{page}', [SiteContentController::class, 'page'])->whereIn('page', SiteContent::PAGES);

        Route::get('settings', [SettingsController::class, 'index']);
        Route::put('settings/mail', [SettingsController::class, 'mail']);
        Route::post('settings/mail/test', [SettingsController::class, 'testMail'])->middleware('throttle:10,1');
        Route::put('settings/security', [SettingsController::class, 'security'])->middleware('throttle:10,1');
        Route::put('settings/payment', [SettingsController::class, 'payment']);
        Route::put('settings/email', [SettingsController::class, 'email']);
        Route::get('settings/email/preview', [SettingsController::class, 'emailPreview']);

        Route::get('invoices', [InvoiceAdminController::class, 'index']);
        Route::post('invoices/{id}/mark-paid', [InvoiceAdminController::class, 'markPaid'])->whereNumber('id');
        Route::post('invoices/{id}/void', [InvoiceAdminController::class, 'void'])->whereNumber('id');
    });
});
