<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cms_glossary_terms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('glossary_id')->constrained('cms_glossaries')->cascadeOnDelete();
            $table->string('term');
            $table->text('definition');
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_glossary_terms');
    }
};
