<?php

use App\Services\GoogleDrive\GoogleDriveService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('drive:sync', function (GoogleDriveService $driveService) {
    if (! $driveService->isAuthenticated()) {
        $this->warn('Google Drive is not connected. Skipping sync.');

        return;
    }

    $driveService->sync();
    $this->info('Google Drive index synced successfully.');
})->purpose('Sync Google Drive file index using incremental changes');

Schedule::command('drive:sync')
    ->everyFiveMinutes()
    ->withoutOverlapping();
