<?php

namespace App\Http\Controllers\API\Founder;

use App\Http\Controllers\Controller;
use App\Services\FounderService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * API & Activation Controller for the Founder Programme.
 *
 * The review form is OPTIONAL and NOT a condition of receiving the checkout link.
 * The £24.99 checkout link is sent automatically at day 30 via the scheduled command.
 */
class FounderController extends Controller
{
    use ApiResponse;

    public function __construct(
        private FounderService $founderService
    ) {}

    /**
     * Determine whether the caller expects a JSON API payload rather than HTML.
     */
    private function expectsJsonResponse(Request $request): bool
    {
        if ($request->wantsJson()) {
            return true;
        }

        // API route clients (e.g. curl with Accept: */*) get JSON unless a browser asks for text/html.
        if ($request->is('api/*')) {
            $accept = strtolower((string) $request->header('Accept', ''));
            return ! str_contains($accept, 'text/html');
        }

        return false;
    }

    /**
     * Activate founder trial via single-use token (spec 7.4).
     * Starts the rolling 30-day trial from the moment of activation.
     */
    public function activate(Request $request, string $token)
    {
        $expectsJson = $this->expectsJsonResponse($request);
        $user = $this->founderService->activateByToken($token);

        if (! $user) {
            if ($expectsJson) {
                return $this->error('Invalid or expired activation link. Your account may already be activated.', 404);
            }

            return response()->view('frontend.founder.activation_expired', [], 404);
        }

        if ($expectsJson) {
            $authToken = $user->createToken('founder_activation')->plainTextToken;

            return $this->success('Founder 30-day trial activated successfully! Welcome to NumoniX Tier 2 (Founder).', [
                'user' => $user,
                'token' => $authToken,
                'trial_ends_at' => $user->founder_trial_ends_at->toIso8601String(),
            ]);
        }

        return response()->view('frontend.founder.activated', [
            'user' => $user,
            'trialEndsAt' => $user->founder_trial_ends_at,
        ]);
    }

    /**
     * Get the founder status for the authenticated user.
     */
    public function status()
    {
        $user = Auth::user();

        return $this->success('Founder status fetched.', [
            'is_founder' => $user->is_founder,
            'founder_trial_active' => $user->isFounderTrialActive(),
            'founder_trial_ends_at' => $user->founder_trial_ends_at?->toIso8601String(),
            'founder_review_completed' => $user->founder_review_completed,
            'founder_checkout_link' => $user->founder_checkout_link,
            'founder_converted_at' => $user->founder_converted_at?->toIso8601String(),
        ]);
    }

    /**
     * Submit an optional founder review.
     *
     * Completing this review does NOT gate the checkout link.
     * The £24.99 checkout link is sent automatically at day 30
     * via the founders:process-trials scheduled command, regardless
     * of whether this form is completed.
     */
    public function submitReview(Request $request)
    {
        $user = Auth::user();

        if (! $user->is_founder) {
            return $this->error('Only founders can submit this review.', 403);
        }

        if ($user->founder_review_completed) {
            return $this->error('Review already submitted.', 400);
        }

        $validated = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'feedback' => 'nullable|string|max:2000',
        ]);

        $this->founderService->submitReview(
            $user,
            (int) $validated['rating'],
            $validated['feedback'] ?? null
        );

        return $this->success('Thank you for your feedback! Your £24.99 checkout link will be sent at the end of your trial.', [
            'review_completed' => true,
        ]);
    }
}
