<?php

use Illuminate\Support\Facades\Route;
use Modules\Management\MarketingManagement\Marketing\Controller\Controller;
use Modules\Management\MarketingManagement\Marketing\Controller\PromoController;
use Modules\Management\MarketingManagement\Marketing\Controller\UnfinishedController;

Route::prefix('v1/marketing')->middleware(['auth:api', 'permission:settings-edit'])->group(function () {
    Route::get('settings', [Controller::class, 'show']);
    Route::post('settings', [Controller::class, 'save']);
    Route::get('report', [Controller::class, 'report']);
    Route::get('leads', [Controller::class, 'leads']);
    Route::post('leads/{id}/delete', [Controller::class, 'deleteLead']);
});

Route::prefix('v1/marketing/promos')->middleware('auth:api')->controller(PromoController::class)->group(function () {
    Route::get('/', 'index')->middleware('permission:promo-code-view');
    Route::post('/', 'save')->middleware('permission:promo-code-create');
    Route::post('{id}', 'save')->whereNumber('id')->middleware('permission:promo-code-edit');
    Route::post('{id}/turn', 'turn')->whereNumber('id')->middleware('permission:promo-code-edit');
    Route::post('{id}/delete', 'delete')->whereNumber('id')->middleware('permission:promo-code-delete');
});

Route::prefix('v1/marketing/unfinished')->middleware('auth:api')->controller(UnfinishedController::class)->group(function () {
    Route::get('/', 'index')->middleware('permission:customer-view');
    Route::post('{id}', 'change')->whereNumber('id')->middleware('permission:customer-next-contact-date-create');
});
