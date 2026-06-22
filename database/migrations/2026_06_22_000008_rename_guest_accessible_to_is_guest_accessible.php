<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Rename in ear_training_levels — CHANGE works on all MySQL versions
        if (Schema::hasColumn('ear_training_levels', 'guest_accessible') && !Schema::hasColumn('ear_training_levels', 'is_guest_accessible')) {
            DB::statement('ALTER TABLE ear_training_levels CHANGE guest_accessible is_guest_accessible TINYINT(1) NOT NULL DEFAULT 0');
        }

        // Rename in learnings
        if (Schema::hasColumn('learnings', 'guest_accessible') && !Schema::hasColumn('learnings', 'is_guest_accessible')) {
            DB::statement('ALTER TABLE learnings CHANGE guest_accessible is_guest_accessible TINYINT(1) NOT NULL DEFAULT 0');
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('ear_training_levels', 'is_guest_accessible') && !Schema::hasColumn('ear_training_levels', 'guest_accessible')) {
            DB::statement('ALTER TABLE ear_training_levels CHANGE is_guest_accessible guest_accessible TINYINT(1) NOT NULL DEFAULT 0');
        }

        if (Schema::hasColumn('learnings', 'is_guest_accessible') && !Schema::hasColumn('learnings', 'guest_accessible')) {
            DB::statement('ALTER TABLE learnings CHANGE is_guest_accessible guest_accessible TINYINT(1) NOT NULL DEFAULT 0');
        }
    }
};
