<?php

namespace App\Http\Controllers\Web\Frontend;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\FounderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Web controller for the optional 6-section Founding Member Feedback form.
 *
 * Supports both:
 *  - Personalised token links (/founder/feedback/{token}) usable during and
 *    after the 30-day Founder trial without requiring the user to re-enter email.
 *  - Authenticated web sessions (/founder/review).
 *
 * Feedback is strictly optional, never affects membership or trial dates,
 * and sends no separate confirmation email.
 */
class FounderReviewController extends Controller
{
    public function __construct(
        private FounderService $founderService
    ) {}

    /**
     * Render the feedback form for an authenticated founder (/founder/review).
     */
    public function show()
    {
        $user = Auth::user();

        if (! $user->is_founder) {
            return redirect('/')->with('error', 'Only founders can access this page.');
        }

        if ($user->founder_review_completed) {
            return redirect()->route('founder.review.thankyou');
        }

        return view('frontend.founder.review', [
            'user'               => $user,
            'alreadySubmitted'   => false,
            'submissionEndpoint' => route('founder.review.submit'),
        ]);
    }

    /**
     * Render the feedback form via a personalised link (/founder/feedback/{token}).
     * Remains accessible both during and after the complimentary trial period.
     */
    public function showByToken(string $token)
    {
        $user = User::where('founder_feedback_token', $token)
            ->where('is_founder', true)
            ->first();

        if (! $user) {
            abort(404, 'This feedback link is invalid.');
        }

        return view('frontend.founder.review', [
            'user'               => $user,
            'alreadySubmitted'   => (bool) $user->founder_review_completed,
            'submissionEndpoint' => route('founder.feedback.submit', ['token' => $token]),
        ]);
    }

    /**
     * Handle authenticated founder feedback submission (/founder/review).
     */
    public function submit(Request $request)
    {
        $user = Auth::user();

        if (! $user->is_founder) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Only founders can submit feedback.'], 403)
                : redirect('/')->with('error', 'Only founders can access this page.');
        }

        return $this->processSubmission($request, $user, redirectOnHtml: true);
    }

    /**
     * Handle personalised-token feedback submission (/founder/feedback/{token}).
     */
    public function submitByToken(Request $request, string $token)
    {
        $user = User::where('founder_feedback_token', $token)
            ->where('is_founder', true)
            ->first();

        if (! $user) {
            return response()->json(['message' => 'This feedback link is invalid.'], 404);
        }

        return $this->processSubmission($request, $user, redirectOnHtml: false);
    }

    /**
     * Validate, prevent duplicates, persist to DB, and return appropriate JSON/HTML response.
     */
    private function processSubmission(Request $request, User $user, bool $redirectOnHtml)
    {
        if ($user->founder_review_completed || $user->founderReviewSubmission()->exists()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'We have already received your Founding Member feedback.',
                ], 409);
            }

            return redirect()->route('founder.review.thankyou');
        }

        $validated = $request->validate(FounderService::feedbackValidationRules());

        if (! FounderService::hasAnyFeedbackAnswer($validated)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Please answer at least one feedback question before submitting.',
                ], 422);
            }

            return back()
                ->withErrors(['feedback' => 'Please answer at least one feedback question before submitting.'])
                ->withInput();
        }

        $submission = $this->founderService->submitFeedback($user, $validated);

        if ($request->expectsJson() || ! $redirectOnHtml) {
            return response()->json([
                'success'       => true,
                'message'       => 'Thank you for sharing your feedback.',
                'submission_id' => $submission->id,
            ]);
        }

        return redirect()->route('founder.review.thankyou');
    }

    /**
     * Render standalone thank-you screen for authenticated browser flow.
     */
    public function thankyou()
    {
        $user = Auth::user();

        if (! $user->is_founder) {
            return redirect('/')->with('error', 'Only founders can access this page.');
        }

        return view('frontend.founder.review-thankyou', compact('user'));
    }
}
