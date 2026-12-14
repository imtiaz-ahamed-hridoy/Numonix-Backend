<?php

namespace App\Services;

use App\Enums\SubscriptionTier;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Laravel\Paddle\Cashier;

/**
 * Integration layer for Paddle Billing v2 (Cashier Paddle v2) transactions,
 * checkout URL generation, and subscription tier resolution.
 */
class PaddleService
{
    /**
     * Resolve the authoritative Paddle Price ID for a user and optional requested tier.
     *
     * Security guarantee: The exclusive £25/month Founder price ID is ONLY returned
     * when the user passes User::isEligibleForFounderRate(). Ineligible, expired,
     * canceled, or refunded users are strictly restricted to standard Tier 1 (£34)
     * or Tier 2 (£49) pricing.
     */
    public static function resolvePriceId(User $user, ?string $requestedTier = null): string
    {
        $founderPrice = (string) config('cashier.founder_price_id', '');
        $tier1Price = (string) config('cashier.tier_2_price_id', ''); // Marketing Tier 1 (£34/mo, wire tier_2)
        $tier2Price = (string) config('cashier.tier_3_price_id', ''); // Marketing Tier 2 (£49/mo, wire tier_3)

        if (in_array($requestedTier, ['founder', null], true) && $user->isEligibleForFounderRate() && $founderPrice !== '') {
            return $founderPrice;
        }

        if ($requestedTier === 'tier_2' && $tier1Price !== '') {
            return $tier1Price;
        }

        if ($requestedTier === 'tier_3' && $tier2Price !== '') {
            return $tier2Price;
        }

        return $tier2Price !== '' ? $tier2Price : $tier1Price;
    }

    /**
     * Generate a unique, applicant-specific Paddle checkout URL at £25/month
     * for an eligible Founding Member.
     *
     * Fails closed (returns '') if the user is ineligible, revoked, or expired.
     */
    public function generateFounderCheckoutLink(User $user): string
    {
        if (! $user->isEligibleForFounderRate()) {
            Log::info("Blocked founder checkout link generation for ineligible user {$user->id}");

            return '';
        }

        $priceId = (string) config('cashier.founder_price_id', '');
        if ($priceId === '') {
            Log::warning('Paddle PADDLE_FOUNDER_PRICE_ID is not configured.');

            return '';
        }

        return $this->createTransactionCheckoutUrl($user, $priceId, [
            'is_founder_offer' => true,
        ]);
    }

    /**
     * Generate a Paddle checkout URL for standard or eligible Founder plans.
     * Enforces server-side Founder rate eligibility even if a caller passes
     * the Founder price ID directly.
     */
    public function generateCheckoutLink(User $user, ?string $priceId = null, array $customData = []): string
    {
        $founderPriceId = (string) config('cashier.founder_price_id', '');

        if (empty($priceId)) {
            $priceId = static::resolvePriceId($user);
        } elseif ($founderPriceId !== '' && $priceId === $founderPriceId && ! $user->isEligibleForFounderRate()) {
            // Hard guard: never let an ineligible user check out with the Founder price ID
            $priceId = static::resolvePriceId($user, SubscriptionTier::Tier2->value);
            unset($customData['is_founder_offer']);
        }

        if (empty($priceId)) {
            Log::warning("No Paddle price ID available for user {$user->id}.");

            return '';
        }

        return $this->createTransactionCheckoutUrl($user, $priceId, $customData);
    }

    /**
     * Ensure the user has a linked Paddle Customer ID (`ctm_...`) in both
     * Paddle Billing and our local database so webhooks always reconcile back
     * to the right NumoniX account.
     */
    public function ensurePaddleCustomerId(User $user): ?string
    {
        if (! empty($user->paddle_id)) {
            return (string) $user->paddle_id;
        }

        if ($user->customer && ! empty($user->customer->paddle_id)) {
            $user->paddle_id = $user->customer->paddle_id;
            if ($user->exists) {
                $user->save();
            }

            return (string) $user->paddle_id;
        }

        if (empty(config('cashier.api_key'))) {
            return null;
        }

        try {
            $existing = Cashier::api('GET', 'customers', [
                'status' => 'active,archived',
                'email' => $user->email,
            ])->json('data.0') ?? null;

            if ($existing && ! empty($existing['id'])) {
                $customerId = (string) $existing['id'];
            } else {
                $created = Cashier::api('POST', 'customers', [
                    'name' => $user->name ?: $user->firstName(),
                    'email' => $user->email,
                ])->json('data') ?? null;

                $customerId = $created['id'] ?? null;
            }

            if ($customerId) {
                if (! Cashier::$customerModel::where('paddle_id', $customerId)->exists()) {
                    $customer = $user->customer()->make();
                    $customer->paddle_id = $customerId;
                    $customer->name = $user->name ?: '';
                    $customer->email = $user->email;
                    $customer->save();
                }

                $user->paddle_id = $customerId;
                if ($user->exists) {
                    $user->save();
                }

                return $customerId;
            }
        } catch (\Throwable $e) {
            Log::warning("Could not resolve Paddle customer for user {$user->id}: ".$e->getMessage());
        }

        return null;
    }

    /**
     * Create a real Paddle Billing v2 transaction via Cashier::api('POST', 'transactions')
     * and return the secure NumoniX checkout page URL bound to that transaction ID (`_ptxn`).
     */
    protected function createTransactionCheckoutUrl(User $user, string $priceId, array $customData = []): string
    {
        if (empty(config('cashier.api_key'))) {
            Log::warning('Paddle API key is not configured; cannot create checkout transaction.');

            return '';
        }

        try {
            $customerId = $this->ensurePaddleCustomerId($user);

            $payload = [
                'items' => [
                    [
                        'price_id' => $priceId,
                        'quantity' => 1,
                    ],
                ],
                'custom_data' => array_merge([
                    'user_id' => $user->id,
                ], $customData),
            ];

            if ($customerId) {
                $payload['customer_id'] = $customerId;
            }

            $response = Cashier::api('POST', 'transactions', $payload)->json();
            $transactionId = $response['data']['id'] ?? null;

            if (empty($transactionId)) {
                Log::error('Paddle /transactions response did not include transaction ID.', [
                    'user_id' => $user->id,
                    'price_id' => $priceId,
                ]);

                return '';
            }

            return route('paddle.checkout.page', ['_ptxn' => $transactionId]);
        } catch (\Throwable $e) {
            Log::error('Paddle transaction checkout creation failed: '.$e->getMessage(), [
                'user_id' => $user->id,
                'price_id' => $priceId,
            ]);

            return '';
        }
    }

    /**
     * Cancel, with immediate effect, every live Paddle subscription belonging
     * to the user's Paddle customer, as part of deleting their account.
     *
     * Paddle is the source of truth: the customer's live subscriptions are
     * fetched from the Paddle API rather than read from local tables, which
     * can be missing rows (e.g. Founders who predate subscription tracking).
     *
     * A user with no Paddle customer ID has never been through checkout
     * (ensurePaddleCustomerId() always stores the ID before a checkout is
     * created), so there is nothing to cancel and Paddle is not called.
     *
     * @return string[] IDs of the subscriptions that were cancelled
     *
     * @throws \RuntimeException if Paddle cannot be reached or any listing or
     *                           cancellation fails; the caller must then not
     *                           delete the account.
     */
    public function cancelAllSubscriptionsImmediately(User $user): array
    {
        $customerIds = collect([$user->paddle_id, $user->customer?->paddle_id])
            ->filter(fn ($id) => is_string($id) && $id !== '')
            ->unique()
            ->values();

        if ($customerIds->count() > 1) {
            Log::warning('Conflicting Paddle customer IDs prevent safe account deletion', [
                'user_id' => $user->id,
            ]);

            throw new \RuntimeException('Conflicting Paddle customer IDs prevent safe subscription cancellation.');
        }

        if ($customerIds->isEmpty()) {
            $hasLocalLiveSubscription = $user->subscriptions()
                ->whereIn('status', ['active', 'trialing', 'past_due', 'paused'])
                ->exists();

            if ($user->is_subscribed || filled($user->paddle_subscription_id) || $hasLocalLiveSubscription) {
                Log::warning('Paddle customer identity is missing for an account with subscription state', [
                    'user_id' => $user->id,
                ]);

                throw new \RuntimeException('Cannot verify or cancel Paddle subscriptions without a customer ID.');
            }

            return [];
        }

        $subscriptionIds = [];
        $cancelled = [];

        try {
            foreach ($customerIds as $customerId) {
                $after = null;
                $seenCursors = [];

                do {
                    $query = [
                        'customer_id' => $customerId,
                        'status' => 'active,trialing,past_due,paused',
                        'per_page' => 200,
                    ];

                    if ($after !== null) {
                        $query['after'] = $after;
                    }

                    $response = Cashier::api('GET', 'subscriptions', $query);

                    if (! $response->successful()) {
                        throw new \RuntimeException("Listing subscriptions failed with HTTP {$response->status()}");
                    }

                    $page = $response->json('data');
                    $pagination = $response->json('meta.pagination');

                    if (! is_array($page) || ! is_array($pagination) || ! is_bool($pagination['has_more'] ?? null)) {
                        throw new \RuntimeException('Paddle returned an invalid subscription page.');
                    }

                    foreach ($page as $subscription) {
                        $subscriptionId = $subscription['id'] ?? null;
                        $listedCustomerId = $subscription['customer_id'] ?? null;

                        if (! is_string($subscriptionId) || $subscriptionId === '') {
                            throw new \RuntimeException('Paddle returned a subscription without a valid ID.');
                        }

                        if (! is_string($listedCustomerId) || $listedCustomerId !== $customerId) {
                            throw new \RuntimeException('Paddle returned a subscription for a different customer.');
                        }

                        $subscriptionIds[$subscriptionId] = $subscriptionId;
                    }

                    if (! $pagination['has_more']) {
                        break;
                    }

                    $nextUrl = $pagination['next'] ?? null;
                    $nextScheme = is_string($nextUrl) ? parse_url($nextUrl, PHP_URL_SCHEME) : null;
                    $nextHost = is_string($nextUrl) ? parse_url($nextUrl, PHP_URL_HOST) : null;
                    $nextPath = is_string($nextUrl) ? parse_url($nextUrl, PHP_URL_PATH) : null;
                    $queryString = is_string($nextUrl) ? parse_url($nextUrl, PHP_URL_QUERY) : null;
                    $nextQuery = [];

                    if (is_string($queryString)) {
                        parse_str($queryString, $nextQuery);
                    }

                    $nextAfter = $nextQuery['after'] ?? null;
                    $expectedHost = parse_url(Cashier::apiUrl(), PHP_URL_HOST);

                    if ($nextScheme !== 'https' || $nextHost !== $expectedHost || $nextPath !== '/subscriptions'
                        || ! is_string($nextAfter) || $nextAfter === '' || isset($seenCursors[$nextAfter])) {
                        throw new \RuntimeException('Paddle returned an invalid or repeated subscription pagination cursor.');
                    }

                    $seenCursors[$nextAfter] = true;
                    $after = $nextAfter;
                } while (true);
            }

            // Read every page before changing subscription statuses so pagination
            // walks a stable set of live records.
            foreach (array_values($subscriptionIds) as $subscriptionId) {
                $cancel = Cashier::api('POST', "subscriptions/{$subscriptionId}/cancel", [
                    'effective_from' => 'immediately',
                ]);

                if (! $cancel->successful()) {
                    throw new \RuntimeException("Cancelling {$subscriptionId} failed with HTTP {$cancel->status()}");
                }

                $cancelledSubscription = $cancel->json('data');

                if (! is_array($cancelledSubscription)
                    || ($cancelledSubscription['id'] ?? null) !== $subscriptionId
                    || ($cancelledSubscription['status'] ?? null) !== 'canceled') {
                    throw new \RuntimeException("Paddle did not confirm immediate cancellation of {$subscriptionId}");
                }

                $cancelled[] = $subscriptionId;
            }
        } catch (\Throwable $e) {
            Log::error('Paddle subscription cancellation for account deletion failed', [
                'user_id' => $user->id,
                'cancelled' => $cancelled,
                'error' => $e->getMessage(),
            ]);

            throw new \RuntimeException('Paddle subscription cancellation failed', 0, $e);
        }

        if ($cancelled !== []) {
            Log::info('Cancelled Paddle subscriptions immediately for account deletion', [
                'user_id' => $user->id,
                'subscription_ids' => $cancelled,
            ]);
        }

        return $cancelled;
    }

    /**
     * Map Paddle subscription status string to internal tier string.
     */
    public function mapStatusToTier(string $status): string
    {
        return match ($status) {
            'active', 'trialing', 'past_due' => SubscriptionTier::Tier1->value, // wire: tier_2
            default => SubscriptionTier::Foundation->value,                    // wire: tier_1
        };
    }
}
