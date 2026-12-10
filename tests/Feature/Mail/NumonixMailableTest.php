<?php

namespace Tests\Feature\Mail;

use App\Mail\FounderCheckoutEmail;
use App\Mail\FounderConversionWelcomeEmail;
use App\Mail\FounderDay25ReminderEmail;
use App\Mail\FounderReviewCompletionEmail;
use App\Mail\FounderWelcomeEmail;
use App\Mail\OTP;
use App\Mail\VerificationSuccessMail;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * NumonixMailableTest
 * ===================
 *
 * Verifies that every NumoniX Mailable:
 *   1. Renders without throwing exceptions (no missing-variable errors)
 *   2. Has the correct exact subject line
 *   3. Contains none of the forbidden legacy strings
 *   4. Can be dispatched via the numonix:test-emails Artisan command
 *
 * These tests run offline (no SMTP, no live DB rows needed).
 * Mail::fake() is used for dispatch tests.
 */
class NumonixMailableTest extends TestCase
{
    /** Build a fully-populated in-memory sample user (no DB hit) */
    private function sampleUser(): User
    {
        $user = new User();
        $user->id                       = 999999;
        $user->name                     = 'Lee West';
        $user->email                    = 'test@numonix.test';
        $user->subscription_tier        = 'tier_3';
        $user->plan_name                = 'Tier 2 (Founder)';
        $user->is_founder               = true;
        $user->is_subscribed            = true;
        $user->founder_trial_ends_at    = Carbon::now()->addDays(5);
        $user->founder_converted_at     = null;
        $user->founder_review_completed = false;
        $user->founder_checkout_link    = 'https://buy.paddle.com/checkout/SAMPLE';
        $user->activation_token         = 'SAMPLE_TOKEN_123';
        $user->email_verified_at        = now();
        return $user;
    }

    /** All Mailables to test, keyed by friendly name */
    private function allMailables(): array
    {
        $user = $this->sampleUser();
        return [
            'OTP Verify'          => new OTP('123456', $user, 'Your NumoniX verification code', 'verify'),
            'VerificationSuccess' => new VerificationSuccessMail($user),
            'OTP Reset'           => new OTP('654321', $user, 'Your NumoniX password reset code', 'reset'),
            'FounderWelcome'      => new FounderWelcomeEmail($user, 'https://api.numonix.app/founder/activate/TOKEN'),
            'FounderDay25'        => new FounderDay25ReminderEmail($user),
            'FounderCheckout'     => new FounderCheckoutEmail($user, 'https://api.numonix.app/founder/checkout/SAMPLE'),
            'FounderConversion'   => new FounderConversionWelcomeEmail($user),
        ];
    }

    // ── 1. Render tests ───────────────────────────────────────────────────────

    /**
     * @dataProvider mailableProvider
     */
    public function test_mailable_renders_without_exception(string $key, string $class): void
    {
        $mailables = $this->allMailables();
        $this->assertArrayHasKey($key, $mailables, "Mailable key \"{$key}\" not found in registry");

        $html = $mailables[$key]->render();
        $this->assertNotEmpty($html, "{$key} rendered empty HTML");
    }

    public static function mailableProvider(): array
    {
        return [
            ['OTP Verify',          OTP::class],
            ['VerificationSuccess', VerificationSuccessMail::class],
            ['OTP Reset',           OTP::class],
            ['FounderWelcome',      FounderWelcomeEmail::class],
            ['FounderDay25',        FounderDay25ReminderEmail::class],
            ['FounderCheckout',     FounderCheckoutEmail::class],
            ['FounderConversion',   FounderConversionWelcomeEmail::class],
        ];
    }

    // ── 2. Subject tests ─────────────────────────────────────────────────────

    public function test_otp_verify_subject(): void
    {
        $m = new OTP('123456', $this->sampleUser(), 'Your NumoniX verification code', 'verify');
        $this->assertSame('Your NumoniX verification code', $m->envelope()->subject);
    }

    public function test_otp_reset_subject(): void
    {
        $m = new OTP('654321', $this->sampleUser(), 'Your NumoniX password reset code', 'reset');
        $this->assertSame('Your NumoniX password reset code', $m->envelope()->subject);
    }

    // ── 3. Forbidden legacy strings in rendered HTML ──────────────────────────

    /**
     * @dataProvider mailableProvider
     */
    public function test_no_legacy_strings_in_rendered_html(string $key): void
    {
        $forbidden = [
            'Tier 3',
            'Tier 2 Pass',
            'Tier 2 Founder',    // correct form: 'Tier 2 (Founder)'
            'Founder Trial (Tier 2 Pass)',
            'Grandsave',
            'NID card',
            'NID Card',
            'N/A',               // old footer placeholder
            '24.99',
        ];

        $mailables = $this->allMailables();
        $html = $mailables[$key]->render();

        foreach ($forbidden as $bad) {
            $this->assertStringNotContainsString(
                $bad,
                $html,
                "{$key} contains forbidden string \"{$bad}\" in rendered HTML"
            );
        }

        $this->assertStringContainsString('numonix-logo-light.png', $html);
        $this->assertStringContainsString('numonix-logo-dark.png', $html);
        $this->assertStringContainsString('alt="NumoniX"', $html);
    }

    public function test_founder_mailables_have_updated_subjects_reply_to_and_conditional_feedback(): void
    {
        $user = $this->sampleUser();
        $user->founder_feedback_token = 'TOKEN_XYZ';

        $welcome = new FounderWelcomeEmail($user);
        $this->assertSame("You've Been Selected \u{2013} NumoniX Founder's Programme", $welcome->envelope()->subject);
        $this->assertSame('support@numonix.app', $welcome->envelope()->replyTo[0]->address);
        $welcomeHtml = $welcome->render();
        foreach ([
            'premium lessons and quizzes',
            'Core Theory',
            'Full Functional Ear Training',
            'All Case Studies',
            'Harmonic Builder',
            'Advanced Insights',
            'FNH Composition Tools',
            'Learning progress tracking',
            'continually evolving learning platform',
            'Activate Your 30-Day Founder Access',
            '&pound;25 per month',
            'Novavec Ltd',
            'Phoenix Business Centre',
        ] as $requiredContent) {
            $this->assertStringContainsString($requiredContent, $welcomeHtml);
        }
        $this->assertStringContainsString('/founder/activate/SAMPLE_TOKEN_123', $welcomeHtml);

        $day25 = new FounderDay25ReminderEmail($user);
        $this->assertSame("Your NumoniX Founder Trial \u{2013} 5 Days Remaining", $day25->envelope()->subject);
        $this->assertSame('support@numonix.app', $day25->envelope()->replyTo[0]->address);
        $day25Html = $day25->render();
        $this->assertStringContainsString('/founder/feedback/TOKEN_XYZ', $day25Html);
        $this->assertStringContainsString('&pound;25 per month', $day25Html);

        $checkout = new FounderCheckoutEmail($user, 'https://api.numonix.app/founder/checkout/CO_TOKEN');
        $this->assertSame('Continue Your NumoniX Journey at Your Exclusive Founder Rate', $checkout->envelope()->subject);
        $this->assertStringContainsString('CO_TOKEN', $checkout->render());
        $this->assertStringContainsString('/founder/feedback/TOKEN_XYZ', $checkout->render());

        // Hide feedback invitation once feedback is submitted while still rendering the email
        $user->founder_review_completed = true;
        $day25Hidden = (new FounderDay25ReminderEmail($user))->render();
        $this->assertStringNotContainsString('/founder/feedback/TOKEN_XYZ', $day25Hidden);
        $this->assertStringContainsString('&pound;25 per month', $day25Hidden);

        $checkoutHidden = (new FounderCheckoutEmail($user, 'https://api.numonix.app/founder/checkout/CO_TOKEN'))->render();
        $this->assertStringNotContainsString('/founder/feedback/TOKEN_XYZ', $checkoutHidden);
        $this->assertStringContainsString('CO_TOKEN', $checkoutHidden);

        $conversion = new FounderConversionWelcomeEmail($user);
        $this->assertSame('Welcome to Your NumoniX Founder Membership', $conversion->envelope()->subject);
        $this->assertSame('support@numonix.app', $conversion->envelope()->replyTo[0]->address);
        $conversionHtml = $conversion->render();
        foreach ([
            'premium lessons and quizzes',
            'Core Theory',
            'Full Functional Ear Training',
            'All Case Studies',
            'Harmonic Builder',
            'Advanced Insights',
            'FNH Composition Tools',
            'Learning progress tracking',
            'expanding library of content',
            '&pound;25 per month',
            'manage or cancel your subscription',
            'Simply open the NumoniX app',
            'Novavec Ltd',
            'Phoenix Business Centre',
        ] as $requiredContent) {
            $this->assertStringContainsString($requiredContent, $conversionHtml);
        }
    }

    // ── 4. Artisan command tests ──────────────────────────────────────────────

    public function test_command_sends_all_emails_via_mail_fake(): void
    {
        Mail::fake();

        $this->artisan('numonix:test-emails', [
            'email' => 'test@example.com',
        ])->assertExitCode(0);

        // Verify OTP, VerificationSuccess, and Founder mailables were dispatched
        Mail::assertSent(OTP::class);
        Mail::assertSent(VerificationSuccessMail::class);
        Mail::assertSent(FounderWelcomeEmail::class);
        Mail::assertSent(FounderDay25ReminderEmail::class);
        Mail::assertSent(FounderCheckoutEmail::class);
        Mail::assertSent(FounderConversionWelcomeEmail::class);
        Mail::assertNotSent(FounderReviewCompletionEmail::class);
    }

    public function test_command_dry_run_does_not_dispatch_mail(): void
    {
        Mail::fake();

        $this->artisan('numonix:test-emails', [
            'email'     => 'test@example.com',
            '--dry-run' => true,
        ])->assertExitCode(0);

        Mail::assertNothingSent();
    }

    public function test_command_fails_on_invalid_email(): void
    {
        $this->artisan('numonix:test-emails', [
            'email' => 'not-a-valid-email',
        ])->assertExitCode(1);
    }

    public function test_command_sends_specific_type(): void
    {
        Mail::fake();

        $this->artisan('numonix:test-emails', [
            'email'  => 'test@example.com',
            '--type' => 'otp_verify',
        ])->assertExitCode(0);

        Mail::assertSent(OTP::class);
        // Should NOT send founder emails when type=otp_verify
        Mail::assertNotSent(FounderWelcomeEmail::class);
    }

    // ── 5. No social login routes in API ─────────────────────────────────────

    public function test_social_login_api_routes_do_not_exist(): void
    {
        $this->post('/api/social/login')->assertStatus(404);
        $this->post('/api/social/apple/callback')->assertStatus(404);
    }

    // ── 6. /register web route is removed ────────────────────────────────────

    public function test_web_register_route_returns_404(): void
    {
        $this->get('/register')->assertStatus(404);
        $this->post('/register')->assertStatus(404);
    }
}
