<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('drive_files', function (Blueprint $table) {
            $table->id();

            // Google Drive file ID — the unique identifier from the API
            $table->string('drive_file_id')->unique()->comment('Google Drive file ID');

            // Original filename as stored in Drive
            $table->string('name')->comment('Original filename');

            // Domain extracted from the filename (e.g. example.com), lowercased
            $table->string('domain')->index()->comment('Lowercase domain extracted from filename');

            // Report type: backlinks or overview
            $table->enum('type', ['backlinks', 'overview'])->comment('Report type');

            // Category from the parent folder in Drive
            $table->enum('category', ['daily_spamcheck', 'marketplace', 'preparing'])
                  ->comment('Category derived from parent folder name');

            // Date/time parsed from the filename
            $table->dateTime('file_datetime')->nullable()->comment('Date and time parsed from filename');

            // Marks the most-recent file for a given domain+type combination
            $table->boolean('is_latest')->default(false)->index()->comment('Whether this is the latest file for the domain+type');

            $table->timestamps();

            // Composite index for fast "latest file per domain + type" lookups
            $table->index(['domain', 'type', 'is_latest']);

            // Composite index for filtering by category + date
            $table->index(['category', 'file_datetime']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('drive_files');
    }
};
