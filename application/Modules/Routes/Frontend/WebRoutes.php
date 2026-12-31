<?php

use Illuminate\Support\Facades\Route;
use Modules\Controllers\Frontend\Auth\AuthController;
use Modules\Controllers\Frontend\EstateController;
use Modules\Controllers\Frontend\FrontendController;
use Modules\Management\SaaSManagement\Signup\Controller\Controller as SignupController;
use Modules\Management\SaaSManagement\Tenant\Controller\MagicLoginController;
use Modules\Management\SaaSManagement\Tenant\Controller\TlsCheckController;
use Modules\Management\SaaSManagement\Subscription\Controller\PaymentController;

/*
|--------------------------------------------------------------------------
| SaaS: signup (central domain) and one-time login links (shop domain)
|--------------------------------------------------------------------------
*/
Route::get('/signup', [SignupController::class, 'page'])->middleware(['central', 'locale:url'])->name('saas.signup');
foreach (['terms', 'privacy', 'refund', 'help'] as $page) {
    Route::get('/' . $page, [FrontendController::class, 'legalPage'])->defaults('page', $page)->middleware(['central', 'locale:url'])->name('saas.' . $page);
}
Route::get('/packages/{slug}', [FrontendController::class, 'packagePage'])->where('slug', '[A-Za-z0-9_-]+')->middleware(['central', 'locale:url'])->name('saas.package');
Route::get('/saas/magic-login/{user}', MagicLoginController::class)
    ->whereNumber('user')
    ->middleware(['signed:relative', 'throttle:saas-magic-login'])
    ->name('saas.magic-login');

// Merchant's browser returns from the payment gateway (gateway POSTs a form: CSRF exempt)
Route::match(['get', 'post'], '/saas/payment-return/{gateway}/{result}', [PaymentController::class, 'browserReturn'])
    ->whereAlpha('gateway')->whereIn('result', PaymentController::RESULTS)
    ->name('saas.payment-return');

// Uptime monitor
Route::get('/health', \Modules\Management\SaaSManagement\PlatformAdmin\Controller\HealthController::class)->name('saas.health');

// Caddy on-demand TLS "ask" endpoint (answers local requests only)
Route::get('/internal/tls-check', TlsCheckController::class)->name('saas.tls-check');

/*
|--------------------------------------------------------------------------
| Authentication Routes
|--------------------------------------------------------------------------
*/

Route::get('/',[FrontendController::class,"HomePage"])->name('home');

/*
|--------------------------------------------------------------------------
| A customer's real estate website (Pages/Themes/Estate)
|--------------------------------------------------------------------------
*/
Route::controller(EstateController::class)->middleware('storefront:estate')->group(function () {
    Route::get('/properties', 'properties')->name('estate.properties');
    Route::get('/properties/{slug}', 'property')->name('estate.property');
    Route::get('/projects', 'projects')->name('estate.projects');
    Route::get('/projects/{slug}', 'project')->name('estate.project');
    Route::get('/agents', 'agents')->name('estate.agents');
    Route::get('/blog', 'blog')->name('shop.blog');
    Route::get('/blog/{slug}', 'post')->name('shop.post');
    Route::get('/page/faq', 'faq')->name('shop.faq');
    Route::get('/page/{name}', 'infoPage')->whereIn('name', EstateController::INFO_PAGES)->name('shop.info');
    Route::get('/page/{slug}', 'customPage')->name('shop.page');    // Website Management -> Custom Page
    Route::get('/contact', 'contact')->name('shop.contact');
    Route::post('/inquiry', 'sendInquiry')->middleware(['locale', 'throttle:5,1'])->name('estate.inquiry');
});

Route::get('/login', [AuthController::class, 'LoginPage'])->name('LoginPage');
Route::get('/forgot-password', [AuthController::class, 'ForgotPassword'])->name('ForgotPassword');
