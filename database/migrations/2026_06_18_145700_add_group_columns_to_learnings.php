<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('learnings', function (Blueprint $table) {
            $table->string('group_label')->nullable()->after('sort_order');
            $table->unsignedInteger('group_order')->nullable()->after('group_label');
            $table->string('group_description')->nullable()->after('group_order');
            $table->string('group_color', 20)->nullable()->after('group_description');
        });
    }

    public function down(): void
    {
        Schema::table('learnings', function (Blueprint $table) {
            $table->dropColumn(['group_label', 'group_order', 'group_description', 'group_color']);
        });
    }
};
