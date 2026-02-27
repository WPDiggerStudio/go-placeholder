<?php

use App\Http\Controllers\WpApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('sites')->middleware('throttle:30,1')->group(function () {
    Route::post('/register', [WpApiController::class, 'register']);
    Route::get('/heartbeat', [WpApiController::class, 'heartbeat']);

    Route::middleware('wp.auth')->group(function () {
        Route::post('/optimize', [WpApiController::class, 'optimize']);
        Route::get('/assets/{id}', [WpApiController::class, 'show']);
    });
});

Route::get('/assets/{id}/download', [WpApiController::class, 'download'])->name('api.assets.download');
