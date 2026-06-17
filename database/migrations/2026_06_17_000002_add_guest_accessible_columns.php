<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('learnings', function (Blueprint $table) {
            if (!Schema::hasColumn('learnings', 'is_guest_accessible')) {
                $table->boolean('is_guest_accessible')->nullable()->after('is_premium');
            }
        });

        Schema::table('ear_training_levels', function (Blueprint $table) {
            if (!Schema::hasColumn('ear_training_levels', 'is_guest_accessible')) {
                $table->boolean('is_guest_accessible')->nullable()->after('is_premium');
            }
        });
    }

    public function down(): void
    {
        Schema::table('learnings', function (Blueprint $table) {
            if (Schema::hasColumn('learnings', 'is_guest_accessible')) {
                $table->dropColumn('is_guest_accessible');
            }
        });

        Schema::table('ear_training_levels', function (Blueprint $table) {
            if (Schema::hasColumn('ear_training_levels', 'is_guest_accessible')) {
                $table->dropColumn('is_guest_accessible');
            }
        });
    }
};
