<?php

namespace App\Http\Controllers\API\Subscription;

use App\Http\Controllers\Controller;
use App\Services\SubscriptionService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

/**
 * API controller for subscription status.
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
}
