<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CheckController;
use App\Http\Controllers\Api\ParcelController;
use Illuminate\Support\Facades\Route;

// Prefiks /api/v1 diatur di bootstrap/app.php.

Route::middleware('throttle:20,60')->post('/auth/otp', [AuthController::class, 'requestOtp']);
Route::middleware('throttle:30,60')->post('/auth/verify', [AuthController::class, 'verify']);

Route::middleware(['auth:sanctum', 'throttle:120,1'])->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    Route::get('/parcels', [ParcelController::class, 'index']);
    Route::post('/parcels', [ParcelController::class, 'store']);
    Route::get('/parcels/{parcel}', [ParcelController::class, 'show']);
    Route::delete('/parcels/{parcel}', [ParcelController::class, 'destroy']);
    Route::post('/parcels/{parcel}/checks', [ParcelController::class, 'check']);

    Route::get('/checks/{check}', [CheckController::class, 'show']);
});
