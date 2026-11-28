<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('drive_files', function (Blueprint $table): void {
            $table->id();
            $table->string('file_id')->unique();
            $table->string('domain')->index();
            $table->string('type', 20);
            $table->string('category', 100);
            $table->string('file_name', 500);
            $table->string('file_date', 10)->nullable();
            $table->string('file_datetime', 19)->nullable();
            $table->timestamps();

            $table->index(['domain', 'type', 'category']);
        });

        Schema::create('drive_sync_states', function (Blueprint $table): void {
            $table->id();
            $table->string('root_folder_id')->unique();
            $table->string('page_token')->nullable();
            $table->longText('folder_map')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('drive_files');
        Schema::dropIfExists('drive_sync_states');
    }
};
