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
        Schema::table('learnings', function (Blueprint $table) {
            if (!Schema::hasColumn('learnings', 'is_premium')) {
                $table->boolean('is_premium')->default(false)->after('is_published');
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'is_subscribed')) {
                $table->boolean('is_subscribed')->default(false)->after('status');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('learnings', function (Blueprint $table) {
            if (Schema::hasColumn('learnings', 'is_premium')) {
                $table->dropColumn('is_premium');
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'is_subscribed')) {
                $table->dropColumn('is_subscribed');
            }
        });
    }
};
