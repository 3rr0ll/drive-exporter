<?php

namespace Database\Seeders;

use App\Models\EnvVariable;
use Illuminate\Database\Seeder;

class EnvironmentVariableSeeder extends Seeder
{
    public function run(): void
    {
        $variables = [
            // ── Auth ────────────────────────────────────────────────────
            [
                'key'          => 'ACCESS_KEY',
                'value'        => env('ACCESS_KEY'),
                'type'         => 'auth',
                'environments' => 'all',
                'note'         => 'Master access key for the login page',
                'is_secret'    => true,
                'is_required'  => true,
            ],

            // ── Google API ───────────────────────────────────────────────
            [
                'key'          => 'GOOGLE_CLIENT_ID',
                'value'        => env('GOOGLE_CLIENT_ID'),
                'type'         => 'google_api',
                'environments' => 'all',
                'note'         => 'Google OAuth 2.0 Client ID',
                'is_secret'    => false,
                'is_required'  => true,
            ],
            [
                'key'          => 'GOOGLE_CLIENT_SECRET',
                'value'        => env('GOOGLE_CLIENT_SECRET'),
                'type'         => 'google_api',
                'environments' => 'all',
                'note'         => 'Google OAuth 2.0 Client Secret',
                'is_secret'    => true,
                'is_required'  => true,
            ],
            [
                'key'          => 'GOOGLE_REDIRECT_URI',
                'value'        => env('GOOGLE_REDIRECT_URI', env('APP_URL') . '/auth/google/callback'),
                'type'         => 'google_api',
                'environments' => 'all',
                'note'         => 'Authorized redirect URI registered in Google Console',
                'is_secret'    => false,
                'is_required'  => true,
            ],
            [
                'key'          => 'GOOGLE_DRIVE_FOLDER_ID',
                'value'        => env('GOOGLE_DRIVE_FOLDER_ID'),
                'type'         => 'google_api',
                'environments' => 'all',
                'note'         => 'Root Google Drive folder ID to scan for files',
                'is_secret'    => false,
                'is_required'  => true,
            ],
            [
                'key'          => 'GOOGLE_SERVICE_ACCOUNT_JSON',
                'value'        => env('GOOGLE_SERVICE_ACCOUNT_JSON'),
                'type'         => 'google_api',
                'environments' => 'all',
                'note'         => 'Path to the Google service account JSON key file (optional — used instead of OAuth)',
                'is_secret'    => true,
                'is_required'  => false,
            ],

            // ── App ──────────────────────────────────────────────────────
            [
                'key'          => 'APP_NAME',
                'value'        => env('APP_NAME', 'Laravel'),
                'type'         => 'app',
                'environments' => 'all',
                'note'         => 'Application display name',
                'is_secret'    => false,
                'is_required'  => true,
            ],
            [
                'key'          => 'APP_URL',
                'value'        => env('APP_URL', 'http://localhost:8000'),
                'type'         => 'app',
                'environments' => 'all',
                'note'         => 'Full base URL of the application',
                'is_secret'    => false,
                'is_required'  => true,
            ],
            [
                'key'          => 'APP_ENV',
                'value'        => env('APP_ENV', 'local'),
                'type'         => 'app',
                'environments' => 'all',
                'note'         => 'Current environment (local, staging, production)',
                'is_secret'    => false,
                'is_required'  => true,
            ],
            [
                'key'          => 'APP_DEBUG',
                'value'        => env('APP_DEBUG', 'false'),
                'type'         => 'app',
                'environments' => 'local,staging',
                'note'         => 'Enable detailed error pages (disable in production)',
                'is_secret'    => false,
                'is_required'  => false,
            ],
        ];

        foreach ($variables as $variable) {
            EnvVariable::updateOrCreate(
                ['key' => $variable['key']],
                $variable
            );
        }
    }
}
