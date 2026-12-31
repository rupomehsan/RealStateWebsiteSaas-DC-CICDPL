<?php

use Illuminate\Support\Facades\Route;
use Modules\Management\AccountManagement\ProfitPlan\Controller\Controller;

Route::prefix('v1/profit-plan')->middleware('auth:api')->controller(Controller::class)->group(function () {
    Route::get('', 'show')->middleware('permission:expense-view');
    Route::post('', 'save')->middleware('permission:expense-create');
    Route::get('from-books', 'fromBooks')->middleware('permission:account-transaction-view');
    Route::get('from-shop', 'fromShop')->middleware('permission:product-stock-view');
});
