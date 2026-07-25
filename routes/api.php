<?php

use App\Http\Controllers\Api\InventoryController;
use App\Http\Controllers\Api\ReservationController;
use Illuminate\Support\Facades\Route;
use App\Http\Middleware\IdempotencyMiddleware;

Route::prefix('inventory')->group(function () {

    // POST routes — تحتاج X-Idempotency-Key
    Route::middleware(IdempotencyMiddleware::class)->group(function () {
        Route::post('/add-stock', [InventoryController::class, 'addStock']);
        Route::post('/transfer', [InventoryController::class, 'transfer']);
    });
    Route::get('/products', [InventoryController::class, 'products']);
    Route::get('/warehouses', [InventoryController::class, 'warehouses']);
    Route::get('/product/{productId}', [InventoryController::class, 'byProduct']);
    Route::get('/warehouse/{warehouseId}', [InventoryController::class, 'byWarehouse']);
});

Route::prefix('reservations')->group(function () {
    // POST — تحتاج idempotency
    Route::middleware(IdempotencyMiddleware::class)->group(function () {
        Route::post('/', [ReservationController::class, 'store']);
    });

    // POST release — مش محتاجة idempotency (الـ UUID + status check كفاية)
    Route::post('/{uuid}/release', [ReservationController::class, 'release']);
});
