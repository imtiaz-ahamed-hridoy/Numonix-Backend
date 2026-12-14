<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Did it come home? (question_type arc_close).
 *
 * ask_close_detail: after Closed / Returned / Open, also ask how it closed.
 * pattern_closes:   one entry per function_patterns row, in the same order:
 *                   "hard", "soft", "suspended" or null (any).
 *
 * Existing levels get false / null, so nothing changes for them.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ear_training_levels', function (Blueprint $table) {
            $table->boolean('ask_close_detail')->default(false)->after('play_reference');
            $table->json('pattern_closes')->nullable()->after('ask_close_detail');
        });
    }

    public function down(): void
    {
        Schema::table('ear_training_levels', function (Blueprint $table) {
            $table->dropColumn(['ask_close_detail', 'pattern_closes']);
        });
    }
};
