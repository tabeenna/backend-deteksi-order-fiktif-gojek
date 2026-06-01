<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\Driver\DashboardController;
use App\Http\Controllers\Api\Driver\OrderController;
use App\Http\Controllers\Api\Superadmin\DashboardController as SuperAdminDashboardController;
use App\Http\Controllers\Api\Superadmin\OrderController as SuperAdminOrderController;
use App\Http\Controllers\Api\Superadmin\DriverController as SuperAdminDriverController;
use App\Http\Controllers\Api\Superadmin\SecurityController as SuperAdminSecurityController;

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
// ── Superadmin routes (auth + superadmin role required) ──────────────────
Route::middleware(['auth:sanctum', 'role:superadmin'])->prefix('superadmin')->group(function () {
    Route::get('/dashboard',      [SuperAdminDashboardController::class, 'index']);
    Route::get('/dashboard/stats',[SuperAdminDashboardController::class, 'stats']);
    Route::get('/fraud-alerts',   [SuperAdminDashboardController::class, 'fraudAlerts']);
    Route::get('/audit-logs',     [SuperAdminDashboardController::class, 'auditLogs']);

    // Orders
    Route::get('/orders',         [SuperAdminOrderController::class, 'index']);
    Route::get('/orders/stats',   [SuperAdminOrderController::class, 'stats']);
    Route::get('/orders/{id}',    [SuperAdminOrderController::class, 'show']);
    Route::patch('/orders/{id}/action', [SuperAdminOrderController::class, 'updateAction']);

    // Drivers
    Route::get('/drivers',                    [SuperAdminDriverController::class, 'index']);
    Route::get('/drivers/stats',              [SuperAdminDriverController::class, 'stats']);
    Route::get('/drivers/{id}',               [SuperAdminDriverController::class, 'show']);
    Route::patch('/drivers/{id}/status',      [SuperAdminDriverController::class, 'updateStatus']);

    // Security Settings
    Route::get('/security-settings',              [SuperAdminSecurityController::class, 'index']);
    Route::post('/security-settings',             [SuperAdminSecurityController::class, 'update']);
    Route::post('/security-settings/reset',       [SuperAdminSecurityController::class, 'reset']);
    Route::post('/security-settings/preview-score', [SuperAdminSecurityController::class, 'previewScore']);
});
