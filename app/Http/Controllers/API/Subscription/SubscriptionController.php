<?php

namespace App\Http\Controllers\API\Subscription;

use App\Http\Controllers\Controller;
use App\Http\Requests\API\Subscription\VerifySubscriptionRequest;
use App\Services\SubscriptionService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * API controller for subscription status and verification.
 */
class SubscriptionController extends Controller
{
    use ApiResponse;

    public function __construct(
        private SubscriptionService $subscriptionService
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
     * Verify a subscription via RevenueCat API and update the local user record.
     */
public function verify(VerifySubscriptionRequest $request): JsonResponse
    {
        $user = Auth::user();

        try {
            $data = $this->subscriptionService->verify($user, $request->validated()['rc_customer_id']);

            return $this->success('Subscription verified successfully.', $data);
        } catch (\Throwable $e) {
            Log::error('Subscription verification failed', ['error' => $e->getMessage()]);

            return $this->error('Subscription verification failed. It will be updated automatically.', 500);
        }
    }
}
