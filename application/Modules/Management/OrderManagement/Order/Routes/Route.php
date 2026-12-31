<?php

use Modules\Management\OrderManagement\Order\Controller\Controller;
use Modules\Management\OrderManagement\Order\Controller\CourierController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('courier', [CourierController::class, 'settings'])->middleware(['auth:api', 'permission:settings-edit|order-edit|order-details']);
    Route::prefix('courier')->middleware(['auth:api', 'permission:settings-edit'])->group(function () {
        Route::get('balance', [CourierController::class, 'balance']);
        Route::post('save', [CourierController::class, 'saveSettings']);
        Route::post('remove', [CourierController::class, 'removeSettings']);
    });

    Route::prefix('orders')->middleware('auth:api')->group(function () {
        Route::get('', [Controller::class,'index'])->middleware('permission:order-view');
        Route::get('{slug}', [Controller::class,'show'])->middleware('permission:order-details|order-edit');
        Route::post('store', [Controller::class,'store'])->middleware('permission:order-create');
        Route::post('update/{slug}', [Controller::class,'update'])->middleware('permission:order-edit');
        Route::post('{slug}/courier/send', [CourierController::class, 'send'])->middleware('permission:order-edit');
        Route::post('{slug}/courier/refresh', [CourierController::class, 'refresh'])->middleware('permission:order-edit');
        Route::post('{slug}/courier/cancel', [CourierController::class, 'cancel'])->middleware('permission:order-edit');
        Route::post('update-status', [Controller::class,'updateStatus'])->middleware('permission:order-edit');
        Route::post('soft-delete', [Controller::class,'softDelete'])->middleware('permission:order-delete');
        Route::post('destroy/{slug}', [Controller::class,'destroy'])->middleware('permission:order-delete');
        Route::post('restore', [Controller::class,'restore'])->middleware('permission:order-delete');
        Route::post('import', [Controller::class,'import'])->middleware('permission:order-import');
        Route::post('bulk-action', [Controller::class, 'bulkAction'])->middleware('permission:order-delete');
    });
});