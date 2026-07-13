<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\AppNotification;
use App\Repositories\Interfaces\RevenueCatProductRepositoryInterface;
use App\Repositories\Interfaces\UserRepositoryInterface;
use Illuminate\Support\Facades\Log;

/**
 * Service layer for RevenueCat webhook processing.
 *
 * Handles webhook authorization, user lookup, and event processing
 * including purchases, renewals, cancellations, expirations, and
 * billing issues.
 */
class RevenueCatWebhookService
{
    protected UserRepositoryInterface $userRepository;
    protected RevenueCatProductRepositoryInterface $productRepository;

    public function __construct(
        UserRepositoryInterface $userRepository,
        RevenueCatProductRepositoryInterface $productRepository,
    ) {
        $this->userRepository = $userRepository;
        $this->productRepository = $productRepository;
    }

    /**
     * Verify the webhook authorization header.
     */
    public function verifyAuthorization(?string $authHeader): bool
    {
        $secret = config('services.revenuecat.webhook_secret');

        if (! $secret) {
            return true; // No secret configured — skip verification
        }

        $token = str_replace('Bearer ', '', $authHeader ?? '');

        return $token === $secret;
    }

    /**
     * Find the user matching the webhook event's app_user_id.
     */
    public function findUser(string $appUserId): ?User
    {
        // Try by ID first (RevenueCat uses user ID as app_user_id)
        $userId = is_numeric($appUserId) ? (int) $appUserId : null;
        $user = $userId ? $this->userRepository->findById($userId) : null;

        if (! $user) {
            $user = $this->userRepository->findByRcCustomerId($appUserId);
        }

        return $user;
    }

    /**
     * Process a webhook event based on its type.
     */
    public function processEvent(string $eventType, User $user, array $event): void
    {
        match ($eventType) {
            'INITIAL_PURCHASE',
            'RENEWAL',
            'PRODUCT_CHANGE',
            'UNCANCELLATION' => $this->handlePurchase($user, $event),

            'CANCELLATION',
            'EXPIRATION' => $this->handleExpiration($user, $event),

            'BILLING_ISSUE_DETECTED' => $this->handleBillingIssue($user, $event),

            default => Log::info('RevenueCat webhook: unhandled event type', ['type' => $eventType]),
        };
    }

    /**
     * Handle a purchase event (initial purchase, renewal, product change, uncancellation).
     *
     * Updates the user's subscription tier, entitlement, and billing date
     * based on the RevenueCat event data.
     *
     * @param  User  $user  The user to update
     * @param  array  $event  The RevenueCat webhook event payload
     */
    private function handlePurchase(User $user, array $event): void
    {
        $entitlementId = $this->extractEntitlementId($event);
        $tier = $this->productRepository->entitlementToTier($entitlementId);
        $expiresAt = $event['expiration_at_ms'] ?? null;

        $this->userRepository->update($user, [
            'subscription_tier' => $tier,
            'is_subscribed' => true,
            'plan_name' => ucfirst(str_replace('_', ' ', $tier)),
            'rc_customer_id' => $event['app_user_id'] ?? $user->rc_customer_id,
            'rc_entitlement' => $entitlementId,
            'next_billing_date' => $expiresAt ? date('Y-m-d', $expiresAt / 1000) : null,
        ]);

        Log::info('RevenueCat: subscription activated', [
            'user_id' => $user->id,
            'tier' => $tier,
        ]);
    }

    /**
     * Handle a cancellation or expiration event.
     *
     * Resets the user's subscription to tier_1 (free) and clears
     * subscription metadata.
     *
     * @param  User  $user  The user to update
     * @param  array  $event  The RevenueCat webhook event payload
     */
    private function handleExpiration(User $user, array $event): void
    {
        $this->userRepository->update($user, [
            'subscription_tier' => 'tier_1',
            'is_subscribed' => false,
            'plan_name' => null,
            'rc_entitlement' => null,
            'next_billing_date' => null,
        ]);

        Log::info('RevenueCat: subscription expired/cancelled', [
            'user_id' => $user->id,
        ]);
    }

    /**
     * Handle a billing issue detected event.
     *
     * Logs the issue and sends a push notification to the user
     * informing them to update their payment method.
     *
     * @param  User  $user  The affected user
     * @param  array  $event  The RevenueCat webhook event payload
     */
    private function handleBillingIssue(User $user, array $event): void
    {
        Log::warning('RevenueCat: billing issue detected', [
            'user_id' => $user->id,
        ]);

        try {
            $user->notify(new AppNotification(
                'Billing Issue',
                'There was an issue with your subscription payment. Please update your payment method.',
                ['user_id' => $user->id],
                'billing_issue'
            ));
        } catch (\Throwable $e) {
            Log::error('Failed to send billing issue notification', ['error' => $e->getMessage()]);
        }
    }

    /**
     * Extract the entitlement ID from a RevenueCat webhook event.
     *
     * Supports multiple event key formats (entitlement_ids, entitlement_id,
     * or falls back to product_id).
     *
     * @param  array  $event  The RevenueCat webhook event payload
     * @return string|null  The extracted entitlement ID or null
     */
    private function extractEntitlementId(array $event): ?string
    {
        $entitlementIds = $event['entitlement_ids'] ?? $event['entitlement_id'] ?? [];

        if (is_string($entitlementIds)) {
            return $entitlementIds;
        }

        if (is_array($entitlementIds) && ! empty($entitlementIds)) {
            return $entitlementIds[0];
        }

        return $event['product_id'] ?? null;
    }
}
