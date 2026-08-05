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
        Schema::create('ear_training_quiz_attempts', function (Blueprint $table) {
            $table->id();
             $table->unsignedBigInteger('guest_device_id')->nullable()->index();
            $table->foreign('guest_device_id')
                ->references('id')
                ->on('guest_devices')
                ->onDelete('set null');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('ear_training_quiz_id')->constrained('ear_training_quizzes')->cascadeOnDelete();
            $table->json('answered_question_ids')->nullable();
            $table->integer('total_questions')->default(0);
            $table->integer('attempted_questions')->default(0);
            $table->integer('correct_answers')->default(0);
            $table->integer('score')->default(0);
            $table->enum('status', ['in_progress', 'completed'])->default('in_progress');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ear_training_quiz_attempts');
    }
};
