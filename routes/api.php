<?php

use App\Http\Controllers\Api\EnvironmentVariableController;
use App\Http\Middleware\RequireAccessKey;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', RequireAccessKey::class])
    ->prefix('v1/environment-variables')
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
