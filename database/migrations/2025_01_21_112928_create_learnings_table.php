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
        Schema::create('learnings', function (Blueprint $table) {
            $table->id();
            $table->enum('category', ['lesson', 'core_theory', 'advanced_insight'])->default('lesson');
            $table->string('title');
            $table->string('subtitle')->nullable();
            $table->string('slug')->unique();
            $table->string('read_time')->nullable();
            $table->text('summary')->nullable();
            $table->unsignedInteger('sort_order')->nullable();
            $table->string('thumnail_image_url')->nullable();
            $table->boolean('is_published')->default(false);
            $table->enum('status', ['active', 'coming_soon', 'inactive'])->default('active');
            $table->timestamps();

            $table->index(['status', 'is_published', 'category']);
        });

        Schema::create('learning_pages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('learning_id')->constrained('learnings')->cascadeOnDelete();
            $table->unsignedInteger('page_number');
            $table->string('title')->nullable();
            $table->timestamps();
        });

        Schema::create('learning_page_elements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('learning_page_id')->constrained('learning_pages')->cascadeOnDelete();
            $table->enum('type', [
                'text', 'title', 'subtitle', 'bullet_list', 'table', 
                'audio', 'image', 'info_box', 'highlight_text', 'transparent_image', 'button'
            ]);
            $table->json('data')->nullable(); // Store text, bullet list items, table rows/cols
            $table->string('file_url')->nullable(); // Store uploaded media URLs
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('learning_page_elements');
        Schema::dropIfExists('learning_pages');
        Schema::dropIfExists('learnings');
    }
};
