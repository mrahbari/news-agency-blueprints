<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: Add performance indexes to articles table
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
        Schema::table('articles', function (Blueprint $table) {
            // Composite indexes for common query patterns
            $table->index(['tenant_id', 'status', 'published_at']);
            $table->index(['tenant_id', 'author_id', 'created_at']);
            $table->index(['status', 'published_at']);
            $table->index(['author_id', 'status']);

            // Full-text search indexes (MySQL 5.7+)
            if (Schema::getConnection()->getDriverName() === 'mysql') {
                // Note: Full-text indexes require MyISAM or InnoDB (MySQL 5.6+)
                // $table->fullText(['title', 'content']); // Uncomment if using MySQL with full-text support
            }

            // Individual column indexes
            $table->index('slug');
            $table->index('views_count');
            $table->index('likes_count');
            $table->index('published_at');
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
        Schema::table('articles', function (Blueprint $table) {
            $table->dropIndex(['tenant_id', 'status', 'published_at']);
            $table->dropIndex(['tenant_id', 'author_id', 'created_at']);
            $table->dropIndex(['status', 'published_at']);
            $table->dropIndex(['author_id', 'status']);
            $table->dropIndex('slug');
            $table->dropIndex('views_count');
            $table->dropIndex('likes_count');
            $table->dropIndex('published_at');
            $table->dropIndex('created_at');
        });
    }
};
