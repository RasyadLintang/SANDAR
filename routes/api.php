<?php

use App\Http\Controllers\Api\AddonController;
use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\MenuController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\OrderController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // Public Endpoints
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/menus', [MenuController::class, 'index']);

    // Dipanggil payment gateway (diamankan header X-Callback-Token, bukan Bearer token)
    Route::post('/payments/webhook', [OrderController::class, 'webhook']);

    // Protected Endpoints (Wajib Token Sanctum)
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);

        Route::get('/notifications', [NotificationController::class, 'index']);
        Route::post('/notifications/read', [NotificationController::class, 'markRead']);

        // Buyer & Admin
        Route::middleware('role:buyer')->group(function () {
            Route::post('/orders', [OrderController::class, 'store']);
            Route::post('/orders/{order}/payment', [OrderController::class, 'payment']);
            Route::post('/orders/{order}/simulate-payment', [OrderController::class, 'simulatePayment']);
            Route::get('/orders/me', [OrderController::class, 'myOrders']);

            // Alias lama supaya aplikasi versi sebelumnya tidak rusak
            Route::post('/orders/{order}/pay', [OrderController::class, 'payment']);
            Route::get('/orders/my', [OrderController::class, 'myOrders']);
        });

        // Seller & Admin
        Route::middleware('role:seller')->group(function () {
            Route::get('/seller/menus', [MenuController::class, 'sellerMenus']);
            Route::put('/seller/hours', [MenuController::class, 'updateHours']);
            Route::post('/menus', [MenuController::class, 'store']);
            Route::put('/menus/{menu}', [MenuController::class, 'update']);
            Route::patch('/menus/{menu}/availability', [MenuController::class, 'updateAvailability']);
            Route::delete('/menus/{menu}', [MenuController::class, 'destroy']);

            Route::post('/addons', [AddonController::class, 'store']);
            Route::put('/addons/{addon}', [AddonController::class, 'update']);
            Route::delete('/addons/{addon}', [AddonController::class, 'destroy']);

            Route::get('/seller/orders', [OrderController::class, 'sellerOrders']);
            Route::get('/seller/history', [OrderController::class, 'sellerHistory']);
            Route::patch('/orders/{order}/status', [OrderController::class, 'updateStatus']);
            Route::post('/orders/{order}/confirm-payment', [OrderController::class, 'confirmPayment']);
        });

        // Admin saja
        Route::middleware('role:admin')->prefix('admin')->group(function () {
            Route::get('/sellers', [AdminController::class, 'sellers']);
            Route::post('/sellers', [AdminController::class, 'storeSeller']);
            Route::put('/sellers/{user}', [AdminController::class, 'updateSeller']);
            Route::delete('/sellers/{user}', [AdminController::class, 'destroySeller']);
            Route::get('/reports/sales', [AdminController::class, 'salesReport']);
        });
    });
});
