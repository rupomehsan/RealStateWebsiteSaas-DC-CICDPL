<?php

use Modules\Management\Auth\Controller\Controller;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('login', [Controller::class, 'login'])->middleware('throttle:shop-login');
    // Forgot password: see Actions/PasswordCode.php. Staff accounts are only made inside the admin panel
    Route::post('send-otp', [Controller::class, 'SendOtp'])->middleware('throttle:shop-password-code');
    Route::post('verify-otp', [Controller::class, 'VerifyOtp'])->middleware('throttle:shop-login');
    Route::post('reset-password', [Controller::class, 'ResetPassword'])->middleware('throttle:shop-login');
});


Route::prefix('v1')->middleware('auth:api')->group(function () {
    Route::get('check_user', [Controller::class, 'checkUser']);
    Route::get('auth-check', [Controller::class, 'authCheck']);
});
