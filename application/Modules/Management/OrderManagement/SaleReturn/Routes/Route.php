<?php

use Illuminate\Support\Facades\Route;
use Modules\Management\OrderManagement\SaleReturn\Controller\Controller;

Route::prefix('v1/sale-returns')->middleware('auth:api')->controller(Controller::class)->group(function () {
    Route::get('', 'index')->middleware('permission:order-return-view');
    Route::get('find', 'find')->middleware('permission:order-return-create');
    Route::get('order/{id}', 'order')->whereNumber('id')->middleware('permission:order-return-create');
    Route::post('', 'store')->middleware('permission:order-return-create');
    Route::post('{id}/undo', 'undo')->whereNumber('id')->middleware('permission:order-return-edit');
});
