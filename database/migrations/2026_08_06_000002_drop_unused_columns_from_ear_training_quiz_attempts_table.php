<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Remove columns that are no longer used from ear_training_quiz_attempts.
 *
 * The automated ear-training engine (client spec) no longer tracks hints or
 * per-question progression server-side, so these columns are dead weight:
 *
 *   - hint_used_question_ids : never written or read
 *   - total_hints_used       : never written or read
 *   - current_question_index : written but never read (leftover in-progress flow)
 *   - guest_fingerprint      : written but never read — guest_device_id FK is
 *                              the real link; its composite index is unused
 *
 * Fresh installs never create these columns (removed from the create
 * migration), so on new databases this migration is a guarded no-op.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Fresh installs never created these columns — nothing to do.
        if (! Schema::hasColumn('ear_training_quiz_attempts', 'hint_used_question_ids')) {
            return;
        }

        Schema::table('ear_training_quiz_attempts', function (Blueprint $table) {
            // MySQL reuses et_attempts_quiz_fingerprint_index as the backing
            // index for the ear_training_quiz_id FK (error 1553). Drop the FK
            // first, then the index + columns, then re-create the FK — it will
            // get its own single-column index after the composite is gone.
            $table->dropForeign(['ear_training_quiz_id']);

            if (Schema::hasIndex('ear_training_quiz_attempts', 'et_attempts_quiz_fingerprint_index')) {
                $table->dropIndex('et_attempts_quiz_fingerprint_index');
            }

            $table->dropColumn([
                'hint_used_question_ids',
                'total_hints_used',
                'current_question_index',
                'guest_fingerprint',
            ]);

            $table->foreign('ear_training_quiz_id')
                ->references('id')
                ->on('ear_training_quizzes')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        // Column already present — nothing to restore.
        if (Schema::hasColumn('ear_training_quiz_attempts', 'hint_used_question_ids')) {
            return;
        }

        Schema::table('ear_training_quiz_attempts', function (Blueprint $table) {
            $table->string('guest_fingerprint', 64)->nullable();
            $table->json('hint_used_question_ids')->nullable();
            $table->integer('total_hints_used')->default(0);
            $table->integer('current_question_index')->default(0);
            $table->index(['ear_training_quiz_id', 'guest_fingerprint'], 'et_attempts_quiz_fingerprint_index');
        });
    }
};
