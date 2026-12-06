<?php

namespace App\Console\Commands;

use App\Enums\SubscriptionTier;
use App\Mail\FounderCheckoutEmail;
use App\Mail\FounderDay25ReminderEmail;
use App\Models\EmailLog;
use App\Models\User;
use App\Services\PaddleService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Processes Founder Programme lifecycle events daily:
 *
 * - Day 25: Send trial-ending reminder with optional personalised feedback link
 *   and £25/month Founder offer details (feedback invitation hidden if already submitted).
 * - Day 30: Generate applicant-specific Laravel-enforced checkout link pointing to Paddle
 *   £25/month Founder rate, valid for a configurable period (default 14 days).
 * - Trial Expiry (Day 30+): Immediately revert non-subscribing founders to Foundation (Free),
 *   while preserving their 14-day checkout link window.
 * - Offer Expiry (Day 44+): Automatically revoke expired unconverted Founder offers and
 *   invalidate their checkout tokens/links so expired links cannot be used.
 */
class ProcessFounderTrialsCommand extends Command
{
    protected $signature = 'founders:process-trials';
    protected $description = 'Process founder trials: Day 25 reminder, Day 30 checkout offer, trial downgrade, and 14-day offer expiry';

    protected PaddleService $paddleService;

    public function __construct(PaddleService $paddleService)
    {
        parent::__construct();
        $this->paddleService = $paddleService;
    }

    public function handle(): int
    {
        $this->info('Starting founder trial processing...');

        $this->processDay25();
        $this->processDay30Checkout();
        $this->processExpiredTrials();
        $this->processExpiredOffers();

        $this->info('Finished processing founder trials.');
        return 0;
    }

    /**
     * Day 25: Send trial-ending reminder (5 days remaining) to every active
     * unconverted founder, regardless of whether they completed feedback.
     */
    protected function processDay25(): void
    {
        $users = User::where('is_founder', true)
            ->whereNull('founder_converted_at')
            ->whereNull('founder_rate_revoked_at')
            ->whereNull('founder_day25_sent_at')
            ->where('founder_trial_ends_at', '<=', Carbon::now()->addDays(5))
            ->where('founder_trial_ends_at', '>', Carbon::now())
            ->get();

        foreach ($users as $user) {
            try {
                $user->ensureFeedbackToken();

                $mailable = new FounderDay25ReminderEmail($user);
                Mail::to($user->email)->send($mailable);

                $user->founder_day25_sent_at = now();
                $user->save();

                EmailLog::create([
                    'user_id' => $user->id,
                    'type'    => 'founder_day25',
                    'status'  => 'sent',
                    'sent_at' => now(),
                    'subject' => "Your NumoniX Founder Trial \u{2013} 5 Days Remaining",
                    'body'    => $mailable->render(),
                ]);

                $this->info("Day 25 email sent to {$user->email}");
            } catch (\Exception $e) {
                Log::error("Failed sending Day 25 email to {$user->email}: " . $e->getMessage());
            }
        }
    }

    /**
     * Day 30: Generate applicant-specific £25/month checkout offer (valid for
     * config('cashier.founder_offer_validity_days', 14) days) and email unconverted founders.
     */
    protected function processDay30Checkout(): void
    {
        $validityDays = max(1, (int) config('cashier.founder_offer_validity_days', 14));

        $users = User::where('is_founder', true)
            ->whereNull('founder_converted_at')
            ->whereNull('founder_rate_revoked_at')
            ->whereNull('founder_day30_sent_at')
            ->where('founder_trial_ends_at', '<=', Carbon::now())
            ->get();

        foreach ($users as $user) {
            try {
                $offerExpiresAt = $user->founder_offer_expires_at
                    ?: $user->founder_trial_ends_at->copy()->addDays($validityDays);

                // If offer window already lapsed (e.g. prolonged cron outage), revoke cleanly
                if ($offerExpiresAt->isPast()) {
                    $user->founder_rate_revoked_at = now();
                    $user->founder_offer_expires_at = $offerExpiresAt;
                    $user->founder_checkout_link = null;
                    $user->founder_checkout_token = null;
                    $user->save();
                    continue;
                }

                $user->ensureFeedbackToken();
                $token = $user->ensureCheckoutToken();

                $checkoutLink = $user->founder_checkout_link ?: route('founder.checkout.redirect', ['token' => $token]);

                $user->founder_offer_expires_at = $offerExpiresAt;
                $user->founder_checkout_link = $checkoutLink;
                $user->save();

                $mailable = new FounderCheckoutEmail($user, $checkoutLink);
                Mail::to($user->email)->send($mailable);

                $user->founder_day30_sent_at = now();
                $user->save();

                EmailLog::create([
                    'user_id' => $user->id,
                    'type'    => 'founder_day30_checkout',
                    'status'  => 'sent',
                    'sent_at' => now(),
                    'subject' => 'Continue Your NumoniX Journey at Your Exclusive Founder Rate',
                    'body'    => $mailable->render(),
                ]);

                $this->info("Day 30 checkout email sent to {$user->email}");
            } catch (\Exception $e) {
                Log::error("Failed sending Day 30 checkout email to {$user->email}: " . $e->getMessage());
            }
        }
    }

    /**
     * Revert unconverted Founders to Foundation (Free) immediately upon 30-day
     * trial expiry, while leaving their 14-day checkout offer intact.
     */
    protected function processExpiredTrials(): void
    {
        $users = User::where('is_founder', true)
            ->whereNull('founder_converted_at')
            ->where('founder_trial_ends_at', '<=', Carbon::now())
            ->whereIn('subscription_tier', [SubscriptionTier::Tier1->value, SubscriptionTier::Tier2->value])
            ->get();

        foreach ($users as $user) {
            $user->subscription_tier = SubscriptionTier::Foundation->value;
            $user->is_subscribed = false;
            $user->plan_name = SubscriptionTier::Foundation->label();
            $user->save();
            $this->info("Reverted expired trial founder {$user->email} to Foundation (Free)");
        }
    }

    /**
     * Automatically expire the 14-day Founder checkout offer once the validity
     * window closes without a paid conversion, preventing link reuse.
     */
    protected function processExpiredOffers(): void
    {
        $users = User::where('is_founder', true)
            ->whereNull('founder_converted_at')
            ->whereNull('founder_rate_revoked_at')
            ->whereNotNull('founder_offer_expires_at')
            ->where('founder_offer_expires_at', '<', Carbon::now())
            ->get();

        foreach ($users as $user) {
            $user->founder_rate_revoked_at = now();
            $user->founder_checkout_link = null;
            $user->founder_checkout_token = null;
            $user->save();
            $this->info("Expired 14-day Founder checkout offer for {$user->email}");
        }
    }
}
