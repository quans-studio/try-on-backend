<?php

use App\Http\Controllers\Web\OrderController;
use Illuminate\Support\Facades\Route;

Route::get('/orders', [OrderController::class, 'index'])->name('web.orders.index');
Route::post('/orders/unlock', [OrderController::class, 'unlock'])->name('web.orders.unlock');
