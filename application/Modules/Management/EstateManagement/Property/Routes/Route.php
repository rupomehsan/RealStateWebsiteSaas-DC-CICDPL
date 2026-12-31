<?php

use Modules\Management\EstateManagement\Property\Controller\Controller;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::prefix('properties')->middleware('auth:api')->group(function () {
        Route::get('', [Controller::class,'index'])->middleware('permission:property-view');
        Route::get('{slug}', [Controller::class,'show'])->middleware('permission:property-details|property-edit');
        Route::post('store', [Controller::class,'store'])->middleware('permission:property-create');
        Route::post('update/{slug}', [Controller::class,'update'])->middleware('permission:property-edit');
        Route::post('update-status', [Controller::class,'updateStatus'])->middleware('permission:property-edit');
        Route::post('soft-delete', [Controller::class,'softDelete'])->middleware('permission:property-delete');
        Route::post('destroy/{slug}', [Controller::class,'destroy'])->middleware('permission:property-delete');
        Route::post('restore', [Controller::class,'restore'])->middleware('permission:property-delete');
        Route::post('import', [Controller::class,'import'])->middleware('permission:property-import');
        Route::post('bulk-action', [Controller::class, 'bulkAction'])->middleware('permission:property-delete');
    });
});