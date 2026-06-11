<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cms_user_guides', function (Blueprint $table) {
            $table->dropColumn('section_heading');
        });
    }

    public function down(): void
    {
        Schema::table('cms_user_guides', function (Blueprint $table) {
            $table->string('section_heading')->nullable()->after('intro_text');
        });
    }
};
