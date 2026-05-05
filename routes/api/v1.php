<?php

use App\Http\Controllers\Api\V1\Orders\OrderController;
use Illuminate\Support\Facades\Route;

Route::post('orders', [OrderController::class, 'store'])
    ->middleware('throttle:orders-store')
    ->name('orders.store');

Route::apiResource('orders', OrderController::class)->only(['index', 'show', 'destroy']);
