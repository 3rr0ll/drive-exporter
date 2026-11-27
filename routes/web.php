<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AccessKeyController;
use App\Http\Controllers\EnvVariableController;

// Authentication routes (no middleware)
Route::get('/login', [AccessKeyController::class, 'showLogin'])->name('login');
Route::post('/login', [AccessKeyController::class, 'login'])->name('login.submit');
Route::post('/logout', [AccessKeyController::class, 'logout'])->name('logout');

// Protected routes
Route::middleware(\App\Http\Middleware\RequireAccessKey::class)->group(function () {
    Route::get('/', fn () => redirect()->route('dashboard'));
    Route::get('/dashboard', fn () => view('dashboard'))->name('dashboard');

    // Settings — Environment Variables CRUD
    Route::prefix('settings')->name('settings.')->group(function () {
        Route::get('/env',              [EnvVariableController::class, 'index']  )->name('env.index');
        Route::post('/env',             [EnvVariableController::class, 'store']  )->name('env.store');
        Route::put('/env/{envVariable}',[EnvVariableController::class, 'update'] )->name('env.update');
        Route::delete('/env/{envVariable}',[EnvVariableController::class,'destroy'])->name('env.destroy');
    });
});

