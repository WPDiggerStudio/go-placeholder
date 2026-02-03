<?php

use App\Http\Controllers\WpApiController;
use App\Http\Middleware\VerifyWpSignature;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// WP API Routes
Route::post('/sites/register', [WpApiController::class, 'register']);

// Protected by Signature
Route::middleware(VerifyWpSignature::class)->group(function () {
    Route::post('/sites/optimize', [WpApiController::class, 'optimize']);
    Route::get('/sites/assets/{id}', [WpApiController::class, 'show']);
    Route::post('/sites/heartbeat', [WpApiController::class, 'heartbeat']);
});

// Public Download (signed via query param)
Route::get('/sites/assets/{id}/download', [WpApiController::class, 'download'])->name('api.assets.download');
