<?php

namespace App\Services;

use App\Models\EarTrainingLevel;
use App\Models\GuestAccessSetting;
use App\Models\Learning;
use App\Models\User;

/**
 * Central source-of-truth for content access / gating rules.
 *
 * The client spec defines:
 *  - Guest = unregistered user = Free tier
 *  - Registered free user = same access as guest
 *  - Tier 1 / Tier 2 = unlocked via subscription (RevenueCat)
 *
 * ALL free-tier limits are now loaded from the database (guest_access_settings
 * table) so admins can change them via the dashboard without code deployment.
 * The previous hardcoded constants serve as fallback defaults.
 */
class ContentAccessConfig
{
    /* ------------------------------------------------------------------
     * Per-request in-memory cache (avoids repeated DB/Redis lookups)
     * ----------------------------------------------------------------*/
    private static ?array $freeLimitsCache = null;
    private static ?int $freeEarTrainingCache = null;
    private static ?int $freeEarTrainingIntermediateCache = null;
    private static ?int $freeEarTrainingAdvancedCache = null;
    private static ?array $hiddenCategoriesCache = null;

    /**
     * Categories where access is controlled via group-level is_premium
     * (from learning_groups table) instead of per-item position limits.
     */
    private const GROUP_GATED_CATEGORIES = ['case_study', 'fnh_architecture'];

    private const DEFAULT_FREE_LIMITS = [
        'lesson'           => 5,
        'core_theory'      => 4,
        'case_study'       => 2,
        'fnh_architecture' => 1,
        'advanced_insight' => 0,
    ];

    private const DEFAULT_FREE_EAR_TRAINING_BEGINNER_LEVELS = 2;

    private const DEFAULT_HIDDEN_CATEGORIES = [
        'advanced_insight',
    ];

    /* ------------------------------------------------------------------
     * Dynamic getters (DB-backed with fallback)
     * ----------------------------------------------------------------*/

    /**
     * Get the free-tier item limits from DB settings.
     */
    public static function getFreeLimits(): array
    {
        if (self::$freeLimitsCache !== null) {
            return self::$freeLimitsCache;
        }

        return self::$freeLimitsCache = [
            'lesson'           => GuestAccessSetting::getInt('free_limit_lesson', self::DEFAULT_FREE_LIMITS['lesson']),
            'core_theory'      => GuestAccessSetting::getInt('free_limit_core_theory', self::DEFAULT_FREE_LIMITS['core_theory']),
            'case_study'       => GuestAccessSetting::getInt('free_limit_case_study', self::DEFAULT_FREE_LIMITS['case_study']),
            'fnh_architecture' => GuestAccessSetting::getInt('free_limit_fnh_architecture', self::DEFAULT_FREE_LIMITS['fnh_architecture']),
            'advanced_insight' => GuestAccessSetting::getInt('free_limit_advanced_insight', self::DEFAULT_FREE_LIMITS['advanced_insight']),
        ];
    }

    /**
     * Get the number of free beginner ear training levels.
     */
    public static function getFreeEarTrainingBeginnerLevels(): int
    {
        if (self::$freeEarTrainingCache !== null) {
            return self::$freeEarTrainingCache;
        }

        return self::$freeEarTrainingCache = GuestAccessSetting::getInt(
            'free_ear_training_beginner_levels',
            self::DEFAULT_FREE_EAR_TRAINING_BEGINNER_LEVELS
        );
    }

    /**
     * Get the number of free intermediate ear training levels.
     */
    public static function getFreeEarTrainingIntermediateLevels(): int
    {
        if (self::$freeEarTrainingIntermediateCache !== null) {
            return self::$freeEarTrainingIntermediateCache;
        }

        return self::$freeEarTrainingIntermediateCache = GuestAccessSetting::getInt(
            'free_ear_training_intermediate_levels',
            0
        );
    }

    /**
     * Get the number of free advanced ear training levels.
     */
    public static function getFreeEarTrainingAdvancedLevels(): int
    {
        if (self::$freeEarTrainingAdvancedCache !== null) {
            return self::$freeEarTrainingAdvancedCache;
        }

        return self::$freeEarTrainingAdvancedCache = GuestAccessSetting::getInt(
            'free_ear_training_advanced_levels',
            0
        );
    }

    /**
     * Get the list of categories hidden from free/guest users.
     */
    public static function getHiddenCategories(): array
    {
        if (self::$hiddenCategoriesCache !== null) {
            return self::$hiddenCategoriesCache;
        }

        return self::$hiddenCategoriesCache = GuestAccessSetting::getArray(
            'hidden_categories',
            self::DEFAULT_HIDDEN_CATEGORIES
        );
    }

    /* ------------------------------------------------------------------
     * Learning access
     * ----------------------------------------------------------------*/

    /**
     * Determine whether a Learning is accessible to a given user.
     *
     * @param  Learning    $learning     The learning item
     * @param  User|null   $user         Authenticated user, or null for guest
     * @param  int         $positionInCategory  1-based position within its category
     * @return array{is_locked: bool, lock_reason: string|null, is_guest_accessible: bool, is_hidden: bool}
     */
    public static function isLearningAccessible(
        Learning $learning,
        ?User $user,
        int $positionInCategory
    ): array {
        $tier = self::resolveUserTier($user);

        // Subscribed users have full access
        if ($tier !== 'free') {
            return [
                'is_locked'           => false,
                'lock_reason'         => null,
                'is_guest_accessible' => false,
                'is_hidden'           => false,
            ];
        }

        // Per-item admin override: if explicitly set, it takes priority
        if ($learning->is_guest_accessible === true) {
            return [
                'is_locked'           => false,
                'lock_reason'         => null,
                'is_guest_accessible' => true,
                'is_hidden'           => false,
            ];
        }

        if ($learning->is_guest_accessible === false) {
            return [
                'is_locked'           => true,
                'lock_reason'         => 'admin_restricted',
                'is_guest_accessible' => false,
                'is_hidden'           => false,
            ];
        }

        // Category-level rules (is_guest_accessible is null → use limits)
        $category       = $learning->category;
        $freeLimits     = self::getFreeLimits();
        $hiddenCategories = self::getHiddenCategories();
        $isHidden = in_array($category, $hiddenCategories, true);

        // Group-gated categories (case_study, fnh_architecture):
        // Check the learning's group-level is_premium instead of position limit.
        if (in_array($category, self::GROUP_GATED_CATEGORIES, true)) {
            $group = $learning->group;
            $groupIsPremium = $group ? $group->is_premium : false;

            if ($groupIsPremium) {
                return [
                    'is_locked'           => true,
                    'lock_reason'         => 'subscription_required',
                    'is_guest_accessible' => false,
                    'is_hidden'           => false,
                ];
            }

            // Group is free → accessible
            return [
                'is_locked'           => false,
                'lock_reason'         => null,
                'is_guest_accessible' => true,
                'is_hidden'           => false,
            ];
        }

        $limit    = $freeLimits[$category] ?? 0;

        // Fully locked categories (limit = 0)
        if ($limit === 0) {
            return [
                'is_locked'           => true,
                'lock_reason'         => 'subscription_required',
                'is_guest_accessible' => false,
                'is_hidden'           => $isHidden,
            ];
        }

        // Within free limit → accessible
        if ($positionInCategory <= $limit) {
            return [
                'is_locked'           => false,
                'lock_reason'         => null,
                'is_guest_accessible' => true,
                'is_hidden'           => false,
            ];
        }

        // Beyond free limit → locked
        return [
            'is_locked'           => true,
            'lock_reason'         => 'free_tier_limit',
            'is_guest_accessible' => false,
            'is_hidden'           => false,
        ];
    }

    /* ------------------------------------------------------------------
     * Ear Training access
     * ----------------------------------------------------------------*/

    /**
     * Determine whether an Ear Training Level is accessible.
     *
     * Free users get Beginner Levels 1 & 2 only.
     * Intermediate and Advanced are fully locked with hide_sublisting.
     *
     * @param  EarTrainingLevel $level
     * @param  User|null        $user
     * @param  int              $positionInDifficulty  1-based position within
     *                                                  the same difficulty tier
     * @return array{is_locked: bool, lock_reason: string|null, is_guest_accessible: bool, hide_sublisting: bool}
     */
    public static function isEarTrainingLevelAccessible(
        EarTrainingLevel $level,
        ?User $user,
        int $positionInDifficulty
    ): array {
        $tier = self::resolveUserTier($user);

        // Subscribed users have full access
        if ($tier !== 'free') {
            return [
                'is_locked'           => false,
                'lock_reason'         => null,
                'is_guest_accessible' => false,
                'hide_sublisting'     => false,
            ];
        }

        // Per-item admin override
        if ($level->is_guest_accessible === true) {
            return [
                'is_locked'           => false,
                'lock_reason'         => null,
                'is_guest_accessible' => true,
                'hide_sublisting'     => false,
            ];
        }

        if ($level->is_guest_accessible === false) {
            return [
                'is_locked'           => true,
                'lock_reason'         => 'admin_restricted',
                'is_guest_accessible' => false,
                'hide_sublisting'     => true,
            ];
        }

        // ─── Per-level is_premium check ────────────────────────────────
        // If the level is explicitly marked as premium, it's locked.
        // If the level is explicitly NOT premium (false), it's free — overrides tier toggle.
        if ($level->is_premium === true) {
            return [
                'is_locked'           => true,
                'lock_reason'         => 'subscription_required',
                'is_guest_accessible' => false,
                'hide_sublisting'     => true,
            ];
        }

        if ($level->is_premium === false) {
            // Explicitly marked as free — overrides tier toggle
            return [
                'is_locked'           => false,
                'lock_reason'         => null,
                'is_guest_accessible' => true,
                'hide_sublisting'     => false,
            ];
        }

        // Category-level rules (is_premium is null — use toggles)
        $difficulty = strtolower($level->level ?? '');

        // Determine free limit for this difficulty
        $freeLimit = match ($difficulty) {
            'beginner'     => self::getFreeEarTrainingBeginnerLevels(),
            'intermediate' => self::getFreeEarTrainingIntermediateLevels(),
            'advance'      => self::getFreeEarTrainingAdvancedLevels(),
            default        => 0,
        };

        // Toggle-based access: any value > 0 means ALL levels in this tier are unlocked
        if ($freeLimit > 0) {
            return [
                'is_locked'           => false,
                'lock_reason'         => null,
                'is_guest_accessible' => true,
                'hide_sublisting'     => false,
            ];
        }

        // Locked tier (limit = 0), hide sublisting for intermediate/advanced
        return [
            'is_locked'           => true,
            'lock_reason'         => 'subscription_required',
            'is_guest_accessible' => false,
            'hide_sublisting'     => !in_array($difficulty, ['beginner'], true),
        ];
    }

    /**
     * Determine whether an ear training difficulty tier is marked as premium.
     * A tier is premium when its free-limit setting is 0 (locked).
     *
     * @param  string $difficulty  'beginner', 'intermediate', or 'advance'
     * @return bool
     */
    public static function isEarTrainingLevelPremium(string $difficulty): bool
    {
        $freeLimit = match (strtolower($difficulty)) {
            'beginner'     => self::getFreeEarTrainingBeginnerLevels(),
            'intermediate' => self::getFreeEarTrainingIntermediateLevels(),
            'advance'      => self::getFreeEarTrainingAdvancedLevels(),
            default        => 0,
        };

        // A tier is premium when its setting is 0 (locked for free users)
        return $freeLimit === 0;
    }

    /* ------------------------------------------------------------------
     * Helpers
     * ----------------------------------------------------------------*/

    /**
     * Resolve the effective subscription tier for a user (or guest).
     */
    public static function resolveUserTier(?User $user): string
    {
        if (!$user) {
            return 'free';
        }

        return $user->getSubscriptionTier();
    }
}
