<?php

use App\Http\Controllers\Api\InventoryController;
use App\Http\Controllers\Api\ReservationController;
use App\Http\Controllers\Api\ShipmentController;
use App\Http\Controllers\Api\WebhookController;
use Illuminate\Support\Facades\Route;
use App\Http\Middleware\IdempotencyMiddleware;

Route::prefix('inventory')->group(function () {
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
    Route::middleware(IdempotencyMiddleware::class)->group(function () {
        Route::post('/', [ReservationController::class, 'store']);
    });
    Route::post('/{uuid}/release', [ReservationController::class, 'release']);
});

Route::prefix('shipments')->group(function () {
    Route::middleware(IdempotencyMiddleware::class)->group(function () {
        Route::post('/', [ShipmentController::class, 'store']);
    });
    Route::post('/{uuid}/process', [ShipmentController::class, 'process']);
});

Route::prefix('webhooks')->group(function () {
    Route::post('/delivery', [WebhookController::class, 'delivery']);
});
