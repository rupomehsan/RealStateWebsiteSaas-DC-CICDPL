<?php

use Illuminate\Support\Facades\Route;
use Modules\Management\InventoryManagement\Stock\Controller\Controller;
use Modules\Management\InventoryManagement\Stock\Controller\PurchaseController;

Route::prefix('v1/inventory')->middleware('auth:api')->group(function () {
    Route::controller(Controller::class)->group(function () {
        Route::get('stock', 'stock')->middleware('permission:product-stock-view');
        Route::get('movements', 'movements')->middleware('permission:product-stock-view');
        Route::get('report', 'report')->middleware('permission:product-stock-view');
        Route::post('adjust', 'adjust')->middleware('permission:product-stock-edit');
    });
    Route::prefix('purchases')->controller(PurchaseController::class)->group(function () {
        Route::get('', 'index')->middleware('permission:product-purchase-order-view');
        Route::get('items', 'items')->middleware('permission:product-purchase-order-create|product-purchase-order-edit');
        Route::get('{id}', 'show')->whereNumber('id')->middleware('permission:product-purchase-order-view');
        Route::post('', 'store')->middleware('permission:product-purchase-order-create');
        Route::post('{id}', 'update')->whereNumber('id')->middleware('permission:product-purchase-order-edit');
        Route::post('{id}/receive', 'receive')->whereNumber('id')->middleware('permission:product-purchase-order-edit');
        Route::post('{id}/cancel', 'cancel')->whereNumber('id')->middleware('permission:product-purchase-order-edit');
    });
});
