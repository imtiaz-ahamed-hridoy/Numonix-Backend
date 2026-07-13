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
        Schema::create('ear_training_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ear_training_quiz_id')->constrained()->cascadeOnDelete();
            $table->text('question_text');
            $table->string('audio_url')->nullable();
            $table->text('tonic_root_hint')->nullable();
            $table->text('tonic_root_hint_description')->nullable();
            $table->json('options'); // For MCQ options
            $table->json('correct_answer');
            $table->text('correct_answer_description')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ear_training_questions');
    }
};
