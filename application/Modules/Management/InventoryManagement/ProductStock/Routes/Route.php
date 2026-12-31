<?php

use Modules\Management\InventoryManagement\ProductStock\Controller\Controller;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::prefix('product-stocks')->middleware('auth:api')->group(function () {
        Route::get('', [Controller::class,'index'])->middleware('permission:product-stock-view');
        Route::get('{slug}', [Controller::class,'show'])->middleware('permission:product-stock-details|product-stock-edit');
    });
});