<?php

namespace Database\Seeders;

use App\Models\EnvironmentVariable;
use Illuminate\Database\Seeder;

class EnvironmentVariableSeeder extends Seeder
{
    public function run(): void
    {
        $variables = [
            // ── Auth ────────────────────────────────────────────────────
            [
                'key' => 'ACCESS_KEY',
                'value' => env('ACCESS_KEY'),
                'type' => 'auth',
                'environments' => 'all',
                'note' => 'Master access key for the login page',
                'is_secret' => true,
                'is_required' => true,
            ],

            // ── App ──────────────────────────────────────────────────────
            [
                'key' => 'APP_NAME',
                'value' => env('APP_NAME', 'Laravel'),
                'type' => 'app',
                'environments' => 'all',
                'note' => 'Application display name',
                'is_secret' => false,
                'is_required' => true,
            ],
            [
                'key' => 'APP_URL',
                'value' => env('APP_URL', 'http://localhost:8000'),
                'type' => 'app',
                'environments' => 'all',
                'note' => 'Full base URL of the application',
                'is_secret' => false,
                'is_required' => true,
            ],
            [
                'key' => 'APP_ENV',
                'value' => env('APP_ENV', 'local'),
                'type' => 'app',
                'environments' => 'all',
                'note' => 'Current environment (local, staging, production)',
                'is_secret' => false,
                'is_required' => true,
            ],
            [
                'key' => 'APP_DEBUG',
                'value' => env('APP_DEBUG', 'false'),
                'type' => 'app',
                'environments' => 'local,staging',
                'note' => 'Enable detailed error pages (disable in production)',
                'is_secret' => false,
                'is_required' => false,
            ],
        ];

        foreach ($variables as $variable) {
            EnvironmentVariable::updateOrCreate(
                ['key' => $variable['key']],
                $variable
            );
        }
    }
}
