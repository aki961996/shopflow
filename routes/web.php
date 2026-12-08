<?php

use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\LearnController;
use App\Http\Controllers\Web\OrderController;
use App\Http\Controllers\Web\ShopController;
use App\Http\Middleware\TraceFlow;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/shop');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'show'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/shop', [ShopController::class, 'index'])->name('shop');
    Route::post('/shop/order', [ShopController::class, 'placeOrder'])->middleware(TraceFlow::class)->name('shop.order');

    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])->middleware(TraceFlow::class)->name('orders.cancel');

    Route::get('/learn', [LearnController::class, 'index'])->name('learn');
});
