<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // For MySQL, alter the enum. SQLite testing doesn't need this if we don't strict-test it,
        // but changing to string is safer. Since it's MySQL, let's use raw query for ENUM safely.
        
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE learnings MODIFY COLUMN category ENUM('lesson', 'core_theory', 'advanced_insight', 'case_study', 'fnh_architecture') DEFAULT 'lesson'");
        } else {
            // For sqlite testing fallback
            Schema::table('learnings', function (Blueprint $table) {
                $table->string('category')->default('lesson')->change();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE learnings MODIFY COLUMN category ENUM('lesson', 'core_theory', 'advanced_insight') DEFAULT 'lesson'");
        }
    }
};
