<?php

namespace App\Console\Commands;

use App\Mail\FounderCheckoutEmail;
use App\Mail\FounderConversionWelcomeEmail;
use App\Mail\FounderDay25ReminderEmail;
use App\Mail\FounderReviewCompletionEmail;
use App\Mail\FounderWelcomeEmail;
use App\Mail\OTP;
use App\Mail\VerificationSuccessMail;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Mail;

/**
 * NumoniX Test-Emails Artisan Command
 * ====================================
 *
 * Usage:
 *   php artisan numonix:test-emails lee@example.com
 *   php artisan numonix:test-emails lee@example.com --type=otp_verify
 *   php artisan numonix:test-emails lee@example.com --dry-run
 *
 * To add a new email template to the test suite (3 steps):
 *   1. Import your Mailable class at the top of this file.
 *   2. Add an entry to the $registry array in buildRegistry() with a
 *      descriptive key, the Mailable instance, and an expected subject.
 *   3. Done — the command and all SQA tests pick it up automatically.
 *
 * NEVER store real user data here — all sample data is in-memory only.
 * This command never touches the database (no DB::, no User::find()).
 */
class SendNumonixTestEmails extends Command
{
    protected $signature = 'numonix:test-emails
        {email : Recipient email address for the test delivery}
        {--type=all : Template key to send, or "all" for every template}
        {--dry-run : Render and validate templates without sending over SMTP}';

    protected $description = 'Send test versions of every NumoniX email template to a given address.';

    /**
     * Build the registry of all Mailable classes with realistic in-memory sample data.
     *
     * Keys are human-readable template identifiers used with --type=<key>.
     * Each entry has:
     *   'label'    — friendly name shown in console output
     *   'mailable' — a fully-constructed Mailable instance (no live DB rows)
     *   'subject'  — expected subject line string (used by SQA tests)
     */
    protected function buildRegistry(User $sampleUser): array
    {
        return [
            'otp_verify' => [
                'label'    => 'Email Verification OTP',
                'mailable' => new OTP('123456', $sampleUser, 'Your NumoniX verification code', 'verify'),
                'subject'  => 'Your NumoniX verification code',
            ],
            'verification_success' => [
                'label'    => 'Welcome to NumoniX (Verification Successful)',
                'mailable' => new VerificationSuccessMail($sampleUser),
                'subject'  => 'Welcome to NumoniX',
            ],
            'otp_reset' => [
                'label'    => 'Password Reset OTP',
                'mailable' => new OTP('654321', $sampleUser, 'Your NumoniX password reset code', 'reset'),
                'subject'  => 'Your NumoniX password reset code',
            ],
            'founder_welcome' => [
                'label'    => 'Founder Welcome (Activation Link)',
                'mailable' => new FounderWelcomeEmail($sampleUser, 'https://api.numonix.app/founder/activate/SAMPLE_TOKEN'),
                'subject'  => "Welcome to the NumoniX Founder's Programme!",
            ],
            'founder_day25' => [
                'label'    => 'Founder Day 25 Reminder',
                'mailable' => new FounderDay25ReminderEmail($sampleUser),
                'subject'  => "Your NumoniX Founder's Trial ends in 5 days",
            ],
            'founder_checkout' => [
                'label'    => 'Founder £24.99 Checkout Link',
                'mailable' => new FounderCheckoutEmail($sampleUser, $sampleUser->founder_checkout_link),
                'subject'  => "Your exclusive NumoniX Founder's rate — act now",
            ],
            'founder_conversion' => [
                'label'    => 'Founder Conversion Welcome (Post-Payment)',
                'mailable' => new FounderConversionWelcomeEmail($sampleUser),
                'subject'  => "Welcome to the NumoniX Founder's Club!",
            ],
            'founder_review' => [
                'label'    => 'Founder Review Completion Thank-You',
                'mailable' => new FounderReviewCompletionEmail($sampleUser),
                'subject'  => 'Thank You for Your Feedback',
            ],
        ];
    }

    /**
     * Build an in-memory sample User — no DB query, no test data pollution.
     */
    protected function buildSampleUser(string $recipientEmail): User
    {
        $user = new User();
        $user->id                      = 999999;
        $user->name                    = 'Lee West';
        $user->email                   = $recipientEmail;
        $user->subscription_tier       = 'tier_3';
        $user->plan_name               = 'Tier 2 (Founder)';
        $user->is_founder              = true;
        $user->is_subscribed           = true;
        $user->founder_trial_ends_at   = Carbon::now()->addDays(5);
        $user->founder_converted_at    = null;
        $user->founder_review_completed = false;
        $user->founder_checkout_link   = 'https://buy.paddle.com/checkout/SAMPLE_LINK';
        $user->activation_token        = 'SAMPLE_ACTIVATION_TOKEN_DO_NOT_USE';
        $user->email_verified_at       = now();
        return $user;
    }

    /**
     * Execute the command.
     */
    public function handle(): int
    {
        $email = $this->argument('email');
        $type  = $this->option('type');
        $dryRun = $this->option('dry-run');

        // ── 1. Validate email ─────────────────────────────────────────────────
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error("❌  Invalid email address: \"{$email}\"");
            $this->line("    Usage: php artisan numonix:test-emails your@email.com");
            return self::FAILURE;
        }

        // ── 2. SMTP sanity warning ────────────────────────────────────────────
        if (! $dryRun) {
            $mailer = config('mail.default');
            $host   = config('mail.mailers.smtp.host', '');
            if (in_array($mailer, ['log', 'array'], true) || empty($host)) {
                $this->warn("⚠️   MAIL_MAILER is set to \"{$mailer}\" (or SMTP host is empty).");
                $this->warn("    Emails will NOT be delivered over real SMTP.");
                $this->warn("    Set MAIL_MAILER=smtp + SMTP credentials in .env to send live.");
                $this->newLine();
            }
        }

        // ── 3. Build registry + sample user ──────────────────────────────────
        $sampleUser = $this->buildSampleUser($email);
        $registry   = $this->buildRegistry($sampleUser);

        // ── 4. Filter by --type ───────────────────────────────────────────────
        if ($type !== 'all') {
            if (! isset($registry[$type])) {
                $this->error("❌  Unknown template key: \"{$type}\"");
                $this->line("    Available keys: " . implode(', ', array_keys($registry)));
                return self::FAILURE;
            }
            $registry = [$type => $registry[$type]];
        }

        // ── 5. Send / dry-run each template ──────────────────────────────────
        $mode = $dryRun ? '<fg=cyan>[DRY RUN]</>' : '<fg=green>[SEND]</>';
        $this->line("\n  NumoniX Test-Emails — {$mode}  Recipient: <fg=yellow>{$email}</>");
        $this->line("  " . str_repeat('─', 60));

        $success = 0;
        $failed  = 0;

        foreach ($registry as $key => $entry) {
            /** @var Mailable $mailable */
            $mailable = $entry['mailable'];
            $label    = $entry['label'];

            try {
                if ($dryRun) {
                    // Render HTML only — throws if view or variable is missing
                    $mailable->render();
                    $this->line("  <fg=cyan>✓ DRY-RUN</> [{$key}] {$label}");
                } else {
                    Mail::to($email)->send($mailable);
                    $this->line("  <fg=green>✓ SENT</> [{$key}] {$label}  → {$email}");
                }
                $success++;
            } catch (\Throwable $e) {
                $this->error("  ✗ FAILED [{$key}] {$label}");
                $this->line("    " . $e->getMessage());
                $failed++;
            }
        }

        $this->line("  " . str_repeat('─', 60));
        $this->line("  Completed: <fg=green>{$success} OK</>  <fg=red>{$failed} failed</>\n");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
