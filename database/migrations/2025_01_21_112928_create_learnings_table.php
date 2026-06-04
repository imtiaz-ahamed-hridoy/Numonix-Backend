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
            $table->string('thumbnail_image_url')->nullable();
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
                'title',
                'subtitle',
                'section_label',
                'text',
                'rich_text',
                'highlight_text',
                'bullet_list',
                'checklist',
                'table',
                'info_box',
                'key_insight',
                'image',
                'transparent_image',
                'audio',
                'cycle_player',
                'tabs',
                'button'
            ]);
            $table->json('data')->nullable();
            $table->string('file_url')->nullable();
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
