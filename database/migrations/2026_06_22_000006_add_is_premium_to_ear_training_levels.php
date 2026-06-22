<?php

use App\Models\EarTrainingLevel;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The ear_training_levels table already has is_premium from its
     * create migration (2026_03_02_050048). This migration only seeds
     * intermediate and advance levels as premium by default.
     *
     * The column is made nullable in the next migration
     * (2026_06_22_000007_make_is_premium_nullable_in_ear_training_levels).
     */
    public function up(): void
    {
        // Only run if the table has records (e.g. from a seeder)
        if (Schema::hasTable('ear_training_levels')) {
            EarTrainingLevel::whereIn('level', ['intermediate', 'advance'])
                ->whereNull('is_premium')
                ->update(['is_premium' => true]);
        }
    }

    public function down(): void
    {
        // Revert: set intermediate/advance back to null
        EarTrainingLevel::whereIn('level', ['intermediate', 'advance'])
            ->update(['is_premium' => null]);
    }
};
