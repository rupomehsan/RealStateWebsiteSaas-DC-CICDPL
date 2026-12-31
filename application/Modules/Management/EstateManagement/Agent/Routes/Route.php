<?php

use Modules\Management\EstateManagement\Agent\Controller\Controller;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::prefix('agents')->middleware('auth:api')->group(function () {
        Route::get('', [Controller::class,'index'])->middleware('permission:agent-view');
        Route::get('{slug}', [Controller::class,'show'])->middleware('permission:agent-details|agent-edit');
        Route::post('store', [Controller::class,'store'])->middleware('permission:agent-create');
        Route::post('update/{slug}', [Controller::class,'update'])->middleware('permission:agent-edit');
        Route::post('update-status', [Controller::class,'updateStatus'])->middleware('permission:agent-edit');
        Route::post('soft-delete', [Controller::class,'softDelete'])->middleware('permission:agent-delete');
        Route::post('destroy/{slug}', [Controller::class,'destroy'])->middleware('permission:agent-delete');
        Route::post('restore', [Controller::class,'restore'])->middleware('permission:agent-delete');
        Route::post('import', [Controller::class,'import'])->middleware('permission:agent-import');
        Route::post('bulk-action', [Controller::class, 'bulkAction'])->middleware('permission:agent-delete');
    });
});