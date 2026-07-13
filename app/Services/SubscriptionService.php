<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\Interfaces\RevenueCatProductRepositoryInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Service layer for subscription management.
 *
 * Provides subscription status retrieval and RevenueCat-based
 * entitlement verification and tier mapping.
 */
class SubscriptionService
{
    protected RevenueCatProductRepositoryInterface $productRepository;

    public function __construct(RevenueCatProductRepositoryInterface $productRepository)
    {
        $this->productRepository = $productRepository;
    }

    /**
     * Retrieve the current subscription status for a user.
     *
     * @param  User  $user
     * @return array{subscription_tier: string, is_subscribed: bool, plan_name: string|null, next_billing_date: string|null, rc_customer_id: string|null, rc_entitlement: string|null}
     */
    public function getStatus($user): array
    {
        return [
            'subscription_tier' => $user->getSubscriptionTier(),
            'is_subscribed' => $user->hasActiveSubscription(),
            'plan_name' => $user->plan_name,
            'next_billing_date' => $user->next_billing_date?->toIso8601String(),
            'rc_customer_id' => $user->rc_customer_id,
            'rc_entitlement' => $user->rc_entitlement,
        ];
    }

    /**
     * Verify a user's subscription by fetching their entitlements
     * from the RevenueCat API and updating the local user record.
     *
     * Falls back to marking the customer ID locally if the API key
     * is not configured or the API call fails.
     *
     * @param  User  $user
     * @return array{subscription_tier: string, is_subscribed: bool, verified_via: string, plan_name?: string, next_billing_date?: string}
     */
    public function verify($user, string $rcCustomerId): array
    {
        try {
            $apiKey = config('services.revenuecat.api_key');

            if (! $apiKey) {
                Log::error('RevenueCat API key not configured');
                $user->update(['rc_customer_id' => $rcCustomerId]);

                return [
                    'subscription_tier' => $user->getSubscriptionTier(),
                    'is_subscribed' => $user->hasActiveSubscription(),
                    'verified_via' => 'webhook_pending',
                ];
            }

            $response = Http::withHeaders([
                'Authorization' => 'Bearer '.$apiKey,
                'Content-Type' => 'application/json',
            ])->get("https://api.revenuecat.com/v1/subscribers/{$rcCustomerId}");

            if (! $response->successful()) {
                Log::warning('RevenueCat API call failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                $user->update(['rc_customer_id' => $rcCustomerId]);

                return [
                    'subscription_tier' => $user->getSubscriptionTier(),
                    'is_subscribed' => $user->hasActiveSubscription(),
                    'verified_via' => 'api_failed',
                ];
            }

            $subscriber = $response->json('subscriber');
            $entitlements = $subscriber['entitlements'] ?? [];

            $activeTier = 'tier_1';
            $activeEntitlement = null;
            $expiresDate = null;

            foreach ($entitlements as $entitlementId => $entitlement) {
                if (isset($entitlement['expires_date'])) {
                    $expires = strtotime($entitlement['expires_date']);
                    if ($expires > time()) {
                        $mappedTier = $this->mapEntitlementToTier($entitlementId);
                        if ($this->tierRank($mappedTier) > $this->tierRank($activeTier)) {
                            $activeTier = $mappedTier;
                            $activeEntitlement = $entitlementId;
                            $expiresDate = $entitlement['expires_date'];
                        }
                    }
                } elseif (! isset($entitlement['unsubscribe_detected_at'])) {
                    $mappedTier = $this->mapEntitlementToTier($entitlementId);
                    if ($this->tierRank($mappedTier) > $this->tierRank($activeTier)) {
                        $activeTier = $mappedTier;
                        $activeEntitlement = $entitlementId;
                    }
                }
            }

            $user->update([
                'rc_customer_id' => $rcCustomerId,
                'subscription_tier' => $activeTier,
                'is_subscribed' => $activeTier !== 'tier_1',
                'rc_entitlement' => $activeEntitlement,
                'plan_name' => $activeTier !== 'tier_1' ? ucfirst(str_replace('_', ' ', $activeTier)) : null,
                'next_billing_date' => $expiresDate ? date('Y-m-d', strtotime($expiresDate)) : null,
            ]);

            return [
                'subscription_tier' => $user->getSubscriptionTier(),
                'is_subscribed' => $user->hasActiveSubscription(),
                'plan_name' => $user->plan_name,
                'next_billing_date' => $user->next_billing_date?->toIso8601String(),
                'verified_via' => 'api',
            ];

        } catch (\Throwable $e) {
            Log::error('Subscription verification failed', ['error' => $e->getMessage()]);
            $user->update(['rc_customer_id' => $rcCustomerId]);
            throw $e;
        }
    }

    /**
     * Map a RevenueCat entitlement ID to a local subscription tier string.
     */
    private function mapEntitlementToTier(string $entitlementId): string
    {
        return $this->productRepository->entitlementToTier($entitlementId);
    }

    /**
     * Get the numeric ranking of a subscription tier (higher = more access).
     */
    private function tierRank(string $tier): int
    {
        return $this->productRepository->tierRank($tier);
    }
}
