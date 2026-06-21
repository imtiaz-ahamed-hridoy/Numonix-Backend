<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * 1. Makes user_id nullable so guests can have ear training attempts.
     * 2. Adds guest_fingerprint column (SHA-256 of IP + User-Agent) for
     *    secure guest device identification.
     * 3. Replaces the unique(user_id, ear_training_quiz_id) index with a
     *    non-unique index that also includes guest_fingerprint for lookups.
     */
    public function up(): void
    {
        // Drop FK first (MySQL requires FK to be dropped before the supporting index)
        Schema::table('ear_training_quiz_attempts', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
        });

        // Now drop the unique index and make user_id nullable
        Schema::table('ear_training_quiz_attempts', function (Blueprint $table) {
            $table->dropUnique('et_attempts_user_quiz_unique');

            $table->unsignedBigInteger('user_id')->nullable()->change();
        });

        // Add the guest_fingerprint column, new FK, and new index
        Schema::table('ear_training_quiz_attempts', function (Blueprint $table) {
            // Re-add FK with nullable-safe nullOnDelete
            $table->foreign('user_id')
                  ->references('id')
                  ->on('users')
                  ->nullOnDelete();

            // Add guest_fingerprint column
            $table->string('guest_fingerprint', 64)
                ->nullable()
                ->after('user_id')
                ->comment('SHA-256 hash of IP+UserAgent for guest identification');

            // Add index for fast lookups by (ear_training_quiz_id, fingerprint)
            $table->index(['ear_training_quiz_id', 'guest_fingerprint'], 'et_attempts_quiz_fingerprint_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ear_training_quiz_attempts', function (Blueprint $table) {
            $table->dropIndex('et_attempts_quiz_fingerprint_index');
            $table->dropColumn('guest_fingerprint');

            $table->dropForeign(['user_id']);
            $table->unsignedBigInteger('user_id')->nullable(false)->change();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();

            $table->unique(['user_id', 'ear_training_quiz_id'], 'et_attempts_user_quiz_unique');
        });
    }
};
