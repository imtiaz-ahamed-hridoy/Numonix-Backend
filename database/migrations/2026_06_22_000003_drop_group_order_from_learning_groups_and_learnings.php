<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('learning_groups', function (Blueprint $table) {
            $table->dropColumn('group_order');
        });

        Schema::table('learnings', function (Blueprint $table) {
            $table->dropColumn('group_order');
        });
    }

    public function down(): void
    {
        Schema::table('learning_groups', function (Blueprint $table) {
            $table->unsignedInteger('group_order')->default(0);
        });

        Schema::table('learnings', function (Blueprint $table) {
            $table->unsignedInteger('group_order')->nullable()->after('group_label');
        });
    }
};
