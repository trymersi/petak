<?php

use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CheckController;
use App\Http\Controllers\Api\GeocodeController;
use App\Http\Controllers\Api\ListingController;
use App\Http\Controllers\Api\ParcelController;
use App\Http\Middleware\RejectBanned;
use Illuminate\Support\Facades\Route;

// Prefiks /api/v1 diatur di bootstrap/app.php.

Route::middleware('throttle:20,60')->post('/auth/otp', [AuthController::class, 'requestOtp']);
Route::middleware('throttle:30,60')->post('/auth/verify', [AuthController::class, 'verify']);

// Publik (tamu boleh): peta pencarian dan detail iklan.
Route::middleware('throttle:60,1')->group(function () {
    Route::get('/map/listings', [ListingController::class, 'map']);
    Route::get('/geocode', GeocodeController::class)->middleware('throttle:30,1');
    Route::get('/listings/{slug}', [ListingController::class, 'show'])->where('slug', '[a-z0-9-]+');
});

Route::middleware(['auth:sanctum', RejectBanned::class, 'throttle:120,1'])->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    Route::get('/parcels', [ParcelController::class, 'index']);
    Route::post('/parcels', [ParcelController::class, 'store']);
    Route::get('/parcels/{parcel}', [ParcelController::class, 'show']);
    Route::delete('/parcels/{parcel}', [ParcelController::class, 'destroy']);
    Route::post('/parcels/{parcel}/checks', [ParcelController::class, 'check']);

    Route::get('/checks/{check}', [CheckController::class, 'show']);
    Route::get('/checks/{check}/pdf', [CheckController::class, 'pdf'])->middleware('throttle:20,1');

    Route::get('/me/listings', [ListingController::class, 'mine']);
    Route::post('/listings', [ListingController::class, 'store']);
    Route::patch('/listings/{listing}', [ListingController::class, 'update']);
    Route::delete('/listings/{listing}', [ListingController::class, 'destroy']);
    Route::post('/listings/{listing}/publish', [ListingController::class, 'publish']);
    Route::post('/listings/{listing}/sold', [ListingController::class, 'markSold']);
    Route::post('/listings/{listing}/photos', [ListingController::class, 'uploadPhoto'])->middleware('throttle:30,1');
    Route::delete('/listings/{listing}/photos/{photo}', [ListingController::class, 'deletePhoto']);
    Route::post('/listings/{listing}/contact', [ListingController::class, 'contact'])->middleware('throttle:30,1');
    Route::post('/listings/{listing}/report', [ListingController::class, 'report'])->middleware('throttle:10,60');

    Route::prefix('admin')->group(function () {
        Route::get('/queue', [AdminController::class, 'queue']);
        Route::post('/listings/{listing}/approve', [AdminController::class, 'approve']);
        Route::post('/listings/{listing}/remove', [AdminController::class, 'remove']);
        Route::post('/reports/{report}', [AdminController::class, 'resolveReport']);
        Route::post('/overlaps', [AdminController::class, 'resolveOverlap']);
        Route::post('/users/{user}/status', [AdminController::class, 'setUserStatus']);
    });
});
