<?php

use Illuminate\Support\Facades\Route;
use Modules\Management\PosManagement\Pos\Controller\Controller;

Route::prefix('v1/pos')->middleware('auth:api')->controller(Controller::class)->group(function () {
    Route::middleware('permission:pos-view')->group(function () {
        Route::get('', 'start');
        Route::get('products', 'products');
        Route::get('customers', 'customers');
        Route::get('sales', 'sales');
        Route::get('sales/{id}', 'receipt')->whereNumber('id');
    });
    Route::middleware('permission:pos-create')->group(function () {
        Route::post('open', 'open');
        Route::post('close', 'close');
        Route::post('sales', 'sell');
        Route::post('sales/{id}/pay', 'payDue')->whereNumber('id');
    });
    Route::post('sales/{id}/return', 'takeBack')->whereNumber('id')->middleware('permission:pos-edit');
});
