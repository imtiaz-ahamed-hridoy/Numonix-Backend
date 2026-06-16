<?php

namespace App\Http\Controllers\API\Subscription;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Handles RevenueCat server-to-server webhooks.
 *
 * Configure in RevenueCat dashboard → Integrations → Webhooks:
 *   URL: https://your-domain.com/api/webhooks/revenuecat
 *   Authorization Header: Bearer {REVENUECAT_WEBHOOK_SECRET}
 *
 * @see https://www.revenuecat.com/docs/integrations/webhooks
 */
class RevenueCatWebhookController extends Controller
{
    use ApiResponse;

    /**
     * Map RevenueCat entitlement identifiers to internal tiers.
     * Adjust these to match your RevenueCat product configuration.
     */
    private const ENTITLEMENT_TO_TIER = [
        'tier_1_access' => 'tier_1',
        'tier_2_access' => 'tier_2',
        // Add more mappings as needed
    ];

    /**
     * POST /api/webhooks/revenuecat
     */
    public function handle(Request $request)
    {
        // Validate webhook secret
        $secret = config('services.revenuecat.webhook_secret');
        if ($secret) {
            $authHeader = $request->header('Authorization');
            $token = str_replace('Bearer ', '', $authHeader ?? '');

            if ($token !== $secret) {
                Log::warning('RevenueCat webhook: invalid authorization', [
                    'ip' => $request->ip(),
                ]);
                return response()->json(['message' => 'Unauthorized'], 401);
            }
        }

        $payload = $request->all();
        $event = $payload['event'] ?? [];
        $eventType = $event['type'] ?? null;

        Log::info('RevenueCat webhook received', [
            'type' => $eventType,
            'app_user_id' => $event['app_user_id'] ?? null,
        ]);

        if (!$eventType) {
            return response()->json(['message' => 'No event type'], 400);
        }

        // RevenueCat app_user_id should match our user ID
        $appUserId = $event['app_user_id'] ?? null;
        if (!$appUserId) {
            Log::warning('RevenueCat webhook: missing app_user_id');
            return response()->json(['message' => 'Missing app_user_id'], 400);
        }

        $user = User::find($appUserId);
        if (!$user) {
            // Try finding by RC customer ID
            $user = User::where('rc_customer_id', $appUserId)->first();
        }

        if (!$user) {
            Log::warning('RevenueCat webhook: user not found', ['app_user_id' => $appUserId]);
            return response()->json(['message' => 'User not found'], 200); // 200 so RC doesn't retry
        }

        match ($eventType) {
            'INITIAL_PURCHASE',
            'RENEWAL',
            'PRODUCT_CHANGE',
            'UNCANCELLATION'      => $this->handlePurchase($user, $event),

            'CANCELLATION',
            'EXPIRATION'          => $this->handleExpiration($user, $event),

            'BILLING_ISSUE_DETECTED' => $this->handleBillingIssue($user, $event),

            default => Log::info('RevenueCat webhook: unhandled event type', ['type' => $eventType]),
        };

        return response()->json(['message' => 'Webhook processed'], 200);
    }

    /* ------------------------------------------------------------------
     * Event handlers
     * ----------------------------------------------------------------*/

    private function handlePurchase(User $user, array $event): void
    {
        $entitlementId = $this->extractEntitlementId($event);
        $tier = self::ENTITLEMENT_TO_TIER[$entitlementId] ?? 'tier_1';

        $expiresAt = $event['expiration_at_ms'] ?? null;

        $user->update([
            'subscription_tier' => $tier,
            'is_subscribed'     => true,
            'plan_name'         => ucfirst(str_replace('_', ' ', $tier)),
            'rc_customer_id'    => $event['app_user_id'] ?? $user->rc_customer_id,
            'rc_entitlement'    => $entitlementId,
            'next_billing_date' => $expiresAt ? date('Y-m-d', $expiresAt / 1000) : null,
        ]);

        Log::info('RevenueCat: subscription activated', [
            'user_id' => $user->id,
            'tier'    => $tier,
        ]);
    }

    private function handleExpiration(User $user, array $event): void
    {
        $user->update([
            'subscription_tier' => 'free',
            'is_subscribed'     => false,
            'plan_name'         => null,
            'rc_entitlement'    => null,
            'next_billing_date' => null,
        ]);

        Log::info('RevenueCat: subscription expired/cancelled', [
            'user_id' => $user->id,
        ]);
    }

    private function handleBillingIssue(User $user, array $event): void
    {
        Log::warning('RevenueCat: billing issue detected', [
            'user_id' => $user->id,
        ]);

        // Optionally send a notification to the user
        try {
            $user->notify(new \App\Notifications\AppNotification(
                'Billing Issue',
                'There was an issue with your subscription payment. Please update your payment method.',
                ['user_id' => $user->id],
                'billing_issue'
            ));
        } catch (\Exception $e) {
            Log::error('Failed to send billing issue notification', ['error' => $e->getMessage()]);
        }
    }

    /* ------------------------------------------------------------------
     * Helpers
     * ----------------------------------------------------------------*/

    /**
     * Extract the first entitlement identifier from the webhook event.
     */
    private function extractEntitlementId(array $event): ?string
    {
        // RevenueCat v4 webhook format
        $entitlementIds = $event['entitlement_ids'] ?? $event['entitlement_id'] ?? [];

        if (is_string($entitlementIds)) {
            return $entitlementIds;
        }

        if (is_array($entitlementIds) && !empty($entitlementIds)) {
            return $entitlementIds[0];
        }

        // Fallback: try product_id
        return $event['product_id'] ?? null;
    }
}
