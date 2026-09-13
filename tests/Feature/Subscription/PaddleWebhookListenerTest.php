<?php

namespace Tests\Feature\Subscription;

use App\Models\User;
use App\Listeners\PaddleWebhookListener;
use App\Mail\FounderConversionWelcomeEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Laravel\Paddle\Events\WebhookReceived;
use Tests\TestCase;

class PaddleWebhookListenerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    public function test_subscription_created_updates_user_tier_and_status(): void
    {
        $user = User::factory()->create([
            'paddle_id' => 'ctm_12345',
            'subscription_tier' => 'tier_1',
            'is_subscribed' => false,
        ]);

        $listener = app(PaddleWebhookListener::class);
        $event = new WebhookReceived([
            'event_type' => 'subscription.created',
            'data' => [
                'customer_id' => 'ctm_12345',
                'status' => 'active',
                'custom_data' => ['user_id' => $user->id],
            ],
        ]);

        $listener->handle($event);

        $user->refresh();
        $this->assertTrue($user->is_subscribed);
        $this->assertEquals('tier_2', $user->subscription_tier);
        $this->assertEquals('Tier 2', $user->plan_name);
    }

    public function test_subscription_canceled_resets_user_to_tier_1(): void
    {
        $convertedAt = now()->subDays(10);
        $user = User::factory()->create([
            'paddle_id' => 'ctm_12345',
            'subscription_tier' => 'tier_2',
            'is_subscribed' => true,
            'is_founder' => true,
            'founder_converted_at' => $convertedAt,
            'founder_checkout_link' => 'https://buy.paddle.com/some-link',
        ]);

        $listener = app(PaddleWebhookListener::class);
        $event = new WebhookReceived([
            'event_type' => 'subscription.canceled',
            'data' => [
                'customer_id' => 'ctm_12345',
                'custom_data' => ['user_id' => $user->id],
            ],
        ]);

        $listener->handle($event);

        $user->refresh();
        $this->assertFalse($user->is_subscribed);
        $this->assertEquals('tier_1', $user->subscription_tier);
        $this->assertNull($user->founder_checkout_link);
        $this->assertNotNull($user->founder_converted_at);
    }

    public function test_transaction_completed_converts_founder(): void
    {
        $user = User::factory()->create([
            'paddle_id' => 'ctm_99999',
            'is_founder' => true,
            'founder_converted_at' => null,
            'subscription_tier' => 'tier_2',
        ]);

        $listener = app(PaddleWebhookListener::class);
        $event = new WebhookReceived([
            'event_type' => 'transaction.completed',
            'data' => [
                'customer_id' => 'ctm_99999',
                'custom_data' => [
                    'user_id' => $user->id,
                    'is_founder_offer' => true,
                ],
            ],
        ]);

        $listener->handle($event);

        $user->refresh();
        $this->assertNotNull($user->founder_converted_at);
        $this->assertEquals('tier_2', $user->subscription_tier);
        $this->assertTrue($user->is_subscribed);
        $this->assertEquals('Tier 2 Founder', $user->plan_name);

        Mail::assertSent(FounderConversionWelcomeEmail::class, 1);
    }
}
