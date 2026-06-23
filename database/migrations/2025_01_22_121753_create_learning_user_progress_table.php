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
        Schema::create('learning_user_progress', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('learning_id')->constrained('learnings')->cascadeOnDelete();

            $table->boolean('is_completed')->default(false);
            $table->unsignedInteger('last_viewed_page')->default(1);

            $table->timestamps();

            $table->unique(['user_id', 'learning_id']);
            $table->index(['learning_id', 'is_completed']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('learning_user_progress');
    }
};
