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
            $table->string('completion_title')->nullable()->default('Level complete');
            $table->text('completion_description')->nullable();
            $table->string('motivational_quote')->nullable();
            $table->string('short_description', 255)->nullable();
            $table->string('icon', 100)->nullable();
            $table->boolean('is_premium')->nullable()->default(null);
            $table->boolean('is_guest_accessible')->nullable()->default(false);
            $table->enum('status', ['draft', 'published'])->default('published');
            $table->timestamps();

            $table->index(['status', 'level'], 'ear_training_levels_status_level_index');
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
