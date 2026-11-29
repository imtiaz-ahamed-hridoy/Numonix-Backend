<?php

namespace App\Enums;

use Illuminate\Support\Facades\Log;

/**
 * SubscriptionTier — Single source of truth for all tier display labels.
 *
 * ARCHITECTURE NOTE (read before changing anything here):
 * -------------------------------------------------------
 * The internal wire slugs ('tier_1', 'tier_2', 'tier_3') are FIXED and
 * hardcoded in the Flutter mobile app (subscription_status_res_model.dart,
 * commit 41d03c1). These slugs are stored in the users.subscription_tier
 * DB column (ENUM) and transmitted via the /api/subscription/status JSON
 * response field 'subscription_tier'.
 *
 * DO NOT rename the enum string values ('tier_1', 'tier_2', 'tier_3') without
 * a coordinated mobile app release that also updates subscription_status_res_model.dart.
 *
 * To rename a PUBLIC display label (e.g., change 'Tier 1' to 'Level 1'),
 * edit ONLY the cases in resolveLabel() below. Zero other files need touching.
 *
 * The 4 canonical public labels are:
 *   Foundation (Free)  — unsubscribed / tier_1 fallback
 *   Tier 1             — tier_2 (standard subscriber)
 *   Tier 2             — tier_3 non-founder
 *   Tier 2 (Founder)   — tier_3 + is_founder + active trial or converted
 */
enum SubscriptionTier: string
{
    case Foundation = 'tier_1';
    case Tier1      = 'tier_2';
    case Tier2      = 'tier_3';

    /**
     * Return the base display label (without founder distinction).
     */
    public function label(): string
    {
        return match ($this) {
            self::Foundation => 'Foundation (Free)',
            self::Tier1      => 'Tier 1',
            self::Tier2      => 'Tier 2',
        };
    }

    /**
     * Resolve the full display label, accounting for Founder status.
     *
     * @param string|null $slug      DB wire value: 'tier_1', 'tier_2', 'tier_3', or null
     * @param bool        $isFounder Whether the user has is_founder = true
     * @param bool        $isActive  Whether founder trial is active OR founder_converted_at is set
     */
    public static function resolveLabel(?string $slug, bool $isFounder = false, bool $isActive = false): string
    {
        $tier = self::tryFrom($slug ?? '');

        if ($tier === null) {
            if ($slug !== null && $slug !== '') {
                Log::warning('Unexpected subscription_tier encountered; falling back to Foundation (Free)', [
                    'slug' => $slug,
                ]);
            }

            return self::Foundation->label(); // safe fallback for dirty / null data
        }

        if ($tier === self::Tier2 && $isFounder && $isActive) {
            return 'Tier 2 (Founder)';
        }

        return $tier->label();
    }

    /**
     * Parse a slug, defaulting to Foundation for unknown / null input.
     */
    public static function fromSlugOrDefault(?string $slug): self
    {
        return self::tryFrom($slug ?? '') ?? self::Foundation;
    }
}
