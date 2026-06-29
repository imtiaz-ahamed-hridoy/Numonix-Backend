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
        Schema::create('ear_training_levels', function (Blueprint $table) {
            $table->id();
            $table->enum('level', ['beginner', 'intermediate', 'advance']);
            $table->text('description')->nullable();
            $table->string('completion_title', 255)->nullable();
            $table->text('completion_description')->nullable();
            $table->integer('exercises')->default(10);
            $table->string('motivational_quote')->nullable();
            $table->string('short_description', 255)->nullable();
            $table->string('status', 50)->default('published');
            $table->string('icon', 100)->nullable();
            $table->boolean('is_premium')->nullable()->default(null);
            $table->boolean('is_guest_accessible')->nullable()->default(null);
            $table->timestamps();

            $table->index(['level'], 'ear_training_levels_level_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ear_training_levels');
    }
};
