<?php

use App\Http\Controllers\Api\AccountController;
use App\Http\Controllers\Api\BillingController;
use App\Http\Controllers\Api\CheckoutController;
use App\Http\Controllers\Api\GuestCouponController;
use Illuminate\Support\Facades\Route;

Route::get('/packages', [BillingController::class, 'packages']);
Route::get('/coupons/{code}/preview', [GuestCouponController::class, 'show']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AccountController::class, 'me']);
    Route::post('/checkout', [CheckoutController::class, 'store']);
});
