<?php

use App\Models\EarTrainingLevel;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Change is_premium from boolean (default false) to nullable boolean.
     *
     * null  = use tier toggle from guest-access settings
     * true  = explicitly premium (overrides tier toggle)
     * false = explicitly free (overrides tier toggle)
     *
     * Existing levels that were seeded with default(false) get set to null
     * so they follow the tier toggle. Explicitly premium levels keep true.
     */
    public function up(): void
    {
        Schema::table('ear_training_levels', function (Blueprint $table) {
            $table->boolean('is_premium')->nullable()->default(null)->change();
        });

        // Reset all levels that don't have explicit premium to null
        EarTrainingLevel::where('is_premium', false)->update(['is_premium' => null]);
    }

    public function down(): void
    {
        // Convert null back to false
        EarTrainingLevel::whereNull('is_premium')->update(['is_premium' => false]);

        Schema::table('ear_training_levels', function (Blueprint $table) {
            $table->boolean('is_premium')->default(false)->change();
        });
    }
};
