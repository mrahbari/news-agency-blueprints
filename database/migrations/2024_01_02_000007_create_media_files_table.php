<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: Create media_files table
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up(): void
    {
        Schema::create('media_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('filename_original');
            $table->string('filename_storage');
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('file_size');
            $table->string('disk', 50)->default('local');
            $table->string('path');
            $table->string('path_processed')->nullable();
            $table->json('thumbnails')->nullable();
            $table->string('alt_text')->nullable();
            $table->text('caption')->nullable();
            $table->integer('width')->nullable();
            $table->integer('height')->nullable();
            $table->integer('duration')->nullable(); // For video/audio in seconds
            $table->string('status', 20)->default('active'); // active, deleted, pending
            $table->timestamp('processed_at')->nullable();
            $table->timestamp('processing_failed_at')->nullable();
            $table->text('processing_error')->nullable();
            $table->timestamps();

            // Indexes for performance
            $table->index(['tenant_id', 'status']);
            $table->index(['user_id', 'created_at']);
            $table->index('mime_type');
            $table->index('status');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists('media_files');
    }
};
