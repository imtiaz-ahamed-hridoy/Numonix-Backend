<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Database-backed RevenueCat product/entitlement configuration.
 *
 * Maps RevenueCat entitlement identifiers (e.g. tier_1_access)
 * to internal subscription tiers with a hierarchy rank.
 *
 * Data is cached to avoid repeated DB lookups.
 */
class RevenueCatProduct extends Model
{
    protected $fillable = [
        'entitlement_id',
        'tier',
        'rank',
        'display_name',
        'is_active',
    ];

    protected $casts = [
        'rank'      => 'integer',
        'is_active' => 'boolean',
    ];

    /**
     * Cache TTL in seconds (1 hour).
     */
    private const CACHE_TTL = 3600;

    /**
     * Hardcoded fallback mappings used when the DB table is empty
     * (e.g. before migration has run).
     */
    private const FALLBACK_MAPPINGS = [
        'tier_1_access' => ['tier' => 'tier_1', 'rank' => 1, 'display_name' => 'Tier 1'],
        'tier_2_access' => ['tier' => 'tier_2', 'rank' => 2, 'display_name' => 'Tier 2'],
        'tier_3_access' => ['tier' => 'tier_3', 'rank' => 3, 'display_name' => 'Tier 3'],
    ];

    /**
     * Get all active products, keyed by entitlement_id, with caching.
     *
     * @return array<string, array{tier: string, rank: int, display_name: string}>
     */
    public static function getAllMappings(): array
    {
        return Cache::remember('revenuecat_product_mappings', self::CACHE_TTL, function () {
            $products = static::where('is_active', true)->get();

            if ($products->isEmpty()) {
                return self::FALLBACK_MAPPINGS;
            }

            return $products->keyBy('entitlement_id')->map(fn ($p) => [
                'tier'         => $p->tier,
                'rank'         => $p->rank,
                'display_name' => $p->display_name ?? $p->tier,
            ])->all();
        });
    }

    /**
     * Map a RevenueCat entitlement ID to the internal tier string.
     */
    public static function entitlementToTier(string $entitlementId): string
    {
        $mappings = self::getAllMappings();

        return $mappings[$entitlementId]['tier'] ?? 'tier_1';
    }

    /**
     * Get the hierarchy rank for a given tier.
     */
    public static function tierRank(string $tier): int
    {
        static $rankMap = null;

        if ($rankMap === null) {
            $rankMap = collect(self::getAllMappings())
                ->pluck('rank', 'tier')
                ->all();
        }

        return $rankMap[$tier] ?? 0;
    }

    /**
     * Clear the cache (call after admin updates products).
     */
    public static function clearCache(): void
    {
        Cache::forget('revenuecat_product_mappings');
    }
}
