<?php

use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\LoginController;
use App\Http\Controllers\Admin\NotificationAdminController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [LoginController::class, 'login']);

Route::middleware(['auth:sanctum', 'tenant'])->group(function () {
    
    Route::middleware(['rate.limit.notifications'])->group(function () {
        Route::post('/notifications', [NotificationController::class, 'store']);
    });

    // Admin Dashboard
    Route::prefix('admin')->controller(NotificationAdminController::class)->group(function () {
        Route::get('/notifications/summary', 'summary');
        Route::get('/notifications/recent', 'recent');
        Route::post('/notifications/bulk-resend', 'bulkResend');
        Route::post('/notifications/bulk-delete', 'bulkDelete');
    });
});
