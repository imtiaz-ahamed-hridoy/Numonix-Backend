<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * 1. Make ear_training_levels.is_guest_accessible nullable with null default.
     * 2. Make learnings.is_guest_accessible nullable with null default.
     * 3. Make learnings.is_premium nullable with null default (so we can distinguish
     *    "not set → use category rules" from "explicitly false → free content").
     *
     * Existing false values are set to null so they use category-level rules.
     */
    public function up(): void
    {
        $driver = DB::connection()->getDriverName();

        // ── ear_training_levels.is_guest_accessible ──────────────────
        if (Schema::hasColumn('ear_training_levels', 'is_guest_accessible')) {
            // Cast to boolean: Laravel's boolean cast keeps null as null
            DB::table('ear_training_levels')
                ->where('is_guest_accessible', false)
                ->update(['is_guest_accessible' => null]);

            Schema::table('ear_training_levels', function (Blueprint $table) {
                $table->boolean('is_guest_accessible')->nullable()->default(null)->change();
            });
        } elseif (Schema::hasColumn('ear_training_levels', 'guest_accessible')) {
            DB::statement("ALTER TABLE ear_training_levels CHANGE guest_accessible is_guest_accessible TINYINT(1) NULL DEFAULT NULL");
        }

        // ── learnings.is_guest_accessible ────────────────────────────
        if (Schema::hasColumn('learnings', 'is_guest_accessible')) {
            DB::table('learnings')
                ->where('is_guest_accessible', false)
                ->update(['is_guest_accessible' => null]);

            Schema::table('learnings', function (Blueprint $table) {
                $table->boolean('is_guest_accessible')->nullable()->default(null)->change();
            });
        } elseif (Schema::hasColumn('learnings', 'guest_accessible')) {
            DB::statement("ALTER TABLE learnings CHANGE guest_accessible is_guest_accessible TINYINT(1) NULL DEFAULT NULL");
        }

        // ── learnings.is_premium ─────────────────────────────────────
        if (Schema::hasColumn('learnings', 'is_premium')) {
            DB::table('learnings')
                ->where('is_premium', false)
                ->update(['is_premium' => null]);

            Schema::table('learnings', function (Blueprint $table) {
                $table->boolean('is_premium')->nullable()->default(null)->change();
            });
        }

        // ── ear_training_levels.is_premium (already nullable(null)) ──
        // Already nullable with null default — no change needed but
        // reset any existing false to null for consistency.
        if (Schema::hasColumn('ear_training_levels', 'is_premium')) {
            DB::table('ear_training_levels')
                ->where('is_premium', false)
                ->update(['is_premium' => null]);
        }
    }

    /**
     * Reverse the changes.
     */
    public function down(): void
    {
        // ── learnings.is_premium ─────────────────────────────────────
        if (Schema::hasColumn('learnings', 'is_premium') && !Schema::hasColumn('learnings', 'guest_accessible')) {
            DB::table('learnings')->whereNull('is_premium')->update(['is_premium' => false]);
            Schema::table('learnings', function (Blueprint $table) {
                $table->boolean('is_premium')->default(false)->change();
            });
        }

        // ── learnings.is_guest_accessible ────────────────────────────
        if (Schema::hasColumn('learnings', 'is_guest_accessible') && !Schema::hasColumn('learnings', 'guest_accessible')) {
            DB::table('learnings')->whereNull('is_guest_accessible')->update(['is_guest_accessible' => false]);
            Schema::table('learnings', function (Blueprint $table) {
                $table->boolean('is_guest_accessible')->nullable()->default(false)->change();
            });
        }

        if (Schema::hasColumn('ear_training_levels', 'is_guest_accessible') && !Schema::hasColumn('ear_training_levels', 'guest_accessible')) {
            DB::table('ear_training_levels')->whereNull('is_guest_accessible')->update(['is_guest_accessible' => false]);
            Schema::table('ear_training_levels', function (Blueprint $table) {
                $table->boolean('is_guest_accessible')->nullable()->default(false)->change();
            });
        }
    }
};
