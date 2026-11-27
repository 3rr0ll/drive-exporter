<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AccessKeyController;

// Authentication routes (no middleware)
Route::get('/login', [AccessKeyController::class, 'showLogin'])->name('login');
Route::post('/login', [AccessKeyController::class, 'login'])->name('login.submit');
Route::post('/logout', [AccessKeyController::class, 'logout'])->name('logout');

// Protected routes
Route::middleware(\App\Http\Middleware\RequireAccessKey::class)->group(function () {
    Route::get('/', function () {
        return view('welcome');
    });
});
