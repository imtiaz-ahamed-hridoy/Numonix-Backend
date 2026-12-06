<?php

namespace App\Http\Controllers\API\Founder;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\FounderService;
use App\Services\PaddleService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * API & Web Action Controller for the NumoniX Founder Programme.
 *
 * Feedback is strictly OPTIONAL and NOT a condition of receiving the £25/month
 * checkout offer. Checkout links are strictly gated by the configurable
 * post-trial validity window (default 14 days) and continuous subscription rules.
 */
class FounderController extends Controller
{
    use ApiResponse;

    public function __construct(
        private FounderService $founderService,
        private PaddleService $paddleService,
    ) {}

    /**
     * Determine whether the caller expects a JSON API payload rather than HTML.
     */
    private function expectsJsonResponse(Request $request): bool
    {
        if ($request->wantsJson()) {
            return true;
        }

        if ($request->is('api/*')) {
            $accept = strtolower((string) $request->header('Accept', ''));
            return ! str_contains($accept, 'text/html');
        }

        return false;
    }

    /**
     * Activate founder trial via single-use token.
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
                'user'          => $user,
                'token'         => $authToken,
                'trial_ends_at' => $user->founder_trial_ends_at->toIso8601String(),
            ]);
        }

        return response()->view('frontend.founder.activated', [
            'user'        => $user,
            'trialEndsAt' => $user->founder_trial_ends_at,
        ]);
    }

    /**
     * Enforce the configurable (14-day) Founder checkout offer window via Laravel + Paddle.
     *
     * Clicking the emailed checkout link resolves the applicant via their unique
     * token. If the offer is still valid and unrevoked, a fresh applicant-specific
     * Paddle Billing checkout session (£25/month) is generated and redirected.
     * If expired, canceled, or revoked, returns 410 Gone with an expiration notice.
     */
    public function checkoutRedirect(string $token)
    {
        $user = User::where('founder_checkout_token', $token)
            ->where('is_founder', true)
            ->first();

        if (! $user) {
            return response()->view('frontend.founder.checkout_expired', [
                'reason' => 'invalid',
            ], 404);
        }

        if ($user->founder_converted_at !== null && $user->founder_rate_revoked_at === null) {
            return redirect()->route('subscription.success');
        }

        if (! $user->isFounderOfferWindowActive()) {
            // Revoke eligibility permanently once the offer window closes
            if ($user->founder_rate_revoked_at === null) {
                $user->founder_rate_revoked_at = now();
                $user->founder_checkout_token = null;
                $user->founder_checkout_link = null;
                $user->save();
            }

            return response()->view('frontend.founder.checkout_expired', [
                'reason'    => 'expired',
                'user'      => $user,
                'expiresAt' => $user->founder_offer_expires_at,
            ], 410);
        }

        $paddleCheckoutUrl = $this->paddleService->generateFounderCheckoutLink($user);

        if ($paddleCheckoutUrl === '') {
            return response()->view('frontend.founder.checkout_expired', [
                'reason' => 'unavailable',
                'user'   => $user,
            ], 503);
        }

        return redirect()->away($paddleCheckoutUrl);
    }

    /**
     * Get the founder status for the authenticated user.
     */
    public function status()
    {
        $user = Auth::user();

        return $this->success('Founder status fetched.', [
            'is_founder'                 => $user->is_founder,
            'founder_trial_active'       => $user->isFounderTrialActive(),
            'founder_trial_ends_at'      => $user->founder_trial_ends_at?->toIso8601String(),
            'founder_offer_active'       => $user->isFounderOfferWindowActive(),
            'founder_offer_expires_at'   => $user->founder_offer_expires_at?->toIso8601String(),
            'founder_review_completed'   => $user->founder_review_completed,
            'founder_checkout_link'      => $user->isFounderOfferWindowActive() ? $user->founder_checkout_link : null,
            'founder_converted_at'       => $user->founder_converted_at?->toIso8601String(),
            'founder_rate_revoked_at'    => $user->founder_rate_revoked_at?->toIso8601String(),
        ]);
    }

    /**
     * Submit optional Founding Member feedback via API (accepts either legacy
     * {rating, feedback} or the 6-section feedback questionnaire payload).
     */
    public function submitReview(Request $request)
    {
        $user = Auth::user();

        if (! $user->is_founder) {
            return $this->error('Only founders can submit this review.', 403);
        }

        if ($user->founder_review_completed || $user->founderReviewSubmission()->exists()) {
            return $this->error('Review already submitted.', 400);
        }

        $validated = $request->validate(FounderService::feedbackValidationRules());

        if (! FounderService::hasAnyFeedbackAnswer($validated)) {
            return $this->error('Please answer at least one feedback question before submitting.', 422);
        }

        $this->founderService->submitFeedback($user, $validated);

        return $this->success('Thank you for your feedback! Your exclusive £25/month Founder checkout link will be sent when your trial ends.', [
            'review_completed' => true,
        ]);
    }
}
