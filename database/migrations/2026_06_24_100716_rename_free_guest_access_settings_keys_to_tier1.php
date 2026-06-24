<?php

use App\Models\GuestAccessSetting;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Key mapping: old 'free_*' key → new 'tier1_*' key.
     */
    private array $keyMap = [
        'free_limit_lesson'                 => 'tier1_limit_lesson',
        'free_limit_core_theory'            => 'tier1_limit_core_theory',
        'free_limit_advanced_insight'       => 'tier1_limit_advanced_insight',
        'free_limit_case_study'             => 'tier1_limit_case_study',
        'free_limit_fnh_architecture'       => 'tier1_limit_fnh_architecture',
        'free_ear_training_beginner_levels'     => 'tier1_ear_training_beginner_levels',
        'free_ear_training_intermediate_levels' => 'tier1_ear_training_intermediate_levels',
        'free_ear_training_advanced_levels'     => 'tier1_ear_training_advanced_levels',
    ];

    /**
     * Run the migrations: rename free_* settings keys to tier1_*.
     */
    public function up(): void
    {
        foreach ($this->keyMap as $oldKey => $newKey) {
            $value = GuestAccessSetting::get($oldKey, null);

            if ($value !== null) {
                GuestAccessSetting::set($newKey, $value);
                GuestAccessSetting::where('key', $oldKey)->delete();
            }
        }

        GuestAccessSetting::clearCache();
    }

    /**
     * Reverse the migrations: revert tier1_* keys back to free_*.
     */
    public function down(): void
    {
        foreach ($this->keyMap as $oldKey => $newKey) {
            $value = GuestAccessSetting::get($newKey, null);

            if ($value !== null) {
                GuestAccessSetting::set($oldKey, $value);
                GuestAccessSetting::where('key', $newKey)->delete();
            }
        }

        GuestAccessSetting::clearCache();
    }
};
