<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\Driver\DashboardController;
use App\Http\Controllers\Api\Driver\OrderController;
use App\Http\Controllers\Api\Driver\EarningsController;
use App\Http\Controllers\Api\Driver\AccountController;
use App\Http\Controllers\Api\DriverHistoryController;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
| Route yang bisa diakses sebelum login.
*/

Route::post('/register-driver', [AuthController::class, 'registerDriver']);
Route::post('/login', [AuthController::class, 'login']);

/*
|--------------------------------------------------------------------------
| Protected Driver Routes
|--------------------------------------------------------------------------
| Route yang butuh login/token driver.
*/

Route::middleware('auth:sanctum')->group(function () {
    /*
    |--------------------------------------------------------------------------
    | Auth / User
    |--------------------------------------------------------------------------
    */

    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/driver/logout', [AccountController::class, 'logout']);

    /*
    |--------------------------------------------------------------------------
    | Registration Flow
    |--------------------------------------------------------------------------
    */

    Route::post('/verify-otp', [AuthController::class, 'verifyOtp']);
    Route::post('/driver/complete-profile', [AuthController::class, 'completeProfile']);
    Route::post('/driver/upload-ktp', [AuthController::class, 'uploadKtp']);
    Route::post('/driver/upload-face', [AuthController::class, 'uploadFace']);
    Route::post('/driver/bank-detail', [AuthController::class, 'bankDetail']);

    /*
    |--------------------------------------------------------------------------
    | Driver Home / Dashboard
    |--------------------------------------------------------------------------
    */

    Route::get('/driver/home', [DashboardController::class, 'home']);

    /*
    |--------------------------------------------------------------------------
    | Driver Orders
    |--------------------------------------------------------------------------
    */

    Route::get('/driver/orders', [OrderController::class, 'index']);
    Route::get('/driver/orders/{orderId}', [OrderController::class, 'show']);
    Route::get('/driver/orders/{orderId}/navigation', [OrderController::class, 'navigation']);
    Route::post('/driver/orders/{orderId}/chat', [OrderController::class, 'sendChat']);
    Route::post('/driver/orders/{orderId}/note', [OrderController::class, 'saveNote']);
    Route::post('/driver/orders/{orderId}/report', [OrderController::class, 'report']);
    Route::patch('/driver/orders/{orderId}/status', [OrderController::class, 'updateStatus']);

    /*
    |--------------------------------------------------------------------------
    | Driver History
    |--------------------------------------------------------------------------
    */

    Route::get('/driver/history', [DriverHistoryController::class, 'index']);
    Route::get('/driver/history/{id}', [DriverHistoryController::class, 'show']);

    /*
    |--------------------------------------------------------------------------
    | Driver Earnings
    |--------------------------------------------------------------------------
    */

    Route::get('/driver/earnings', [EarningsController::class, 'index']);

    /*
    |--------------------------------------------------------------------------
    | Driver Account
    |--------------------------------------------------------------------------
    */

    Route::get('/driver/account', [AccountController::class, 'show']);
    Route::put('/driver/account/profile', [AccountController::class, 'updateProfile']);
    Route::put('/driver/account/vehicle', [AccountController::class, 'updateVehicle']);
    Route::put('/driver/account/bank', [AccountController::class, 'updateBank']);
});