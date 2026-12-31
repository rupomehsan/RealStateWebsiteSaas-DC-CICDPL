<?php

use Modules\Management\EstateManagement\PropertyType\Controller\Controller;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::prefix('property-types')->middleware('auth:api')->group(function () {
        Route::get('', [Controller::class,'index'])->middleware('permission:property-type-view');
        Route::get('{slug}', [Controller::class,'show'])->middleware('permission:property-type-details|property-type-edit');
        Route::post('store', [Controller::class,'store'])->middleware('permission:property-type-create');
        Route::post('update/{slug}', [Controller::class,'update'])->middleware('permission:property-type-edit');
        Route::post('update-status', [Controller::class,'updateStatus'])->middleware('permission:property-type-edit');
        Route::post('soft-delete', [Controller::class,'softDelete'])->middleware('permission:property-type-delete');
        Route::post('destroy/{slug}', [Controller::class,'destroy'])->middleware('permission:property-type-delete');
        Route::post('restore', [Controller::class,'restore'])->middleware('permission:property-type-delete');
        Route::post('import', [Controller::class,'import'])->middleware('permission:property-type-import');
        Route::post('bulk-action', [Controller::class, 'bulkAction'])->middleware('permission:property-type-delete');
    });
});