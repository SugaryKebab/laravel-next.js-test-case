<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CartController;
use App\Http\Controllers\Api\ExchangeRateController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ProductController;
use Illuminate\Support\Facades\Route;

/*
|------------------------------------------------------------------
| Public auth routes (token uretimi icin)
|------------------------------------------------------------------
*/
Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login',    [AuthController::class, 'login']);
});

/*
|------------------------------------------------------------------
| Korumali rotalar — TUMU JWT zorunlu (auth:api middleware)
|------------------------------------------------------------------
*/
Route::middleware('auth:api')->group(function () {

    // Auth
    Route::prefix('auth')->group(function () {
        Route::get ('me',      [AuthController::class, 'me']);
        Route::post('logout',  [AuthController::class, 'logout']);
        Route::post('refresh', [AuthController::class, 'refresh']);
    });

    // Urunler — okuma tum giris yapmis kullanicilara, yazma sadece admin'e
    Route::get   ('products',            [ProductController::class, 'index']);
    Route::get   ('products/{product}',  [ProductController::class, 'show']);
    Route::middleware('admin')->group(function () {
        Route::post  ('products',            [ProductController::class, 'store']);
        Route::match (['put', 'patch'], 'products/{product}', [ProductController::class, 'update']);
        Route::delete('products/{product}',  [ProductController::class, 'destroy']);
    });

    // Sepet
    Route::prefix('cart')->group(function () {
        Route::get   ('/',                [CartController::class, 'show']);
        Route::post  ('items',            [CartController::class, 'addItem']);
        Route::patch ('items/{item}',     [CartController::class, 'updateItem']);
        Route::delete('items/{item}',     [CartController::class, 'removeItem']);
        Route::delete('/',                [CartController::class, 'clear']);
    });

    // Siparisler
    Route::get   ('orders',                 [OrderController::class, 'index']);
    Route::post  ('orders',                 [OrderController::class, 'store']);
    Route::get   ('orders/{order}',         [OrderController::class, 'show']);
    Route::patch ('orders/{order}/status',  [OrderController::class, 'updateStatus']);
    Route::delete('orders/{order}',         [OrderController::class, 'cancel']);

    // Doviz Kurlari
    Route::get ('exchange-rates',         [ExchangeRateController::class, 'index']);
    Route::post('exchange-rates/refresh', [ExchangeRateController::class, 'refresh']);
});
