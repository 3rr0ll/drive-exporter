<?php

use App\Http\Controllers\AccessKeyController;
use App\Http\Controllers\DriveConnectionController;
use App\Http\Controllers\EnvVariableController;
use App\Http\Middleware\RequireAccessKey;
use Illuminate\Support\Facades\Route;

// Authentication routes (no middleware)
Route::get('/login', [AccessKeyController::class, 'showLogin'])->name('login');
Route::post('/login', [AccessKeyController::class, 'login'])->name('login.submit');
Route::post('/logout', [AccessKeyController::class, 'logout'])->name('logout');

// Protected routes
Route::middleware(RequireAccessKey::class)->group(function () {
    Route::get('/', fn () => redirect()->route('dashboard'));
    Route::get('/dashboard', fn () => view('dashboard'))->name('dashboard');

    // Settings — Environment Variables CRUD
    Route::prefix('settings')->name('settings.')->group(function () {
        Route::get('/drive', [DriveConnectionController::class, 'index'])->name('drive.index');
        Route::put('/drive', [DriveConnectionController::class, 'update'])->name('drive.update');
        Route::post('/drive/test', [DriveConnectionController::class, 'test'])->name('drive.test');

        Route::get('/env', [EnvVariableController::class, 'index'])->name('env.index');
        Route::post('/env', [EnvVariableController::class, 'store'])->name('env.store');
        Route::put('/env/{envVariable}', [EnvVariableController::class, 'update'])->name('env.update');
        Route::delete('/env/{envVariable}', [EnvVariableController::class, 'destroy'])->name('env.destroy');
    });
});
