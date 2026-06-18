<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Stores per-user checked state for checklist element items.
     */
    public function up(): void
    {
        Schema::create('learning_checklist_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('element_id')->constrained('learning_page_elements')->cascadeOnDelete();
            $table->json('checked_items')->nullable(); // array of checked item indexes
            $table->timestamps();

            $table->unique(['user_id', 'element_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('learning_checklist_progress');
    }
};
