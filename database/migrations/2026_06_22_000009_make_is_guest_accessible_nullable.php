<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ear_training_levels — make nullable with default null (null = use tier toggle)
        if (Schema::hasColumn('ear_training_levels', 'is_guest_accessible')) {
            DB::statement('ALTER TABLE ear_training_levels MODIFY is_guest_accessible TINYINT(1) NULL DEFAULT NULL');
        }

        // learnings — same change
        if (Schema::hasColumn('learnings', 'is_guest_accessible')) {
            DB::statement('ALTER TABLE learnings MODIFY is_guest_accessible TINYINT(1) NULL DEFAULT NULL');
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('ear_training_levels', 'is_guest_accessible')) {
            DB::statement('UPDATE ear_training_levels SET is_guest_accessible = 0 WHERE is_guest_accessible IS NULL');
            DB::statement('ALTER TABLE ear_training_levels MODIFY is_guest_accessible TINYINT(1) NOT NULL DEFAULT 0');
        }

        if (Schema::hasColumn('learnings', 'is_guest_accessible')) {
            DB::statement('UPDATE learnings SET is_guest_accessible = 0 WHERE is_guest_accessible IS NULL');
            DB::statement('ALTER TABLE learnings MODIFY is_guest_accessible TINYINT(1) NOT NULL DEFAULT 0');
        }
    }
};
