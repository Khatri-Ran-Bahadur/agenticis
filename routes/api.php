<?php

use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Admin\NotificationAdminController;
use Illuminate\Support\Facades\Route;

// All Notification Routes must be Authenticated (via Sanctum) and Tenant-Scoped
Route::middleware(['auth:sanctum', 'tenant'])->group(function () {
    
    // Client / User Notification Endpoints (under Rate Limiter)
    Route::middleware(['rate.limit.notifications'])->group(function () {
        Route::post('/notifications', [NotificationController::class, 'store']);
    });

    // Admin Dashboard / Management Endpoints
    Route::prefix('admin')->group(function () {
        Route::get('/notifications/summary', [NotificationAdminController::class, 'summary']);
        Route::get('/notifications/recent', [NotificationAdminController::class, 'recent']);
        Route::post('/notifications/bulk-resend', [NotificationAdminController::class, 'bulkResend']);
        Route::post('/notifications/bulk-delete', [NotificationAdminController::class, 'bulkDelete']);
    });
});
