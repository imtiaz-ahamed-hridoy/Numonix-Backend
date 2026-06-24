<?php

namespace App\Http\Controllers\API\Subscription;

use App\Http\Controllers\Controller;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Flutter-facing subscription management endpoints.
 *
 * Flutter handles RevenueCat SDK interactions client-side.
 * These endpoints let Flutter verify/sync subscription status
 * with the backend and query the current tier.
 */
class SubscriptionController extends Controller
{
    use ApiResponse;

    /**
     * GET /api/subscription/status
     *
     * Returns the current subscription status for the authenticated user.
     */
    public function status()
    {
        $user = Auth::user();

        return $this->success('Subscription status fetched.', [
            'subscription_tier'  => $user->getSubscriptionTier(),
            'is_subscribed'      => $user->hasActiveSubscription(),
            'plan_name'          => $user->plan_name,
            'next_billing_date'  => $user->next_billing_date?->toIso8601String(),
            'rc_customer_id'     => $user->rc_customer_id,
            'rc_entitlement'     => $user->rc_entitlement,
        ]);
    }

    /**
     * POST /api/subscription/verify
     *
     * Flutter sends the RevenueCat customer ID after a successful purchase.
     * Backend verifies via RevenueCat REST API and updates the user record.
     *
     * Request body: { "rc_customer_id": "..." }
     */
    public function verify(Request $request)
    {
        $validated = $request->validate([
            'rc_customer_id' => 'required|string|max:255',
        ]);

        $user = Auth::user();
        $rcCustomerId = $validated['rc_customer_id'];

        try {
            // Call RevenueCat REST API to get subscriber info
            $apiKey = config('services.revenuecat.api_key');

            if (!$apiKey) {
                Log::error('RevenueCat API key not configured');
                // Still save the RC customer ID for webhook processing
                $user->update(['rc_customer_id' => $rcCustomerId]);

                return $this->success('RevenueCat customer ID saved. Subscription will be verified via webhook.', [
                    'subscription_tier' => $user->getSubscriptionTier(),
                    'is_subscribed'     => $user->hasActiveSubscription(),
                    'verified_via'      => 'webhook_pending',
                ]);
            }

            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $apiKey,
                'Content-Type'  => 'application/json',
            ])->get("https://api.revenuecat.com/v1/subscribers/{$rcCustomerId}");

            if (!$response->successful()) {
                Log::warning('RevenueCat API call failed', [
                    'status' => $response->status(),
                    'body'   => $response->body(),
                ]);

                // Still save RC customer ID
                $user->update(['rc_customer_id' => $rcCustomerId]);

                return $this->success('RevenueCat customer ID saved. Could not verify subscription at this time.', [
                    'subscription_tier' => $user->getSubscriptionTier(),
                    'is_subscribed'     => $user->hasActiveSubscription(),
                    'verified_via'      => 'api_failed',
                ]);
            }

            $subscriber = $response->json('subscriber');
            $entitlements = $subscriber['entitlements'] ?? [];

            // Find active entitlements
            $activeTier = 'tier_1';
            $activeEntitlement = null;
            $expiresDate = null;

            foreach ($entitlements as $entitlementId => $entitlement) {
                if (isset($entitlement['expires_date'])) {
                    $expires = strtotime($entitlement['expires_date']);
                    if ($expires > time()) {
                        // Active entitlement
                        $mappedTier = $this->mapEntitlementToTier($entitlementId);
                        if ($this->tierRank($mappedTier) > $this->tierRank($activeTier)) {
                            $activeTier = $mappedTier;
                            $activeEntitlement = $entitlementId;
                            $expiresDate = $entitlement['expires_date'];
                        }
                    }
                } elseif (!isset($entitlement['unsubscribe_detected_at'])) {
                    // Lifetime / no expiry
                    $mappedTier = $this->mapEntitlementToTier($entitlementId);
                    if ($this->tierRank($mappedTier) > $this->tierRank($activeTier)) {
                        $activeTier = $mappedTier;
                        $activeEntitlement = $entitlementId;
                    }
                }
            }

            $user->update([
                'rc_customer_id'    => $rcCustomerId,
                'subscription_tier' => $activeTier,
                'is_subscribed'     => $activeTier !== 'tier_1',
                'rc_entitlement'    => $activeEntitlement,
                'plan_name'         => $activeTier !== 'tier_1' ? ucfirst(str_replace('_', ' ', $activeTier)) : null,
                'next_billing_date' => $expiresDate ? date('Y-m-d', strtotime($expiresDate)) : null,
            ]);

            return $this->success('Subscription verified successfully.', [
                'subscription_tier' => $user->getSubscriptionTier(),
                'is_subscribed'     => $user->hasActiveSubscription(),
                'plan_name'         => $user->plan_name,
                'next_billing_date' => $user->next_billing_date?->toIso8601String(),
                'verified_via'      => 'api',
            ]);

        } catch (\Exception $e) {
            Log::error('Subscription verification failed', ['error' => $e->getMessage()]);

            // Save RC customer ID so webhooks still work
            $user->update(['rc_customer_id' => $rcCustomerId]);

            return $this->error('Subscription verification failed. It will be updated automatically.', 500);
        }
    }

    /* ------------------------------------------------------------------
     * Helpers
     * ----------------------------------------------------------------*/

    /**
     * Map a RevenueCat entitlement ID to an internal tier.
     * Uses the DB-backed RevenueCatProduct config with hardcoded fallback.
     */
    private function mapEntitlementToTier(string $entitlementId): string
    {
        return \App\Models\RevenueCatProduct::entitlementToTier($entitlementId);
    }

    /**
     * Get the hierarchy rank for a tier.
     * Uses the DB-backed RevenueCatProduct config with hardcoded fallback.
     */
    private function tierRank(string $tier): int
    {
        return \App\Models\RevenueCatProduct::tierRank($tier);
    }
}
