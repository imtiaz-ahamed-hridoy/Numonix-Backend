<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Add performance indexes to heavily-queried tables.
 *
 * These indexes target the most common query patterns found
 * during the performance audit of API and admin endpoints.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Users table: role + status filtering, subscription tier grouping, registration trends
        Schema::table('users', function (Blueprint $table) {
            $table->index('email', 'users_email_index');
            $table->index(['role', 'status'], 'users_role_status_index');
            $table->index('subscription_tier', 'users_subscription_tier_index');
            $table->index('created_at', 'users_created_at_index');
        });

        // Ear training levels: status + level filtering for levels listing API
        Schema::table('ear_training_levels', function (Blueprint $table) {
            $table->index(['status', 'level'], 'ear_training_levels_status_level_index');
        });

        // Ear training quiz attempts: compound index for user + quiz lookups (used in firstOrCreate)
        Schema::table('ear_training_quiz_attempts', function (Blueprint $table) {
            $table->unique(
                ['user_id', 'ear_training_quiz_id'],
                'et_attempts_user_quiz_unique'
            );
        });

        // Learnings: compound index for listing queries (is_published + status + category + sort_order)
        // Replaces the existing 3-column index with a more optimal 4-column one
        Schema::table('learnings', function (Blueprint $table) {
            $table->index(
                ['is_published', 'status', 'category', 'sort_order'],
                'learnings_published_status_category_sort_index'
            );
        });

        // Guest activity logs: was_locked for locked content analytics
        Schema::table('guest_activity_logs', function (Blueprint $table) {
            $table->index('was_locked', 'guest_activity_logs_was_locked_index');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('users_email_index');
            $table->dropIndex('users_role_status_index');
            $table->dropIndex('users_subscription_tier_index');
            $table->dropIndex('users_created_at_index');
        });

        Schema::table('ear_training_levels', function (Blueprint $table) {
            $table->dropIndex('ear_training_levels_status_level_index');
        });

        Schema::table('ear_training_quiz_attempts', function (Blueprint $table) {
            $table->dropUnique('et_attempts_user_quiz_unique');
        });

        Schema::table('learnings', function (Blueprint $table) {
            $table->dropIndex('learnings_published_status_category_sort_index');
        });

        Schema::table('guest_activity_logs', function (Blueprint $table) {
            $table->dropIndex('guest_activity_logs_was_locked_index');
        });
    }
};
