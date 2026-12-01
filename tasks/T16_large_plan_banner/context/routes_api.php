<?php

use App\Http\Controllers\Api\AccountController;
use App\Http\Controllers\Api\BillingController;
use App\Http\Controllers\Api\CheckoutController;
use App\Http\Controllers\Api\ConsultController;
use App\Http\Controllers\Api\PetController;
use Illuminate\Support\Facades\Route;

Route::get('/packages', [BillingController::class, 'packages']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AccountController::class, 'me']);
    Route::patch('/me', [AccountController::class, 'update']);

    Route::apiResource('pets', PetController::class);
    Route::post('/checkout', [CheckoutController::class, 'store']);

    Route::middleware('paid')->group(function () {
        Route::post('/consults', [ConsultController::class, 'store']);
        Route::get('/consults/{consult}', [ConsultController::class, 'show']);
        Route::post('/consults/{consult}/messages', [ConsultController::class, 'message']);
    });
});
