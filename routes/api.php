<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\ReportController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
| All routes here are stateless and API-first
| Tenant is resolved via X-Tenant-ID middleware
*/

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::apiResource('products', ProductController::class);

    Route::apiResource('orders', OrderController::class)
        ->only(['index', 'store']);

    Route::post('orders/{orderId}/cancel', [OrderController::class, 'cancel']);

    Route::get('/reports/daily-sales', [ReportController::class, 'dailySales']);
    Route::get('/reports/top-products', [ReportController::class, 'topSellingProducts']);
    Route::get('/reports/low-stock', [ReportController::class, 'lowStock']);
});
