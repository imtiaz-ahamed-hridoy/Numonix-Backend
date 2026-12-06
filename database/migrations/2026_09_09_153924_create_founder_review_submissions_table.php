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
        Schema::create('founder_review_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->onDelete('cascade');
            $table->tinyInteger('rating')->unsigned()->nullable()->comment('Legacy/overall numeric 1-5 rating');
            $table->text('feedback')->nullable()->comment('Free-text summary or legacy feedback');

            // 6-section Founding Member Feedback schema (all questions optional)
            $table->string('role', 50)->nullable();
            $table->string('experience', 50)->nullable();
            $table->string('theory', 50)->nullable();
            $table->string('overall', 20)->nullable();
            $table->string('clarity', 20)->nullable();
            $table->string('click', 30)->nullable();
            $table->text('click_detail')->nullable();
            $table->string('comparison', 30)->nullable();
            $table->text('learning')->nullable();
            $table->string('usage', 30)->nullable();
            $table->json('modules')->nullable();
            $table->string('application', 30)->nullable();
            $table->string('listening', 20)->nullable();
            $table->string('quiz_use', 20)->nullable();
            $table->string('case_use', 20)->nullable();
            $table->text('most_valuable')->nullable();
            $table->text('difficulty')->nullable();
            $table->string('navigation', 20)->nullable();
            $table->string('bugs', 20)->nullable();
            $table->text('bug_details')->nullable();
            $table->string('value', 20)->nullable();
            $table->tinyInteger('recommend')->unsigned()->nullable()->comment('NPS 0-10 score');
            $table->string('disappointment', 30)->nullable();
            $table->string('subscription_intent', 30)->nullable();
            $table->string('decision', 50)->nullable();
            $table->text('improvement')->nullable();
            $table->string('consent', 20)->default('no')->comment('anonymous | named | no');
            $table->json('responses')->nullable();

            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('founder_review_submissions');
    }
};
