<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('cms_user_guide_steps');
    }

    public function down(): void
    {
        // Re-create the table in case of rollback
        Schema::create('cms_user_guide_steps', function ($table) {
            $table->id();
            $table->foreignId('user_guide_id')->constrained('cms_user_guides')->cascadeOnDelete();
            $table->integer('step_number')->default(1);
            $table->string('title');
            $table->text('body')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });
    }
};
