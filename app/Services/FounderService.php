<?php

namespace App\Services;

use App\Enums\SubscriptionTier;
use App\Mail\FounderWelcomeEmail;
use App\Models\EmailLog;
use App\Models\FounderReviewSubmission;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Shared service for Founder Programme request workflows.
 *
 * Centralizes activation and optional Founding Member feedback persistence so
 * API, personalised token links, and web routes share one consistent,
 * auditable implementation without duplicating logic.
 */
class FounderService
{
    /**
     * Activate a founder's 30-day rolling trial using a single-use token.
     *
     * Clicking the emailed single-use link verifies the founder's email address,
     * grants Tier 2 (Founder) entitlement for 30 days, ensures a persistent
     * personalised feedback token exists, and invalidates the activation token.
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
        $user->founder_feedback_token = $user->founder_feedback_token ?: Str::random(64);
        $user->activation_token = null; // Single-use token: invalidate immediately
        $user->save();

        return $user->fresh();
    }

    /**
     * Shared validation rules for both the 6-section Founding Member feedback
     * questionnaire and legacy API {rating, feedback} submissions.
     */
    public static function feedbackValidationRules(): array
    {
        return [
            'role'           => 'nullable|string|in:performer,producer,composer,teacher,student,hobbyist,beginner,other',
            'experience'     => 'nullable|string|in:none,lt1,1to2,3to6,7to14,15plus',
            'theory'         => 'nullable|string|in:extensive,moderate,basic,none',
            'overall'        => 'nullable|string|in:1,2,3,4,5,na',
            'clarity'        => 'nullable|string|in:1,2,3,4,5,na',
            'click'          => 'nullable|string|in:distinct,gradual,no,unsure,unused',
            'click_detail'   => 'nullable|string|max:3000',
            'comparison'     => 'nullable|string|in:much_easier,easier,same,harder,much_harder,na',
            'learning'       => 'nullable|string|max:3000',
            'usage'          => 'nullable|string|in:daily,several,weekly,few,never',
            'modules'        => 'nullable|array',
            'modules.*'      => 'string|in:lessons,quizzes,core,ear,cases,builder,insights,architecture',
            'application'    => 'nullable|string|in:regular,some,tried,not_yet,na',
            'listening'      => 'nullable|string|in:1,2,3,4,5,na',
            'quiz_use'       => 'nullable|string|in:1,2,3,4,5',
            'case_use'       => 'nullable|string|in:1,2,3,4,5',
            'most_valuable'  => 'nullable|string|max:3000',
            'difficulty'     => 'nullable|string|max:3000',
            'navigation'     => 'nullable|string|in:1,2,3,4,5,na',
            'bugs'           => 'nullable|string|in:none,minor,major,na',
            'bug_details'    => 'nullable|string|max:3000',
            'value'          => 'nullable|string|in:1,2,3,4,5,na',
            'recommend'      => 'nullable|integer|min:0|max:10',
            'disappointment' => 'nullable|string|in:very,somewhat,not,unused',
            'subscription'   => 'nullable|string|in:already,very_likely,somewhat_likely,unsure,unlikely,very_unlikely',
            'decision'       => 'nullable|string|in:learning,features,price,time,fit,difficulty,technical,other',
            'improvement'    => 'nullable|string|max:3000',
            'consent'        => 'nullable|string|in:anonymous,named,no',
            // Legacy fields supported for API backwards compatibility
            'rating'         => 'nullable|integer|min:1|max:5',
            'feedback'       => 'nullable|string|max:3000',
        ];
    }

    /**
     * Check that at least one feedback answer (excluding consent) was provided.
     */
    public static function hasAnyFeedbackAnswer(array $validated): bool
    {
        foreach ($validated as $key => $value) {
            if ($key === 'consent') {
                continue;
            }
            if (is_array($value) && count($value) > 0) {
                return true;
            }
            if (! is_array($value) && $value !== null && trim((string) $value) !== '') {
                return true;
            }
        }

        return false;
    }

    /**
     * Legacy convenience wrapper preserving the 3-argument signature.
     */
    public function submitReview(User $user, int $rating, ?string $feedback): FounderReviewSubmission
    {
        return $this->submitFeedback($user, [
            'overall'  => (string) $rating,
            'rating'   => $rating,
            'feedback' => $feedback,
            'consent'  => 'no',
        ]);
    }

    /**
     * Persist optional Founding Member feedback inside a transaction without
     * altering trial duration, subscription tier, or Founder rate eligibility,
     * and WITHOUT sending any separate feedback confirmation email.
     */
    public function submitFeedback(User $user, array $data): FounderReviewSubmission
    {
        return DB::transaction(function () use ($user, $data) {
            $existing = FounderReviewSubmission::where('user_id', $user->id)->first();
            if ($existing) {
                if (! $user->founder_review_completed) {
                    $user->founder_review_completed = true;
                    $user->save();
                }

                return $existing;
            }

            $overallRaw = $data['overall'] ?? null;
            $resolvedRating = isset($data['rating'])
                ? (int) $data['rating']
                : (in_array((string) $overallRaw, ['1', '2', '3', '4', '5'], true) ? (int) $overallRaw : null);

            $summaryFeedback = $data['feedback']
                ?? $data['improvement']
                ?? $data['learning']
                ?? $data['most_valuable']
                ?? null;

            $submission = FounderReviewSubmission::create([
                'user_id'             => $user->id,
                'rating'              => $resolvedRating,
                'feedback'            => $summaryFeedback,
                'role'                => $data['role'] ?? null,
                'experience'          => $data['experience'] ?? null,
                'theory'              => $data['theory'] ?? null,
                'overall'             => $data['overall'] ?? null,
                'clarity'             => $data['clarity'] ?? null,
                'click'               => $data['click'] ?? null,
                'click_detail'        => $data['click_detail'] ?? null,
                'comparison'          => $data['comparison'] ?? null,
                'learning'            => $data['learning'] ?? null,
                'usage'               => $data['usage'] ?? null,
                'modules'             => array_values($data['modules'] ?? []),
                'application'         => $data['application'] ?? null,
                'listening'           => $data['listening'] ?? null,
                'quiz_use'            => $data['quiz_use'] ?? null,
                'case_use'            => $data['case_use'] ?? null,
                'most_valuable'       => $data['most_valuable'] ?? null,
                'difficulty'          => $data['difficulty'] ?? null,
                'navigation'          => $data['navigation'] ?? null,
                'bugs'                => $data['bugs'] ?? null,
                'bug_details'         => $data['bug_details'] ?? null,
                'value'               => $data['value'] ?? null,
                'recommend'           => isset($data['recommend']) && $data['recommend'] !== '' ? (int) $data['recommend'] : null,
                'disappointment'      => $data['disappointment'] ?? null,
                'subscription_intent' => $data['subscription'] ?? null,
                'decision'            => $data['decision'] ?? null,
                'improvement'         => $data['improvement'] ?? null,
                'consent'             => $data['consent'] ?? 'no',
                'responses'           => $data,
                'submitted_at'        => now(),
            ]);

            $user->founder_review_completed = true;
            $user->save();

            return $submission;
        });
    }

    /**
     * Import and invite approved Founders from a CSV file (e.g. Tally export).
     * Shared by both the Admin Dashboard CSV uploader and the CLI command.
     *
     * Supports flexible headers (`email`, `email address`, `e-mail`; optional `name`,
     * `full name`, `first name`) and handles UTF-8 BOM cleanly.
     *
     * @return array{imported: int, skipped: int, errors: int, email_failed: int, error_message: ?string}
     */
    public function importFromCsvPath(string $filePath): array
    {
        if (! is_file($filePath) || ! is_readable($filePath)) {
            return [
                'imported'      => 0,
                'skipped'       => 0,
                'errors'        => 1,
                'email_failed'  => 0,
                'error_message' => 'CSV file could not be read.',
            ];
        }

        $handle = fopen($filePath, 'r');
        $rawHeader = fgetcsv($handle) ?: [];
        $header = array_map(function ($col) {
            $cleaned = preg_replace('/^\xEF\xBB\xBF/', '', (string) $col);
            return strtolower(trim($cleaned ?? ''));
        }, $rawHeader);

        $emailIndex = false;
        foreach (['email', 'email address', 'e-mail'] as $candidate) {
            $idx = array_search($candidate, $header, true);
            if ($idx !== false) {
                $emailIndex = $idx;
                break;
            }
        }

        if ($emailIndex === false) {
            fclose($handle);
            return [
                'imported'      => 0,
                'skipped'       => 0,
                'errors'        => 1,
                'email_failed'  => 0,
                'error_message' => 'CSV must include an "email" (or "Email Address") column.',
            ];
        }

        $nameIndex = false;
        foreach (['name', 'full name', 'first name'] as $candidate) {
            $idx = array_search($candidate, $header, true);
            if ($idx !== false) {
                $nameIndex = $idx;
                break;
            }
        }

        $imported = 0;
        $skipped = 0;
        $errors = 0;
        $emailFailed = 0;

        while (($row = fgetcsv($handle)) !== false) {
            // Skip completely blank lines
            if ($row === [null] || count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }

            $email = strtolower(trim((string) ($row[$emailIndex] ?? '')));
            if (! $email || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors++;
                continue;
            }

            $name = ($nameIndex !== false) ? trim((string) ($row[$nameIndex] ?? '')) : '';
            $result = $this->inviteFounder($email, $name !== '' ? $name : null);

            if ($result['status'] === 'imported') {
                $imported++;
                if (! empty($result['email_failed'])) {
                    $emailFailed++;
                }
            } elseif ($result['status'] === 'skipped') {
                $skipped++;
            } else {
                $errors++;
            }
        }

        fclose($handle);

        return [
            'imported'      => $imported,
            'skipped'       => $skipped,
            'errors'        => $errors,
            'email_failed'  => $emailFailed,
            'error_message' => null,
        ];
    }

    /**
     * Invite a single new or existing user to the Founder's Programme without
     * duplicating accounts or starting their 30-day clock before activation.
     *
     * @return array{status: string, user: ?User, email_failed: bool}
     */
    public function inviteFounder(string $email, ?string $name = null): array
    {
        $email = strtolower(trim($email));
        $resolvedName = trim((string) ($name ?? ''));
        if ($resolvedName === '') {
            $resolvedName = ucfirst(explode('@', $email)[0] ?: 'Founder');
        }

        try {
            $user = User::firstOrCreate(
                ['email' => $email],
                [
                    'name'     => $resolvedName,
                    'password' => Hash::make(Str::random(24)),
                    'role'     => 'User',
                    'status'   => 'active',
                ]
            );

            if ($user->is_founder) {
                return ['status' => 'skipped', 'user' => $user, 'email_failed' => false];
            }

            $user->is_founder = true;
            $user->imported_at = Carbon::now();
            $user->activated_at = null;
            $user->founder_trial_ends_at = null;
            $user->activation_token = Str::random(64);
            $user->founder_feedback_token = $user->founder_feedback_token ?: Str::random(64);
            $user->subscription_tier = SubscriptionTier::Foundation->value;
            $user->is_subscribed = false;
            $user->plan_name = SubscriptionTier::Foundation->label();
            $user->save();

            $emailSent = $this->sendInvitationEmail($user);

            return ['status' => 'imported', 'user' => $user, 'email_failed' => ! $emailSent];
        } catch (\Throwable $e) {
            Log::error("Founder invitation error for {$email}: " . $e->getMessage());
            return ['status' => 'error', 'user' => null, 'email_failed' => true];
        }
    }

    /**
     * Resend invitation email with a fresh activation token for pending unactivated founders.
     */
    public function resendInvitation(User $user): bool
    {
        if (! $user->is_founder || $user->activated_at !== null) {
            return false;
        }

        if (empty($user->activation_token)) {
            $user->activation_token = Str::random(64);
            $user->save();
        }

        return $this->sendInvitationEmail($user);
    }

    /**
     * Dispatch FounderWelcomeEmail with HTTPS activation URL and log it.
     */
    protected function sendInvitationEmail(User $user): bool
    {
        try {
            $activationUrl = route('web.founder.activate', ['token' => $user->activation_token]);
            $mailable = new FounderWelcomeEmail($user, $activationUrl);
            Mail::to($user->email)->send($mailable);

            EmailLog::create([
                'user_id' => $user->id,
                'type'    => 'founder_welcome',
                'status'  => 'sent',
                'sent_at' => now(),
                'subject' => "You've Been Selected \u{2013} NumoniX Founder's Programme",
                'body'    => $mailable->render(),
            ]);

            return true;
        } catch (\Throwable $e) {
            Log::error("FounderWelcomeEmail failed for {$user->email}: " . $e->getMessage());
            return false;
        }
    }
}
