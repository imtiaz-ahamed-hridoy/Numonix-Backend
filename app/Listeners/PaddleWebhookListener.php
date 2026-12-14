<?php

namespace App\Listeners;

use App\Enums\SubscriptionTier;
use App\Mail\FounderConversionWelcomeEmail;
use App\Models\EmailLog;
use App\Models\User;
use App\Services\PaddleService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Laravel\Paddle\Cashier;
use Laravel\Paddle\Events\WebhookReceived;

/**
 * Handles all Paddle Billing v2 webhooks received via Laravel Cashier:
 *
 * - subscription.created / subscription.activated
 * - subscription.updated (tier changes, renewals, pause/cancellation)
 * - subscription.canceled (drops access to Foundation; Founder-rate revocation follows cancellation/refund rules)
 * - subscription.past_due (logs payment issue cleanly without granting new access)
 * - transaction.completed (initial paid Founder conversion OR standard subscription payment/renewal)
 * - transaction.payment_failed (logs failed payment without activating subscription)
 * - adjustment.created / adjustment.updated (tracks only qualifying approved full Founder refunds)
 */
class PaddleWebhookListener
{
    protected PaddleService $paddleService;

    public function __construct(PaddleService $paddleService)
    {
        $this->paddleService = $paddleService;
    }

    public function handle(WebhookReceived $event): void
    {
        $payload = $event->payload;
        $eventType = $payload['event_type'] ?? null;

        Log::info("Paddle Webhook Received: {$eventType}", [
            'event_id' => $payload['event_id'] ?? null,
            'event_type' => $eventType,
        ]);

        if (! $eventType) {
            return;
        }

        switch ($eventType) {
            case 'subscription.created':
            case 'subscription.activated':
                $this->handleSubscriptionCreated($payload);
                break;
            case 'subscription.updated':
                $this->handleSubscriptionUpdated($payload);
                break;
            case 'subscription.canceled':
                $this->handleSubscriptionCancelled($payload);
                break;
            case 'subscription.past_due':
                $this->handleSubscriptionPastDue($payload);
                break;
            case 'transaction.completed':
                $this->handleTransactionCompleted($payload);
                break;
            case 'transaction.payment_failed':
                $this->handleTransactionPaymentFailed($payload);
                break;
            case 'adjustment.created':
            case 'adjustment.updated':
                $this->handleAdjustment($payload);
                break;
        }
    }

    /**
     * Resolve a local User only from Paddle's stable customer ID or our custom
     * user ID. Email is deliberately not an identity fallback: a delayed event
     * for a deleted account must not attach billing state to a later account
     * created with the same email address.
     */
    protected function resolveUser(array $data): ?User
    {
        $customer = is_array($data['customer'] ?? null) ? $data['customer'] : [];
        $customerId = $data['customer_id'] ?? ($customer['id'] ?? null);
        $customData = is_array($data['custom_data'] ?? null) ? $data['custom_data'] : [];
        $rawUserId = $customData['user_id'] ?? null;
        $userId = (is_int($rawUserId) && $rawUserId > 0)
            || (is_string($rawUserId) && ctype_digit($rawUserId) && (int) $rawUserId > 0)
            ? (int) $rawUserId
            : null;

        $customerUser = is_string($customerId) && $customerId !== ''
            ? User::where('paddle_id', $customerId)->first()
            : null;
        $customDataUser = $userId !== null ? User::find($userId) : null;

        if ($customerUser && $customDataUser && $customerUser->isNot($customDataUser)) {
            Log::warning('Paddle webhook identity mismatch; event ignored', [
                'customer_id' => $customerId,
                'custom_data_user_id' => $userId,
            ]);

            return null;
        }

        $user = $customerUser ?? $customDataUser;

        if (! $user) {
            return null;
        }

        if (is_string($customerId) && $customerId !== '') {
            if ($user->paddle_id && $user->paddle_id !== $customerId) {
                Log::warning('Paddle webhook customer does not match the user mapping; event ignored', [
                    'customer_id' => $customerId,
                    'user_id' => $user->id,
                ]);

                return null;
            }

            if (! $user->paddle_id) {
                $user->paddle_id = $customerId;
            }
        }

        return $user;
    }

    /**
     * Extract next_billing_date from Paddle payload.
     */
    protected function extractNextBillingDate(array $data): ?Carbon
    {
        $raw = $data['next_billed_at']
            ?? $data['current_billing_period']['ends_at']
            ?? $data['billing_period']['ends_at']
            ?? $data['scheduled_change']['effective_at']
            ?? null;

        if ($raw) {
            try {
                return Carbon::parse($raw);
            } catch (\Exception) {
                Log::warning("Could not parse next_billing_date: {$raw}");
            }
        }

        return null;
    }

    /**
     * Extract plan name from Paddle subscription/transaction items.
     */
    protected function extractPlanName(array $data, bool $isFounder = false): string
    {
        if ($isFounder) {
            return 'Tier 2 (Founder)';
        }

        $items = $data['items'] ?? [];
        foreach ($items as $item) {
            $priceId = $item['price']['id'] ?? '';
            if ($priceId !== '' && $priceId === config('cashier.founder_price_id')) {
                return 'Tier 2 (Founder)';
            }
            if ($priceId !== '' && $priceId === config('cashier.tier_3_price_id')) {
                return 'Tier 2';
            }
            if ($priceId !== '' && $priceId === config('cashier.tier_2_price_id')) {
                return 'Tier 1';
            }

            $name = $item['price']['name']
                ?? $item['price']['description']
                ?? null;
            if ($name) {
                return $name;
            }
        }

        if (empty($items)) {
            return 'Tier 2';
        }

        return $this->extractTier($data) === SubscriptionTier::Tier2->value ? 'Tier 2' : 'Tier 1';
    }

    /**
     * Extract resolved internal subscription tier (tier_1, tier_2, tier_3) from Paddle payload.
     */
    protected function extractTier(array $data): string
    {
        $status = $data['status'] ?? 'active';
        if (in_array($status, ['canceled', 'paused'], true)) {
            return SubscriptionTier::Foundation->value;
        }

        $items = $data['items'] ?? [];
        $tier1Price = (string) config('cashier.tier_2_price_id', ''); // Marketing Tier 1 (£34/mo) -> wire tier_2
        $tier2Price = (string) config('cashier.tier_3_price_id', ''); // Marketing Tier 2 (£49/mo) -> wire tier_3
        $founderPrice = (string) config('cashier.founder_price_id', ''); // Founders (£25/mo)       -> wire tier_3

        foreach ($items as $item) {
            $priceId = (string) ($item['price']['id'] ?? '');
            if ($tier2Price !== '' && $priceId === $tier2Price) {
                return SubscriptionTier::Tier2->value;
            }
            if ($founderPrice !== '' && $priceId === $founderPrice) {
                return SubscriptionTier::Tier2->value;
            }
            if ($tier1Price !== '' && $priceId === $tier1Price) {
                return SubscriptionTier::Tier1->value;
            }

            $name = strtolower((string) ($item['price']['name'] ?? $item['price']['description'] ?? ''));
            if (
                str_contains($name, 'tier 2')
                || str_contains($name, 'tier_2')
                || str_contains($name, 'tier 3')
                || str_contains($name, 'tier_3')
                || str_contains($name, 'founder')
                || str_contains($name, 'pro')
            ) {
                return SubscriptionTier::Tier2->value;
            }
            if (str_contains($name, 'tier 1') || str_contains($name, 'tier_1')) {
                return SubscriptionTier::Tier1->value;
            }
        }

        return SubscriptionTier::Tier1->value;
    }

    protected function handleSubscriptionCreated(array $payload): void
    {
        $data = $payload['data'] ?? [];
        $user = $this->resolveUser($data);

        if (! $user) {
            return;
        }

        $nextBillingDate = $this->extractNextBillingDate($data);
        $isFounderSub = $this->isFounderOfferPayload($data);

        $user->is_subscribed = true;
        $user->paddle_subscription_id = $data['id'] ?? $user->paddle_subscription_id;
        $user->subscription_tier = $this->extractTier($data);
        $user->plan_name = $this->extractPlanName($data, $isFounderSub && $user->is_founder);
        if ($nextBillingDate !== null) {
            $user->next_billing_date = $nextBillingDate;
        }
        $user->save();
    }

    protected function handleSubscriptionUpdated(array $payload): void
    {
        $data = $payload['data'] ?? [];
        $status = $data['status'] ?? null;

        if (! $status) {
            return;
        }

        $user = $this->resolveUser($data);
        if (! $user) {
            return;
        }

        $isActiveStatus = in_array($status, ['active', 'trialing', 'past_due'], true);
        $user->is_subscribed = $isActiveStatus;
        $user->subscription_tier = $isActiveStatus
            ? $this->extractTier($data)
            : SubscriptionTier::Foundation->value;

        if ($isActiveStatus) {
            $nextBillingDate = $this->extractNextBillingDate($data);
            if ($nextBillingDate !== null) {
                $user->next_billing_date = $nextBillingDate;
            }
            $user->plan_name = $this->extractPlanName($data, $this->isFounderOfferPayload($data));
        } elseif ($status === 'paused') {
            $user->next_billing_date = null;
            $user->plan_name = null;
        } else {
            $this->terminateSubscription($user, $data);

            return;
        }

        $user->paddle_subscription_id = $data['id'] ?? $user->paddle_subscription_id;

        $user->save();
    }

    protected function handleSubscriptionCancelled(array $payload): void
    {
        $data = $payload['data'] ?? [];
        $user = $this->resolveUser($data);

        if (! $user) {
            return;
        }

        $this->terminateSubscription($user, $data);
    }

    protected function handleSubscriptionPastDue(array $payload): void
    {
        $data = $payload['data'] ?? [];
        $user = $this->resolveUser($data);

        Log::warning('Paddle subscription past due', [
            'customer_id' => $data['customer_id'] ?? null,
            'user_id' => $user?->id,
        ]);
    }

    protected function handleTransactionPaymentFailed(array $payload): void
    {
        $data = $payload['data'] ?? [];
        $user = $this->resolveUser($data);

        Log::warning('Paddle transaction payment failed', [
            'transaction_id' => $data['id'] ?? null,
            'customer_id' => $data['customer_id'] ?? null,
            'user_id' => $user?->id,
        ]);
    }

    /**
     * Handle Paddle adjustments without treating a refund request as termination.
     * A full approved refund is correlated to its subscription and only revokes
     * Founder pricing when that same membership is terminated.
     */
    protected function handleAdjustment(array $payload): void
    {
        $data = $payload['data'] ?? [];
        $action = $data['action'] ?? '';
        $status = $data['status'] ?? '';

        if (! in_array($action, ['refund', 'chargeback'], true)) {
            return;
        }

        if ($action === 'refund' && ($status !== 'approved'
            || ($data['type'] ?? null) !== 'full'
            || $this->isDuplicateOrIncorrectChargeRefund($data['reason'] ?? null))) {
            return;
        }

        $user = $this->resolveUser($data);
        if (! $user) {
            Log::info('Paddle adjustment webhook ignored: no matching user', ['action' => $action]);

            return;
        }

        if ($action === 'refund') {
            $subscriptionId = $data['subscription_id'] ?? null;
            if (! $user->is_founder || $user->founder_converted_at === null
                || ! is_string($subscriptionId) || $subscriptionId === ''
                || ! $this->matchesCurrentFounderSubscription($user, $subscriptionId)) {
                return;
            }

            $user->founder_full_refund_approved_at = now();
            if (! $user->is_subscribed) {
                $this->revokeFounderRateIfApplicable($user);
            }
            $user->save();

            Log::info("Recorded approved full refund for Founder subscription {$subscriptionId}");

            return;
        }

        // A chargeback means the payment was disputed; unlike a warning, it
        // terminates access and the uninterrupted Founder-rate agreement.
        $user->is_subscribed = false;
        $user->subscription_tier = SubscriptionTier::Foundation->value;
        $user->plan_name = null;
        $user->next_billing_date = null;
        $user->founder_checkout_link = null;
        $user->founder_checkout_token = null;
        $this->revokeFounderRateIfApplicable($user);
        $user->save();

        Log::info("Reverted user {$user->id} following Paddle {$action}");
    }

    protected function handleTransactionCompleted(array $payload): void
    {
        $data = $payload['data'] ?? [];
        $user = $this->resolveUser($data);

        if (! $user) {
            return;
        }

        $isFounderOffer = $this->isFounderOfferPayload($data);
        $nextBillingDate = $this->extractNextBillingDate($data);

        if ($isFounderOffer) {
            // Enforce continuous eligibility and offer window before activating Founder rate
            if (
                ! $user->is_founder
                || $user->founder_rate_revoked_at !== null
                || ($user->founder_converted_at === null && $user->founder_offer_expires_at !== null && $user->founder_offer_expires_at->isPast())
            ) {
                Log::warning("Blocked Founder conversion webhook for ineligible/expired/revoked user {$user->id}");

                return;
            }

            $alreadyConverted = $user->founder_converted_at !== null;

            $user->founder_converted_at = $user->founder_converted_at ?: now();
            $user->subscription_tier = SubscriptionTier::Tier2->value; // wire: tier_3
            $user->is_subscribed = true;
            $user->plan_name = 'Tier 2 (Founder)';
            $user->founder_checkout_link = null;
            $user->founder_checkout_token = null;
            $user->paddle_subscription_id = $data['subscription_id'] ?? $user->paddle_subscription_id;
            $user->founder_full_refund_approved_at = null;

            // Suppress any unsent Day 25 / Day 30 conversion reminder emails
            $user->founder_day25_sent_at = $user->founder_day25_sent_at ?: now();
            $user->founder_day30_sent_at = $user->founder_day30_sent_at ?: now();

            if ($nextBillingDate !== null) {
                $user->next_billing_date = $nextBillingDate;
            }
            $user->save();

            // Send conversion welcome email ONCE upon initial conversion, never on monthly renewals
            if (! $alreadyConverted) {
                try {
                    $mailable = new FounderConversionWelcomeEmail($user);
                    Mail::to($user->email)->send($mailable);

                    EmailLog::create([
                        'user_id' => $user->id,
                        'type' => 'founder_conversion_welcome',
                        'status' => 'sent',
                        'sent_at' => now(),
                        'subject' => 'Welcome to Your NumoniX Founder Membership',
                        'body' => $mailable->render(),
                    ]);
                } catch (\Exception $e) {
                    Log::error("Failed sending FounderConversionWelcomeEmail to {$user->email}: ".$e->getMessage());
                }
            }

            return;
        }

        // Standard paid subscription transaction / renewal (Tier 1 £34/mo or Tier 2 £49/mo)
        $user->is_subscribed = true;
        $user->paddle_subscription_id = $data['subscription_id'] ?? $user->paddle_subscription_id;
        $user->subscription_tier = $this->extractTier($data);
        $user->plan_name = $this->extractPlanName($data, false);
        if ($nextBillingDate !== null) {
            $user->next_billing_date = $nextBillingDate;
        }
        $user->save();
    }

    /**
     * Check whether custom_data or transaction/subscription items indicate the £25/mo Founder offer.
     */
    protected function isFounderOfferPayload(array $data): bool
    {
        $customData = $data['custom_data'] ?? [];
        if (! empty($customData['is_founder_offer'])) {
            return true;
        }

        $founderPriceId = (string) config('cashier.founder_price_id', '');
        if ($founderPriceId === '') {
            return false;
        }

        foreach (($data['items'] ?? []) as $item) {
            if (($item['price']['id'] ?? '') === $founderPriceId) {
                return true;
            }
        }

        return false;
    }

    /**
     * Permanently revoke Founder £25/month rate eligibility after a voluntary
     * paid cancellation, a terminated membership with its approved full refund,
     * or expiry of the conversion window.
     */
    protected function revokeFounderRateIfApplicable(User $user): void
    {
        if ($user->is_founder && $user->founder_rate_revoked_at === null) {
            $user->founder_rate_revoked_at = now();
        }
    }

    /**
     * Downgrade access after Paddle confirms termination. Founder pricing is
     * revoked only for a customer-requested cancellation or an approved full
     * refund tied to this exact subscription.
     */
    protected function terminateSubscription(User $user, array $data): void
    {
        $subscriptionId = $data['id'] ?? null;
        $isFounderPaidMembership = $user->is_founder && $user->founder_converted_at !== null;
        $refundMatchesTerminatedSubscription = $isFounderPaidMembership
            && $user->founder_full_refund_approved_at !== null
            && is_string($subscriptionId)
            && $subscriptionId !== ''
            && $subscriptionId === $user->paddle_subscription_id;

        $user->is_subscribed = false;
        $user->subscription_tier = SubscriptionTier::Foundation->value;
        $user->plan_name = null;
        $user->next_billing_date = null;
        $user->founder_checkout_link = null;
        $user->founder_checkout_token = null;
        if ($subscriptionId) {
            $user->paddle_subscription_id = $subscriptionId;
        }

        if ($isFounderPaidMembership && ($refundMatchesTerminatedSubscription || $this->isCustomerRequestedCancellation($data))) {
            $this->revokeFounderRateIfApplicable($user);
        }

        $user->save();
    }

    protected function isCustomerRequestedCancellation(array $data): bool
    {
        if (($data['cancellation_reason'] ?? null) === 'customer_request') {
            return true;
        }

        $subscriptionId = $data['id'] ?? null;
        if (! is_string($subscriptionId) || $subscriptionId === '') {
            return false;
        }

        try {
            $history = Cashier::api('GET', "subscriptions/{$subscriptionId}/history")->json('data', []);
            foreach ($history as $entry) {
                if (($entry['detail']['action'] ?? null) === 'subscription_canceled') {
                    return ($entry['reason'] ?? null) === 'customer_request';
                }
            }
        } catch (\Throwable $exception) {
            Log::warning('Could not verify Paddle cancellation history; Founder-rate eligibility was preserved', [
                'subscription_id' => $subscriptionId,
                'exception' => $exception::class,
            ]);
        }

        return false;
    }

    protected function isDuplicateOrIncorrectChargeRefund(mixed $reason): bool
    {
        $normalized = strtolower(trim((string) $reason));
        $normalized = preg_replace('/[^a-z0-9]+/', '_', $normalized) ?? '';

        foreach (['duplicate', 'incorrect', 'wrong_charge', 'charge_error', 'charged_in_error', 'erroneous_charge'] as $marker) {
            if (str_contains($normalized, $marker)) {
                return true;
            }
        }

        return $normalized === 'error';
    }

    /**
     * Existing Founder rows may predate local subscription-ID tracking. In
     * that case, verify the Paddle subscription is still active and uses the
     * configured Founder price before associating a refund with the account.
     */
    protected function matchesCurrentFounderSubscription(User $user, string $subscriptionId): bool
    {
        if ($user->paddle_subscription_id !== null) {
            return $subscriptionId === $user->paddle_subscription_id;
        }

        if (! $user->is_subscribed) {
            return false;
        }

        try {
            $subscription = Cashier::api('GET', "subscriptions/{$subscriptionId}")->json('data', []);
            $founderPriceId = (string) config('cashier.founder_price_id', '');
            $hasFounderPrice = $founderPriceId !== '' && collect($subscription['items'] ?? [])
                ->contains(fn (array $item) => ($item['price']['id'] ?? null) === $founderPriceId);

            if (($subscription['status'] ?? null) !== 'active' || ! $hasFounderPrice) {
                return false;
            }

            $user->paddle_subscription_id = $subscriptionId;
            $user->save();

            return true;
        } catch (\Throwable $exception) {
            Log::warning('Could not verify Paddle subscription for full-refund tracking', [
                'subscription_id' => $subscriptionId,
                'exception' => $exception::class,
            ]);

            return false;
        }
    }
}
