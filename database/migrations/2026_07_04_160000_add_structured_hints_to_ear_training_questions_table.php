<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Adds two new structured text columns to ear_training_questions:
     *   - tonic_root_hint_description : plain-text body of the hint (replaces HTML in tonic_root_hint)
     *   - correct_answer_description  : plain-text explanation of why the answer is correct
     *
     * Both are nullable so existing records are not broken.
     * The original tonic_root_hint column is preserved to allow gradual
     * data migration via the CMS (editors update existing questions).
     */
    public function up(): void
    {
        Schema::table('ear_training_questions', function (Blueprint $table) {
            // Placed immediately after tonic_root_hint for logical grouping
            $table->text('tonic_root_hint_description')->nullable()->after('tonic_root_hint');
            // Placed immediately after correct_answer
            $table->text('correct_answer_description')->nullable()->after('correct_answer');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ear_training_questions', function (Blueprint $table) {
            $table->dropColumn(['tonic_root_hint_description', 'correct_answer_description']);
        });
    }
};
