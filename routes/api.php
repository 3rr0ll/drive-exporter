<?php

use App\Http\Controllers\AccessKeyController;
use App\Http\Controllers\Api\DriveController;
use App\Http\Controllers\Api\EnvironmentVariableController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Middleware\RequireAccessKey;
use Illuminate\Support\Facades\Route;

Route::middleware(['web'])->group(function (): void {
    Route::post('/login', [AccessKeyController::class, 'login'])->name('api.login');
    Route::post('/logout', [AccessKeyController::class, 'logout'])->name('api.logout');
});

Route::middleware(['web', RequireAccessKey::class])
    ->prefix('environment-variables')
    ->name('api.v1.environment-variables.')
    ->controller(EnvironmentVariableController::class)
    ->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::get('/{environmentVariable}', 'show')->name('show');
        Route::put('/{environmentVariable}', 'update')->name('update');
        Route::delete('/{environmentVariable}', 'destroy')->name('destroy');
        Route::post('/{environmentVariable}/reveal', 'reveal')->name('reveal');
    });

Route::middleware(['web', RequireAccessKey::class])->group(function (): void {
    Route::get('/google/status', [GoogleAuthController::class, 'status'])->name('api.google.status');
    Route::post('/google/disconnect', [GoogleAuthController::class, 'disconnect'])->name('api.google.disconnect');
    Route::get('/drive/categories', [DriveController::class, 'categories'])->name('api.drive.categories');
    Route::match(['get', 'post'], '/drive/search', [DriveController::class, 'search'])->name('api.drive.search');
    Route::match(['get', 'post'], '/drive/export', [DriveController::class, 'export'])->name('api.drive.export');
    Route::post('/drive/export/stream', [DriveController::class, 'exportStream'])->name('api.drive.export.stream');
});
