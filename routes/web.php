<?php

use App\Http\Controllers\AccessKeyController;
use App\Http\Controllers\GoogleAuthController;
use Illuminate\Support\Facades\Route;

// Authentication routes (no middleware)
Route::get('/login', [AccessKeyController::class, 'showLogin'])->name('login');
Route::post('/login', [AccessKeyController::class, 'login'])->name('login.submit');
Route::post('/logout', [AccessKeyController::class, 'logout'])->name('logout');

// Google OAuth browser flow
Route::get('/google/auth', [GoogleAuthController::class, 'redirect'])->name('google.auth');
Route::get('/google/callback', [GoogleAuthController::class, 'callback'])->name('google.callback');

// Protected web routes
Route::middleware(\App\Http\Middleware\RequireAccessKey::class)->group(function () {
    Route::get('/', function () {
        return view('welcome');
    });
});
