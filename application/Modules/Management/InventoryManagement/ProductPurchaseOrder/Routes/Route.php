<?php

use Modules\Management\InventoryManagement\ProductPurchaseOrder\Controller\Controller;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::prefix('product-purchase-orders')->middleware('auth:api')->group(function () {
        Route::get('', [Controller::class,'index'])->middleware('permission:product-purchase-order-view');
        Route::get('{slug}', [Controller::class,'show'])->middleware('permission:product-purchase-order-details|product-purchase-order-edit');
    });
});