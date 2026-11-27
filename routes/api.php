<?php

use App\Http\Controllers\AccessKeyController;
use App\Http\Controllers\DriveController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Middleware\RequireAccessKey;
use Illuminate\Support\Facades\Route;

Route::post('/access-key', [AccessKeyController::class, 'verify'])->name('api.access-key.verify');

Route::middleware(RequireAccessKey::class)->group(function () {
    Route::get('/google/status', [GoogleAuthController::class, 'status'])->name('api.google.status');
    Route::post('/google/disconnect', [GoogleAuthController::class, 'disconnect'])->name('api.google.disconnect');
    Route::match(['get', 'post'], '/drive/search', [DriveController::class, 'search'])->name('api.drive.search');
});
