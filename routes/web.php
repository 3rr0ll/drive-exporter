<?php

use App\Http\Controllers\AccessKeyController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Middleware\RequireAccessKey;
use Illuminate\Support\Facades\Route;

// Authentication routes (no middleware)
Route::get('/login', [AccessKeyController::class, 'showLogin'])->name('login');
Route::post('/login', [AccessKeyController::class, 'login'])->name('login.submit');
Route::post('/logout', [AccessKeyController::class, 'logout'])->name('logout');

// Protected routes
Route::middleware(RequireAccessKey::class)->group(function () {
    Route::get('/', fn () => redirect()->route('dashboard'));
    Route::get('/dashboard', fn () => view('pages.dashboard'))->name('dashboard');

    Route::get('/settings', fn () => view('pages.settings'))->name('settings');
    Route::get('/settings/env', fn () => redirect()->route('settings'))->name('settings.env.index');

    Route::get('/google/auth', [GoogleAuthController::class, 'redirect'])->name('google.auth');
    Route::get('/google/callback', [GoogleAuthController::class, 'callback'])->name('google.callback');
});
