<?php

namespace App\Http\Controllers\API\Subscription;

use App\Http\Controllers\Controller;
use App\Services\PaddleService;
use App\Services\SubscriptionService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * API controller for subscription status and Paddle checkout.
 */
class SubscriptionController extends Controller
{
    use ApiResponse;

    public function __construct(
        private SubscriptionService $subscriptionService,
        private PaddleService $paddleService
    ) {}

    /**
     * Get the subscription status for the authenticated user.
     */
    public function status(): JsonResponse
    {
        $user = Auth::user();

        $data = $this->subscriptionService->getStatus($user);

        return $this->success('Subscription status fetched.', $data);
    }

    /**
     * Generate or retrieve a Paddle checkout URL for the authenticated user.
     *
     * Supports optional `tier` parameter (`tier_2` = £34/mo Tier 1, `tier_3` = £49/mo Tier 2,
     * `founder` = £25/mo Founder only if User::isEligibleForFounderRate() is true).
     */
    public function checkout(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (! $user) {
            return $this->error('Unauthenticated.', 401);
        }

        $requestedTier = $request->input('tier');
        if ($requestedTier !== null && ! in_array($requestedTier, ['tier_2', 'tier_3', 'founder'], true)) {
            return $this->error('Invalid subscription tier requested.', 422);
        }

        $isFounderEligible = $user->isFounderOfferWindowActive() || $user->isEligibleForFounderRate();
        $isFounderCheckout = $isFounderEligible && in_array($requestedTier, [null, 'founder'], true);

        if ($isFounderCheckout && ! empty($user->founder_checkout_link)) {
            $checkoutUrl = $user->founder_checkout_link;
        } else {
            $priceId = PaddleService::resolvePriceId($user, $requestedTier);
            $checkoutUrl = $this->paddleService->generateCheckoutLink($user, $priceId, [
                'is_founder_offer' => $isFounderCheckout,
            ]);

            if ($isFounderCheckout && ! empty($checkoutUrl)) {
                $user->founder_checkout_link = $checkoutUrl;
                $user->save();
            }
        }

        if (empty($checkoutUrl)) {
            // Fallback to numonix membership URL if Paddle sandbox or API is offline
            $checkoutUrl = 'https://numonix.app/membership';
        }

        return $this->success('Checkout link generated successfully.', [
            'checkout_url'             => $checkoutUrl,
            'is_founder_offer'         => $isFounderCheckout,
            'founder_offer_expires_at' => $user->founder_offer_expires_at?->toIso8601String(),
        ]);
    }
}
