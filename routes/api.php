<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\Driver\DashboardController;
use App\Http\Controllers\Api\Driver\OrderController;

Route::get('/driver/home', [DashboardController::class, 'home']);
Route::post('/register-driver', [AuthController::class, 'registerDriver']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/driver/orders', [OrderController::class, 'index']);
    Route::get('/driver/orders/{orderId}', [OrderController::class, 'show']);
    Route::get('/driver/orders/{orderId}/navigation', [OrderController::class, 'navigation']);
    Route::post('/driver/orders/{orderId}/chat', [OrderController::class, 'sendChat']);
    Route::post('/driver/orders/{orderId}/note', [OrderController::class, 'saveNote']);
    Route::post('/driver/orders/{orderId}/report', [OrderController::class, 'report']);
    Route::patch('/driver/orders/{orderId}/status', [OrderController::class, 'updateStatus']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/verify-otp', [AuthController::class, 'verifyOtp']);
    Route::get('/driver/home', [DashboardController::class, 'home']);
    Route::post('/driver/complete-profile', [AuthController::class, 'completeProfile']);
    Route::post('/driver/upload-ktp', [AuthController::class, 'uploadKtp']);
    Route::post('/driver/upload-face', [AuthController::class, 'uploadFace']);
    Route::post('/driver/bank-detail', [AuthController::class, 'bankDetail']);

    Route::post('/logout', [AuthController::class, 'logout']);
});