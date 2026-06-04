<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('ear_training_quiz_attempts', function (Blueprint $table) {
            $table->json('hint_used_question_ids')->nullable()->after('answered_question_ids');
            $table->integer('total_hints_used')->default(0)->after('correct_answers');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ear_training_quiz_attempts', function (Blueprint $table) {
            $table->dropColumn(['hint_used_question_ids', 'total_hints_used']);
        });
    }
};
