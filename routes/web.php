<?php

use App\Http\Controllers\FileController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\SessionDownloadController;
use App\Http\Controllers\StatusController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', [SessionController::class, 'create'])->name('home');

Route::get('/dashboard', fn () => Inertia::render('Dashboard'))->middleware('auth')->name('dashboard');
Route::get('/history', [SessionController::class, 'index'])->name('history');
Route::post('/sessions', [SessionController::class, 'store'])->name('sessions.store');
Route::get('/sessions/{id}', [SessionController::class, 'show'])->name('sessions.show');
Route::post('/sessions/{id}/files', [FileController::class, 'store'])->name('files.store');
Route::get('/sessions/{id}/status', [StatusController::class, 'show'])->name('sessions.status');
Route::get('/sessions/{id}/download-all', SessionDownloadController::class)->name('sessions.download-all');

Route::delete('/files/{id}', [FileController::class, 'destroy'])->name('files.destroy');
Route::post('/files/{id}/retry', [FileController::class, 'retry'])->name('files.retry');
Route::get('/files/{id}/download', [FileController::class, 'download'])->name('files.download');
Route::get('/files/{id}/original', [FileController::class, 'original'])->name('files.original');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
