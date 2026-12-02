<?php

namespace App\Services;

use App\Enums\SubscriptionTier;
use App\Mail\FounderReviewCompletionEmail;
use App\Models\EmailLog;
use App\Models\FounderReviewSubmission;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Shared service for Founder Programme request workflows.
 *
 * Centralizes activation and optional review submission logic so API and
 * web routes share one consistent, auditable implementation without duplication.
 */
class FounderService
{
    /**
     * Activate a founder's 30-day rolling trial using a single-use token.
     *
     * Clicking the emailed single-use link verifies the founder's email address,
     * grants Tier 2 (Founder) entitlement for 30 days, and invalidates the token.
     */
    public function activateByToken(string $token): ?User
    {
        $user = User::where('activation_token', $token)->first();

        if (! $user) {
            return null;
        }

        $now = Carbon::now();

        $user->activated_at = $now;
        $user->founder_trial_ends_at = $now->copy()->addDays(30);
        $user->subscription_tier = SubscriptionTier::Tier2->value; // wire: 'tier_3'
        $user->is_subscribed = true;
        $user->plan_name = SubscriptionTier::resolveLabel(SubscriptionTier::Tier2->value, true, true);
        $user->email_verified_at = $user->email_verified_at ?? $now;
        $user->activation_token = null; // Single-use token: invalidate immediately
        $user->save();

        return $user->fresh();
    }

    /**
     * Persist an optional founder review submission and send thank-you confirmation.
     *
     * Completing the review is strictly optional and never gates the Day-30 offer.
     */
    public function submitReview(User $user, int $rating, ?string $feedback): FounderReviewSubmission
    {
        $submission = FounderReviewSubmission::create([
            'user_id' => $user->id,
            'rating' => $rating,
            'feedback' => $feedback,
            'submitted_at' => now(),
        ]);

        $user->founder_review_completed = true;
        $user->save();

        try {
            $mailable = new FounderReviewCompletionEmail($user);
            Mail::to($user->email)->send($mailable);

            EmailLog::create([
                'user_id' => $user->id,
                'type' => 'founder_review_completion',
                'status' => 'sent',
                'sent_at' => now(),
                'subject' => 'Thank You for Your Feedback',
                'body' => $mailable->render(),
            ]);
        } catch (\Throwable $e) {
            Log::error("Failed sending FounderReviewCompletionEmail to {$user->email}: " . $e->getMessage());
        }

        return $submission;
    }
}
