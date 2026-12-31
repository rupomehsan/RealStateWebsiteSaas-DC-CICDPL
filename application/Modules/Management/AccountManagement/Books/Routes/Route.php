<?php

use Illuminate\Support\Facades\Route;
use Modules\Management\AccountManagement\Books\Controller\BooksController;
use Modules\Management\AccountManagement\Books\Controller\MoneyController;

Route::prefix('v1/books')->middleware('auth:api')->group(function () {
    Route::controller(BooksController::class)->group(function () {
        Route::get('', 'home')->middleware('permission:account-transaction-view');
        Route::get('opening', 'opening')->middleware('permission:accounts-configuration-edit');
        Route::post('opening', 'open')->middleware('permission:accounts-configuration-edit');
        Route::get('accounts', 'accounts')->middleware('permission:account-transaction-view');
        Route::post('accounts', 'addAccount')->middleware('permission:accounts-configuration-edit');
        Route::post('accounts/{id}', 'changeAccount')->whereNumber('id')->middleware('permission:accounts-configuration-edit');
        Route::post('stock', 'matchStock')->middleware('permission:accounts-configuration-edit');
        Route::get('reports/profit', 'profit')->middleware('permission:account-transaction-view');
        Route::get('reports/balance', 'balance')->middleware('permission:account-transaction-view');
        Route::get('reports/trial', 'trial')->middleware('permission:account-transaction-view');
        Route::get('reports/cashflow', 'cashFlow')->middleware('permission:account-transaction-view');
        Route::get('reports/ledger', 'ledger')->middleware('permission:account-transaction-view');
    });
    Route::controller(MoneyController::class)->group(function () {
        // someone who may only write down costs sees only costs
        Route::get('entries', 'entries')->middleware('permission:account-transaction-view|expense-view');
        Route::post('expenses', 'expense')->middleware('permission:expense-create');
        Route::post('entries', 'store')->middleware('permission:account-transaction-create');
        Route::post('entries/{id}/undo', 'undo')->whereNumber('id')->middleware('permission:account-transaction-edit');
        Route::post('journal', 'journal')->middleware('permission:accounts-configuration-edit');
        Route::post('count', 'count')->middleware('permission:account-transaction-create');
        Route::get('monthly', 'monthly')->middleware('permission:expense-view');
        Route::post('monthly', 'saveMonthly')->middleware('permission:expense-create');
        Route::post('monthly/{id}/pay', 'payMonthly')->whereNumber('id')->middleware('permission:expense-create');
        Route::post('monthly/{id}/stop', 'stopMonthly')->whereNumber('id')->middleware('permission:expense-create');
        Route::get('dues', 'dues')->middleware('permission:account-transaction-view');
        Route::post('dues', 'settle')->middleware('permission:account-transaction-create');
        Route::get('courier', 'courier')->middleware('permission:account-transaction-view');
        Route::post('courier', 'courierPaid')->middleware('permission:account-transaction-create');
    });
});
