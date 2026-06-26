<?php

use App\Http\Controllers\API\Auth\LoginController;
use App\Http\Controllers\API\Auth\LogoutController;
use App\Http\Controllers\API\Auth\RegisterController;
use App\Http\Controllers\API\Order\DestroyOrderController;
use App\Http\Controllers\API\Order\IndexOrderController;
use App\Http\Controllers\API\Order\ShowOrderController;
use App\Http\Controllers\API\Order\StoreOrderController;
use App\Http\Controllers\API\Order\UpdateOrderController;
use App\Http\Controllers\API\Payment\IndexPaymentController;
use App\Http\Controllers\API\Payment\OrderPaymentsController;
use App\Http\Controllers\API\Payment\ProcessPaymentController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::post('login',    LoginController::class);
    Route::post('register', RegisterController::class);
});

Route::middleware('auth:api')->group(function () {
    Route::post('auth/logout', LogoutController::class);
    Route::prefix('orders')->group(function () {
    Route::get('/',          IndexOrderController::class);
    Route::post('/',         StoreOrderController::class);
    Route::get('{id}',     ShowOrderController::class);
    Route::put('{id}',     UpdateOrderController::class);
    Route::delete('{id}',  DestroyOrderController::class);
    });
    Route::prefix('payments')->group(function () {
        Route::get('/',                        IndexPaymentController::class);
        Route::post('/process',                ProcessPaymentController::class);
        Route::get('/orders/{orderId}',        OrderPaymentsController::class);
    });
});
