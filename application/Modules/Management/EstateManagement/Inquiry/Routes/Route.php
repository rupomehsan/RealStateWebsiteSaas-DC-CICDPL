<?php

use Modules\Management\EstateManagement\Inquiry\Controller\Controller;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::prefix('inquiries')->middleware('auth:api')->group(function () {
        Route::get('', [Controller::class,'index'])->middleware('permission:inquiry-view');
        Route::get('{slug}', [Controller::class,'show'])->middleware('permission:inquiry-details|inquiry-edit');
        Route::post('store', [Controller::class,'store'])->middleware('permission:inquiry-create');
        Route::post('update/{slug}', [Controller::class,'update'])->middleware('permission:inquiry-edit');
        Route::post('update-status', [Controller::class,'updateStatus'])->middleware('permission:inquiry-edit');
        Route::post('soft-delete', [Controller::class,'softDelete'])->middleware('permission:inquiry-delete');
        Route::post('destroy/{slug}', [Controller::class,'destroy'])->middleware('permission:inquiry-delete');
        Route::post('restore', [Controller::class,'restore'])->middleware('permission:inquiry-delete');
        Route::post('import', [Controller::class,'import'])->middleware('permission:inquiry-import');
        Route::post('bulk-action', [Controller::class, 'bulkAction'])->middleware('permission:inquiry-delete');
    });
});