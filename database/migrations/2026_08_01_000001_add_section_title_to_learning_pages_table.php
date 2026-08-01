<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('learning_pages', function (Blueprint $table) {
            $table->string('section_title')->nullable()->after('title');
        });
    }

    public function down(): void
    {
        Schema::table('learning_pages', function (Blueprint $table) {
            $table->dropColumn('section_title');
        });
    }
};
