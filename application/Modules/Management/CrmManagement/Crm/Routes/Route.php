<?php

use Illuminate\Support\Facades\Route;
use Modules\Management\CrmManagement\Crm\Controller\Controller;

Route::prefix('v1/crm')->middleware('auth:api')->controller(Controller::class)->group(function () {
    Route::get('customers', 'customers')->middleware('permission:customer-view');
    Route::post('customers', 'addCustomer')->middleware('permission:customer-create');
    Route::get('customers/{id}', 'customer')->whereNumber('id')->middleware('permission:customer-details|customer-edit');
    Route::post('customers/{id}', 'changeCustomer')->whereNumber('id')->middleware('permission:customer-edit');
    Route::post('customers/{id}/delete', 'deleteCustomer')->whereNumber('id')->middleware('permission:customer-delete');
    Route::post('customers/{id}/notes', 'addNote')->whereNumber('id')->middleware('permission:customer-contact-history-create');

    // on the page of an order: what this buyer did before
    Route::get('order-history/{id}', 'orderHistory')->whereNumber('id')->middleware('permission:order-details|order-edit');
    Route::get('settings', 'settings')->middleware('permission:customer-view');
    Route::post('settings', 'saveSettings')->middleware('permission:customer-edit');

    Route::get('groups', 'groups')->middleware('permission:customer-category-view');
    Route::post('groups', 'saveGroup')->middleware('permission:customer-category-create');
    Route::post('groups/{id}', 'saveGroup')->whereNumber('id')->middleware('permission:customer-category-edit');
    Route::post('groups/{id}/delete', 'deleteGroup')->whereNumber('id')->middleware('permission:customer-category-delete');

    Route::get('follow-ups', 'followUps')->middleware('permission:customer-next-contact-date-view');
    Route::post('follow-ups', 'addFollowUp')->middleware('permission:customer-next-contact-date-create');
    Route::post('follow-ups/{id}', 'changeFollowUp')->whereNumber('id')->middleware('permission:customer-next-contact-date-edit');

    Route::get('messages', 'messages')->middleware('permission:contact-request-view');
    Route::post('messages/{id}', 'changeMessage')->whereNumber('id')->middleware('permission:contact-request-edit');
    Route::post('messages/{id}/customer', 'messageToCustomer')->whereNumber('id')->middleware('permission:customer-create');
    Route::post('messages/{id}/delete', 'deleteMessage')->whereNumber('id')->middleware('permission:contact-request-delete');
});
