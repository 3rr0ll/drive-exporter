<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('environment_variables', function (Blueprint $table) {
            $table->id();

            // The .env key name, e.g. ACCESS_KEY, GOOGLE_CLIENT_ID
            $table->string('key')->unique()->comment('ENV variable key name');

            // The actual value (nullable for secrets that haven't been set yet)
            $table->text('value')->nullable()->comment('ENV variable value');

            // Groups variables for display / filtering in the UI
            $table->enum('type', [
                'auth',       // Access key, session settings
                'google_api', // Google OAuth & Drive API credentials
                'app',        // General app settings (name, url, debug)
                'other',      // Everything else
            ])->default('other')->index()->comment('Variable group / type');

            // Which environments this variable applies to
            $table->string('environments')->default('all')
                  ->comment('Comma-separated env names: local,staging,production or "all"');

            // Human-readable description shown in the UI
            $table->string('note')->nullable()->comment('Description shown in the settings UI');

            // Whether the value should be masked in the UI (passwords, secrets)
            $table->boolean('is_secret')->default(false)->comment('Mask value in UI like a password field');

            // Whether this key is required for the app to function
            $table->boolean('is_required')->default(false)->comment('Flag if the app requires this variable');

            // Soft user attribution (optional, for audit trail)
            $table->unsignedBigInteger('user_id')->nullable()->comment('Last user who updated this variable');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('environment_variables');
    }
};
