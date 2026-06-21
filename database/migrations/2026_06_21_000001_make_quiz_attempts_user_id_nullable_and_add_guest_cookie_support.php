<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * 1. Make quiz_attempts.user_id nullable so guests can submit quizzes
     *    (the FK constraint is dropped first, then the column is changed, then re-added).
     *
     * 2. Add guest_fingerprint to user_cookie_settings so guests can store
     *    cookie preferences without a user account. Also make user_id nullable
     *    and remove the unique constraint (re-added per-column).
     */
    public function up(): void
    {
        // ── quiz_attempts: allow NULL user_id for guests ──────────────────
        Schema::table('quiz_attempts', function (Blueprint $table) {
            // Drop the FK constraint first
            $table->dropForeign(['user_id']);

            // Change to nullable
            $table->unsignedBigInteger('user_id')->nullable()->change();

            // Re-add FK with nullable-safe SET NULL on delete
            $table->foreign('user_id')
                  ->references('id')
                  ->on('users')
                  ->nullOnDelete();
        });

        // ── user_cookie_settings: support guest fingerprint ────────────────
        Schema::table('user_cookie_settings', function (Blueprint $table) {
            // Drop the unique constraint on user_id so we can change it
            $table->dropForeign(['user_id']);
            $table->dropUnique(['user_id']);

            // Make user_id nullable (guest rows have no user_id)
            $table->unsignedBigInteger('user_id')->nullable()->change();

            // Re-add FK
            $table->foreign('user_id')
                  ->references('id')
                  ->on('users')
                  ->nullOnDelete();

            // Add guest fingerprint column (sha256 hash of IP+UserAgent)
            $table->string('guest_fingerprint', 64)->nullable()->after('user_id');

            // Unique index: either user_id or guest_fingerprint identifies one row
            $table->unique(['user_id']);
            $table->unique(['guest_fingerprint']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('user_cookie_settings', function (Blueprint $table) {
            $table->dropUnique(['guest_fingerprint']);
            $table->dropUnique(['user_id']);
            $table->dropForeign(['user_id']);
            $table->dropColumn('guest_fingerprint');
            $table->unsignedBigInteger('user_id')->nullable(false)->change();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->unique(['user_id']);
        });

        Schema::table('quiz_attempts', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->unsignedBigInteger('user_id')->nullable(false)->change();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }
};
