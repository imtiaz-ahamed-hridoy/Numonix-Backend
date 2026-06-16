<?php

namespace App\Services;

use App\Models\EarTrainingLevel;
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
 * ALL free-tier limits are codified here so controllers never hard-code
 * business rules.  When the client changes limits, only this file changes.
 */
class ContentAccessConfig
{
    /* ------------------------------------------------------------------
     * Free-tier item limits (sort_order-based)
     *
     * The value is the maximum number of items that are unlocked for free
     * users (sorted by sort_order ASC, id ASC).  0 = fully locked.
     * ----------------------------------------------------------------*/
    public const FREE_LIMITS = [
        'lesson'           => 5,  // Lessons 1–5 unlocked
        'core_theory'      => 4,  // Chapters 1–4 unlocked
        'case_study'       => 2,  // Case Studies 1–2 unlocked
        'fnh_architecture' => 1,  // FNH item 1.1 unlocked
        'advanced_insight' => 0,  // Fully locked; listing hidden for free users
    ];

    /**
     * Ear Training: free users get Beginner Levels 1 & 2.
     * The level field value "beginner" + first N rows (by id ASC).
     */
    public const FREE_EAR_TRAINING_BEGINNER_LEVELS = 2;

    /**
     * Whether the listing itself should be hidden for free users.
     * Advanced Insights hides the listing entirely (titles not shown).
     */
    public const HIDDEN_CATEGORIES = [
        'advanced_insight',
    ];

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

        $category = $learning->category;
        $limit = self::FREE_LIMITS[$category] ?? 0;
        $isHidden = in_array($category, self::HIDDEN_CATEGORIES, true);

        // Advanced Insights: fully locked + hidden listing for free users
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

        $difficulty = strtolower($level->level ?? '');

        // Intermediate / Advanced → fully locked, hide their quizzes listing
        if (in_array($difficulty, ['intermediate', 'advanced'], true)) {
            return [
                'is_locked'           => true,
                'lock_reason'         => 'subscription_required',
                'is_guest_accessible' => false,
                'hide_sublisting'     => true,
            ];
        }

        // Beginner within free limit
        if ($positionInDifficulty <= self::FREE_EAR_TRAINING_BEGINNER_LEVELS) {
            return [
                'is_locked'           => false,
                'lock_reason'         => null,
                'is_guest_accessible' => true,
                'hide_sublisting'     => false,
            ];
        }

        // Beginner beyond free limit
        return [
            'is_locked'           => true,
            'lock_reason'         => 'free_tier_limit',
            'is_guest_accessible' => false,
            'hide_sublisting'     => false,
        ];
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
