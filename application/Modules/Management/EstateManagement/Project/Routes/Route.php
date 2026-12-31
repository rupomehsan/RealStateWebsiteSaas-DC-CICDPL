<?php

use Modules\Management\EstateManagement\Project\Controller\Controller;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::prefix('projects')->middleware('auth:api')->group(function () {
        Route::get('', [Controller::class,'index'])->middleware('permission:project-view');
        Route::get('{slug}', [Controller::class,'show'])->middleware('permission:project-details|project-edit');
        Route::post('store', [Controller::class,'store'])->middleware('permission:project-create');
        Route::post('update/{slug}', [Controller::class,'update'])->middleware('permission:project-edit');
        Route::post('update-status', [Controller::class,'updateStatus'])->middleware('permission:project-edit');
        Route::post('soft-delete', [Controller::class,'softDelete'])->middleware('permission:project-delete');
        Route::post('destroy/{slug}', [Controller::class,'destroy'])->middleware('permission:project-delete');
        Route::post('restore', [Controller::class,'restore'])->middleware('permission:project-delete');
        Route::post('import', [Controller::class,'import'])->middleware('permission:project-import');
        Route::post('bulk-action', [Controller::class, 'bulkAction'])->middleware('permission:project-delete');
    });
});