<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\MenuController;
use App\Http\Controllers\Api\OrderController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // Public Endpoints
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/menus', [MenuController::class, 'index']);

    // Protected Endpoints (Wajib Token Sanctum)
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);

        // Buyer & Admin
        Route::middleware('role:buyer,admin')->group(function () {
            Route::post('/orders', [OrderController::class, 'store']);
            Route::post('/orders/{order}/pay', [OrderController::class, 'pay']);
            Route::get('/orders/my', [OrderController::class, 'myOrders']);
        });

        // Seller & Admin
        Route::middleware('role:seller,admin')->group(function () {
            Route::get('/seller/menus', [MenuController::class, 'sellerMenus']);
            Route::post('/menus', [MenuController::class, 'store']);
            Route::put('/menus/{menu}', [MenuController::class, 'update']);
            Route::delete('/menus/{menu}', [MenuController::class, 'destroy']);

            Route::get('/seller/orders', [OrderController::class, 'sellerOrders']);
            Route::patch('/orders/{order}/status', [OrderController::class, 'updateStatus']);
        });
    });
});