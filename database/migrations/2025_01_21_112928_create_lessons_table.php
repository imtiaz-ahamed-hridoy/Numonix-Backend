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
        Schema::create('lessons', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('summary')->nullable();
            $table->unsignedInteger('sort_order')->nullable();
            $table->string('thumnail_image_url')->nullable();
            $table->boolean('is_published')->default(false);
            $table->enum('status', ['active', 'coming_soon', 'inactive'])->default('active');
            $table->enum('subscription_type', ['free', 'paid'])->default('free');
            $table->timestamps();

            $table->index(['status', 'is_published', 'subscription_type']);
        });

        Schema::create('lesson_contents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lesson_id')->constrained('lessons')->cascadeOnDelete();
            $table->text('content')->nullable();
            $table->string('image_url')->nullable();
            $table->string('audio_url')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lesson_contents');
        Schema::dropIfExists('lessons');
    }
};
