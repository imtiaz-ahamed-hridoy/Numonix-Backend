<?php

use App\Models\GuestAccessSetting;
use Illuminate\Database\Migrations\Migration;

/**
 * Update the default tier_1 ear training level limits from the old defaults
 * (beginner=1, intermediate=0, advanced=0) to the new defaults (all=99).
 *
 * WHY THIS IS NEEDED:
 *   The GuestAccessSetting DB was seeded with values that restricted tier 1
 *   users (guests + basic auth) to only 1 beginner level — intermediate and
 *   advance were locked (0 = none accessible).
 *
 *   The ContentAccessConfig class has DEFAULT constants set to 99, but those
 *   are only used as fallbacks when NO DB record exists. Since the seeder
 *   created records with the old values, the defaults were never applied.
 *
 *   This migration permanently fixes the DB records so no self-healing
 *   (cortex-test-runner2) or re-seeding is required.
 */
return new class extends Migration
{
    /**
     * Run the migrations — update tier 1 ear training limits to 99.
     */
    public function up(): void
    {
        $updates = [
            'tier1_ear_training_beginner_levels'     => '99',
            'tier1_ear_training_intermediate_levels' => '99',
            'tier1_ear_training_advanced_levels'     => '99',
        ];

        foreach ($updates as $key => $value) {
            GuestAccessSetting::set($key, $value);
        }

        // Clear all ContentAccessConfig caches so the new values take effect
        \App\Services\ContentAccessConfig::clearCache();
    }

    /**
     * Reverse the migrations — restore old guest access seeder defaults.
     */
    public function down(): void
    {
        $oldDefaults = [
            'tier1_ear_training_beginner_levels'     => '1',
            'tier1_ear_training_intermediate_levels' => '0',
            'tier1_ear_training_advanced_levels'     => '0',
        ];

        foreach ($oldDefaults as $key => $value) {
            GuestAccessSetting::set($key, $value);
        }

        \App\Services\ContentAccessConfig::clearCache();
    }
};
