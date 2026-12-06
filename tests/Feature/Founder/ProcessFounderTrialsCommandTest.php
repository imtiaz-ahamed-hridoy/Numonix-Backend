<?php

namespace Tests\Feature\Founder;

use App\Models\User;
use App\Mail\FounderDay25ReminderEmail;
use App\Mail\FounderCheckoutEmail;
use App\Services\PaddleService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Mockery;
use Tests\TestCase;

class ProcessFounderTrialsCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    public function test_day_25_reminder_is_sent_to_founders_within_5_days_of_expiry(): void
    {
        $user = User::factory()->create([
            'is_founder' => true,
            'founder_trial_ends_at' => Carbon::now()->addDays(3),
            'founder_day25_sent_at' => null,
            'founder_converted_at' => null,
            'subscription_tier' => 'tier_2',
            'is_subscribed' => true,
        ]);

        $this->artisan('founders:process-trials');

        $user->refresh();
        $this->assertNotNull($user->founder_day25_sent_at);
        Mail::assertSent(FounderDay25ReminderEmail::class, 1);
    }

    public function test_day_30_checkout_email_is_sent_with_paddle_link_when_trial_ends(): void
    {
        $user = User::factory()->create([
            'is_founder' => true,
            'founder_trial_ends_at' => Carbon::now()->subMinute(),
            'founder_day25_sent_at' => Carbon::now()->subDays(5),
            'founder_day30_sent_at' => null,
            'founder_converted_at' => null,
            'subscription_tier' => 'tier_3',
            'is_subscribed' => true,
        ]);

        $this->artisan('founders:process-trials');

        $user->refresh();
        $this->assertNotNull($user->founder_day30_sent_at);
        $this->assertNotNull($user->founder_checkout_token);
        $this->assertNotNull($user->founder_offer_expires_at);
        $this->assertEquals(
            route('founder.checkout.redirect', ['token' => $user->founder_checkout_token]),
            $user->founder_checkout_link
        );
        $this->assertEquals('tier_1', $user->subscription_tier);
        $this->assertFalse($user->is_subscribed);
        Mail::assertSent(FounderCheckoutEmail::class, 1);
    }

    public function test_founder_checkout_redirect_works_within_14_day_window_and_expires_after(): void
    {
        $mockPaddle = Mockery::mock(PaddleService::class);
        $mockPaddle->shouldReceive('generateFounderCheckoutLink')
            ->once()
            ->andReturn('https://sandbox-buy.paddle.com/checkout/founder-25');
        $this->app->instance(PaddleService::class, $mockPaddle);

        $activeOfferUser = User::factory()->create([
            'is_founder'               => true,
            'founder_trial_ends_at'    => Carbon::now()->subDays(2),
            'founder_offer_expires_at' => Carbon::now()->addDays(12),
            'founder_checkout_token'   => 'VALID_OFFER_TOKEN_123',
            'founder_converted_at'     => null,
            'subscription_tier'        => 'tier_1',
            'is_subscribed'            => false,
        ]);

        $resp = $this->get(route('founder.checkout.redirect', ['token' => 'VALID_OFFER_TOKEN_123']));
        $resp->assertRedirect('https://sandbox-buy.paddle.com/checkout/founder-25');

        $expiredOfferUser = User::factory()->create([
            'is_founder'               => true,
            'founder_trial_ends_at'    => Carbon::now()->subDays(16),
            'founder_offer_expires_at' => Carbon::now()->subDays(2),
            'founder_checkout_token'   => 'EXPIRED_OFFER_TOKEN_456',
            'founder_checkout_link'    => 'https://api.numonix.app/founder/checkout/EXPIRED_OFFER_TOKEN_456',
            'founder_converted_at'     => null,
        ]);

        $expiredResp = $this->get(route('founder.checkout.redirect', ['token' => 'EXPIRED_OFFER_TOKEN_456']));
        $expiredResp->assertStatus(410);
        $expiredResp->assertViewIs('frontend.founder.checkout_expired');

        $expiredOfferUser->refresh();
        $this->assertNotNull($expiredOfferUser->founder_rate_revoked_at);
        $this->assertNull($expiredOfferUser->founder_checkout_token);
        $this->assertNull($expiredOfferUser->founder_checkout_link);
    }

    public function test_process_expired_offers_automatically_revokes_after_validity_period(): void
    {
        $user = User::factory()->create([
            'is_founder'               => true,
            'founder_trial_ends_at'    => Carbon::now()->subDays(16),
            'founder_offer_expires_at' => Carbon::now()->subDays(1),
            'founder_day25_sent_at'    => Carbon::now()->subDays(21),
            'founder_day30_sent_at'    => Carbon::now()->subDays(16),
            'founder_checkout_token'   => 'STALE_TOKEN',
            'founder_checkout_link'    => 'https://api.numonix.app/founder/checkout/STALE_TOKEN',
            'founder_converted_at'     => null,
            'founder_rate_revoked_at'  => null,
        ]);

        $this->artisan('founders:process-trials');

        $user->refresh();
        $this->assertNotNull($user->founder_rate_revoked_at);
        $this->assertNull($user->founder_checkout_token);
        $this->assertNull($user->founder_checkout_link);
        $this->assertFalse($user->isEligibleForFounderRate());
    }

    public function test_expired_unconverted_founder_is_downgraded_after_grace_period(): void
    {
        $user = User::factory()->create([
            'is_founder' => true,
            'founder_trial_ends_at' => Carbon::now()->subDays(2), // 2 days past trial (past 1-day grace)
            'founder_converted_at' => null,
            'subscription_tier' => 'tier_2',
            'is_subscribed' => true,
        ]);

        $this->artisan('founders:process-trials');

        $user->refresh();
        $this->assertEquals('tier_1', $user->subscription_tier);
        $this->assertFalse($user->is_subscribed);
    }

    public function test_converted_founder_is_not_downgraded(): void
    {
        $user = User::factory()->create([
            'is_founder' => true,
            'founder_trial_ends_at' => Carbon::now()->subDays(5),
            'founder_converted_at' => Carbon::now()->subDays(2),
            'subscription_tier' => 'tier_2',
            'is_subscribed' => true,
        ]);

        $this->artisan('founders:process-trials');

        $user->refresh();
        $this->assertEquals('tier_2', $user->subscription_tier);
        $this->assertTrue($user->is_subscribed);
    }
}
