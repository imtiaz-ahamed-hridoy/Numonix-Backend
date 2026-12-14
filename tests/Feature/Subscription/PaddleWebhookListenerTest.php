<?php

namespace Tests\Feature\Subscription;

use App\Http\Middleware\ValidatePaddleWebhookPayload;
use App\Listeners\PaddleWebhookListener;
use App\Mail\FounderConversionWelcomeEmail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Laravel\Paddle\Events\WebhookReceived;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PaddleWebhookListenerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    public function test_late_webhook_for_deleted_user_does_not_match_a_new_account_by_email(): void
    {
        $reusedEmailUser = User::factory()->create([
            'email' => 'reused-address@example.test',
            'paddle_id' => 'ctm_new_account',
            'subscription_tier' => 'tier_1',
            'is_subscribed' => false,
        ]);

        app(PaddleWebhookListener::class)->handle(new WebhookReceived([
            'event_type' => 'subscription.created',
            'data' => [
                'id' => 'sub_old_account',
                'customer_id' => 'ctm_deleted_account',
                'customer' => ['id' => 'ctm_deleted_account', 'email' => 'reused-address@example.test'],
                'custom_data' => ['user_id' => 999999999],
                'status' => 'active',
            ],
        ]));

        $reusedEmailUser->refresh();
        $this->assertFalse($reusedEmailUser->is_subscribed);
        $this->assertSame('tier_1', $reusedEmailUser->subscription_tier);
        $this->assertSame('ctm_new_account', $reusedEmailUser->paddle_id);
        $this->assertNull($reusedEmailUser->paddle_subscription_id);
    }

    public function test_webhook_with_conflicting_customer_and_user_ids_is_ignored(): void
    {
        $customerOwner = User::factory()->create([
            'paddle_id' => 'ctm_owner_a',
            'subscription_tier' => 'tier_1',
            'is_subscribed' => false,
        ]);
        $customDataOwner = User::factory()->create([
            'paddle_id' => 'ctm_owner_b',
            'subscription_tier' => 'tier_1',
            'is_subscribed' => false,
        ]);

        app(PaddleWebhookListener::class)->handle(new WebhookReceived([
            'event_type' => 'subscription.created',
            'data' => [
                'id' => 'sub_conflict',
                'customer_id' => 'ctm_owner_a',
                'custom_data' => ['user_id' => $customDataOwner->id],
                'status' => 'active',
            ],
        ]));

        $this->assertFalse($customerOwner->refresh()->is_subscribed);
        $this->assertFalse($customDataOwner->refresh()->is_subscribed);
        $this->assertNull($customerOwner->paddle_subscription_id);
        $this->assertNull($customDataOwner->paddle_subscription_id);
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

    public function test_subscription_created_extracts_next_billing_date_from_payload(): void
    {
        $user = User::factory()->create([
            'paddle_id' => 'ctm_bill01',
            'subscription_tier' => 'tier_1',
            'is_subscribed' => false,
        ]);

        $nextBilled = '2026-10-24T00:00:00Z';
        $listener = app(PaddleWebhookListener::class);
        $event = new WebhookReceived([
            'event_type' => 'subscription.created',
            'data' => [
                'customer_id' => 'ctm_bill01',
                'status' => 'active',
                'next_billed_at' => $nextBilled,
                'custom_data' => ['user_id' => $user->id],
            ],
        ]);

        $listener->handle($event);

        $user->refresh();
        $this->assertTrue($user->is_subscribed);
        $this->assertNotNull($user->next_billing_date);
        $this->assertEquals('2026-10-24', $user->next_billing_date->format('Y-m-d'));
    }

    public function test_subscription_created_extracts_plan_name_from_price_items(): void
    {
        $user = User::factory()->create([
            'paddle_id' => 'ctm_plan01',
            'subscription_tier' => 'tier_1',
            'is_subscribed' => false,
        ]);

        $listener = app(PaddleWebhookListener::class);
        $event = new WebhookReceived([
            'event_type' => 'subscription.created',
            'data' => [
                'customer_id' => 'ctm_plan01',
                'status' => 'active',
                'custom_data' => ['user_id' => $user->id],
                'items' => [
                    ['price' => ['id' => 'pri_abc', 'name' => 'Tier 2']],
                ],
            ],
        ]);

        $listener->handle($event);

        $user->refresh();
        $this->assertEquals('Tier 2', $user->plan_name);
    }

    public function test_subscription_activated_event_also_upgrades_user(): void
    {
        $user = User::factory()->create([
            'paddle_id' => 'ctm_activated01',
            'subscription_tier' => 'tier_1',
            'is_subscribed' => false,
        ]);

        $listener = app(PaddleWebhookListener::class);
        $event = new WebhookReceived([
            'event_type' => 'subscription.activated',
            'data' => [
                'customer_id' => 'ctm_activated01',
                'status' => 'active',
                'custom_data' => ['user_id' => $user->id],
            ],
        ]);

        $listener->handle($event);

        $user->refresh();
        $this->assertTrue($user->is_subscribed);
        $this->assertEquals('tier_2', $user->subscription_tier);
    }

    public function test_subscription_updated_syncs_next_billing_date_and_plan_name(): void
    {
        $user = User::factory()->create([
            'paddle_id' => 'ctm_upd01',
            'subscription_tier' => 'tier_2',
            'is_subscribed' => true,
        ]);

        $listener = app(PaddleWebhookListener::class);
        $event = new WebhookReceived([
            'event_type' => 'subscription.updated',
            'data' => [
                'customer_id' => 'ctm_upd01',
                'status' => 'active',
                'next_billed_at' => '2026-11-24T00:00:00Z',
                'custom_data' => ['user_id' => $user->id],
                'items' => [
                    ['price' => ['id' => 'pri_abc', 'name' => 'Tier 2 Standard']],
                ],
            ],
        ]);

        $listener->handle($event);

        $user->refresh();
        $this->assertTrue($user->is_subscribed);
        $this->assertEquals('tier_3', $user->subscription_tier);
        $this->assertEquals('2026-11-24', $user->next_billing_date->format('Y-m-d'));
        $this->assertEquals('Tier 2 Standard', $user->plan_name);
    }

    public function test_subscription_updated_clears_billing_on_pause(): void
    {
        $user = User::factory()->create([
            'paddle_id' => 'ctm_paused01',
            'subscription_tier' => 'tier_2',
            'is_subscribed' => true,
            'plan_name' => 'Tier 2',
        ]);

        $listener = app(PaddleWebhookListener::class);
        $event = new WebhookReceived([
            'event_type' => 'subscription.updated',
            'data' => [
                'customer_id' => 'ctm_paused01',
                'status' => 'paused',
                'custom_data' => ['user_id' => $user->id],
            ],
        ]);

        $listener->handle($event);

        $user->refresh();
        $this->assertFalse($user->is_subscribed);
        $this->assertEquals('tier_1', $user->subscription_tier);
        $this->assertNull($user->plan_name);
        $this->assertNull($user->next_billing_date);
    }

    public function test_involuntary_pause_does_not_permanently_revoke_founder_rate(): void
    {
        $user = $this->convertedFounder('ctm_founder_paused', 'sub_founder_paused');

        app(PaddleWebhookListener::class)->handle(new WebhookReceived([
            'event_type' => 'subscription.updated',
            'data' => [
                'id' => 'sub_founder_paused',
                'customer_id' => 'ctm_founder_paused',
                'status' => 'paused',
                'custom_data' => ['user_id' => $user->id],
            ],
        ]));

        $user->refresh();
        $this->assertFalse($user->is_subscribed);
        $this->assertSame('tier_1', $user->subscription_tier);
        $this->assertNull($user->plan_name);
        $this->assertNull($user->next_billing_date);
        $this->assertNull($user->founder_rate_revoked_at);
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
        $this->assertNull($user->plan_name);
        $this->assertNull($user->next_billing_date);
        // Permanent record preserved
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
        $this->assertEquals('tier_3', $user->subscription_tier);
        $this->assertTrue($user->is_subscribed);
        $this->assertEquals('Tier 2 (Founder)', $user->plan_name);
        // Lifetime deal — no recurring billing date
        $this->assertNull($user->next_billing_date);

        Mail::assertSent(FounderConversionWelcomeEmail::class, 1);
    }

    public function test_transaction_completed_idempotent_does_not_resend_email(): void
    {
        $user = User::factory()->create([
            'paddle_id' => 'ctm_already_converted',
            'is_founder' => true,
            'founder_converted_at' => now()->subDays(5),
            'subscription_tier' => 'tier_2',
            'is_subscribed' => true,
        ]);

        $listener = app(PaddleWebhookListener::class);
        $event = new WebhookReceived([
            'event_type' => 'transaction.completed',
            'data' => [
                'customer_id' => 'ctm_already_converted',
                'custom_data' => [
                    'user_id' => $user->id,
                    'is_founder_offer' => true,
                ],
            ],
        ]);

        $listener->handle($event);

        // Email must NOT be re-sent for already-converted founder (idempotency)
        Mail::assertNotSent(FounderConversionWelcomeEmail::class);
    }

    public function test_transaction_completed_founder_saves_next_billing_date(): void
    {
        $user = User::factory()->create([
            'paddle_id' => 'ctm_renewal_999',
            'is_founder' => true,
            'founder_converted_at' => null,
            'subscription_tier' => 'tier_2',
        ]);

        $listener = app(PaddleWebhookListener::class);
        $event = new WebhookReceived([
            'event_type' => 'transaction.completed',
            'data' => [
                'customer_id' => 'ctm_renewal_999',
                'next_billed_at' => '2027-11-28T00:00:00Z',
                'custom_data' => [
                    'user_id' => $user->id,
                    'is_founder_offer' => true,
                ],
            ],
        ]);

        $listener->handle($event);

        $user->refresh();
        $this->assertEquals('tier_3', $user->subscription_tier);
        $this->assertEquals('Tier 2 (Founder)', $user->plan_name);
        $this->assertNotNull($user->next_billing_date);
        $this->assertEquals('2027-11-28', $user->next_billing_date->format('Y-m-d'));
    }

    public function test_subscription_canceled_revokes_founder_rate_and_clears_checkout_token(): void
    {
        $user = User::factory()->create([
            'paddle_id' => 'ctm_cancel_founder',
            'is_founder' => true,
            'founder_converted_at' => now()->subMonths(2),
            'founder_checkout_token' => 'TOK_CANCEL',
            'founder_checkout_link' => 'https://api.numonix.app/founder/checkout/TOK_CANCEL',
            'paddle_subscription_id' => 'sub_cancel_founder',
            'subscription_tier' => 'tier_3',
            'is_subscribed' => true,
        ]);

        $listener = app(PaddleWebhookListener::class);
        $listener->handle(new WebhookReceived([
            'event_type' => 'subscription.canceled',
            'data' => [
                'customer_id' => 'ctm_cancel_founder',
                'id' => 'sub_cancel_founder',
                'cancellation_reason' => 'customer_request',
                'custom_data' => ['user_id' => $user->id],
            ],
        ]));

        $user->refresh();
        $this->assertFalse($user->is_subscribed);
        $this->assertEquals('tier_1', $user->subscription_tier);
        $this->assertNotNull($user->founder_rate_revoked_at);
        $this->assertNull($user->founder_checkout_token);
        $this->assertNull($user->founder_checkout_link);
        $this->assertFalse($user->isEligibleForFounderRate());
    }

    public static function nonRevokingRefundCases(): array
    {
        return [
            'pending request' => ['pending_approval', 'full', 'service_issue'],
            'rejected request' => ['rejected', 'full', 'service_issue'],
            'partial refund' => ['approved', 'partial', 'service_issue'],
            'duplicate charge' => ['approved', 'full', 'duplicate transaction'],
            'incorrect charge' => ['approved', 'full', 'incorrect charge'],
            'Paddle error reason' => ['approved', 'full', 'error'],
        ];
    }

    #[DataProvider('nonRevokingRefundCases')]
    public function test_non_qualifying_refund_does_not_change_active_founder(string $status, string $type, string $reason): void
    {
        $user = $this->convertedFounder('ctm_refund_nonqualifying', 'sub_refund_nonqualifying');

        $listener = app(PaddleWebhookListener::class);
        $listener->handle(new WebhookReceived([
            'event_type' => 'adjustment.updated',
            'data' => [
                'customer_id' => 'ctm_refund_nonqualifying',
                'action' => 'refund',
                'status' => $status,
                'type' => $type,
                'reason' => $reason,
                'subscription_id' => 'sub_refund_nonqualifying',
                'custom_data' => ['user_id' => $user->id],
            ],
        ]));

        $user->refresh();
        $this->assertTrue($user->is_subscribed);
        $this->assertSame('tier_3', $user->subscription_tier);
        $this->assertNull($user->founder_rate_revoked_at);
        $this->assertNull($user->founder_full_refund_approved_at);
        $this->assertTrue($user->isEligibleForFounderRate());
    }

    public function test_approved_full_refund_only_revokes_when_same_membership_is_terminated(): void
    {
        $user = $this->convertedFounder('ctm_refund_full', 'sub_refund_full');
        $listener = app(PaddleWebhookListener::class);

        $listener->handle(new WebhookReceived([
            'event_type' => 'adjustment.updated',
            'data' => [
                'customer_id' => 'ctm_refund_full',
                'action' => 'refund',
                'status' => 'approved',
                'type' => 'full',
                'reason' => 'service_issue',
                'subscription_id' => 'sub_refund_full',
                'custom_data' => ['user_id' => $user->id],
            ],
        ]));

        $user->refresh();
        $this->assertTrue($user->is_subscribed, 'A refund approval alone must not terminate the membership.');
        $this->assertNull($user->founder_rate_revoked_at);
        $this->assertNotNull($user->founder_full_refund_approved_at);

        $listener->handle(new WebhookReceived([
            'event_type' => 'subscription.canceled',
            'data' => [
                'id' => 'sub_refund_full',
                'customer_id' => 'ctm_refund_full',
                'custom_data' => ['user_id' => $user->id],
            ],
        ]));

        $user->refresh();
        $this->assertFalse($user->is_subscribed);
        $this->assertSame('tier_1', $user->subscription_tier);
        $this->assertNotNull($user->founder_rate_revoked_at);
    }

    public function test_approved_full_refund_is_bound_to_the_current_founder_subscription(): void
    {
        $user = $this->convertedFounder('ctm_legacy_founder', 'sub_current_founder');
        $listener = app(PaddleWebhookListener::class);

        $listener->handle(new WebhookReceived([
            'event_type' => 'adjustment.updated',
            'data' => [
                'customer_id' => 'ctm_legacy_founder',
                'action' => 'refund',
                'status' => 'approved',
                'type' => 'full',
                'reason' => 'service_issue',
                'subscription_id' => 'sub_old_founder',
                'custom_data' => ['user_id' => $user->id],
            ],
        ]));

        $user->refresh();
        $this->assertTrue($user->is_subscribed);
        $this->assertSame('sub_current_founder', $user->paddle_subscription_id);
        $this->assertNull($user->founder_full_refund_approved_at);
        $this->assertNull($user->founder_rate_revoked_at);
    }

    public function test_legacy_active_founder_subscription_is_verified_before_tracking_full_refund(): void
    {
        config()->set('cashier.api_key', 'test_api_key');
        config()->set('cashier.sandbox', true);
        config()->set('cashier.founder_price_id', 'pri_test_founder');
        Http::fake([
            'https://sandbox-api.paddle.com/subscriptions/sub_legacy_founder' => Http::response([
                'data' => [
                    'status' => 'active',
                    'items' => [['price' => ['id' => 'pri_test_founder']]],
                ],
            ], 200),
        ]);
        $user = $this->convertedFounder('ctm_legacy_active', 'sub_unused_placeholder');
        $user->paddle_subscription_id = null;
        $user->save();

        app(PaddleWebhookListener::class)->handle(new WebhookReceived([
            'event_type' => 'adjustment.updated',
            'data' => [
                'customer_id' => 'ctm_legacy_active',
                'action' => 'refund',
                'status' => 'approved',
                'type' => 'full',
                'reason' => 'service_issue',
                'subscription_id' => 'sub_legacy_founder',
                'custom_data' => ['user_id' => $user->id],
            ],
        ]));

        $user->refresh();
        $this->assertSame('sub_legacy_founder', $user->paddle_subscription_id);
        $this->assertNotNull($user->founder_full_refund_approved_at);
        $this->assertNull($user->founder_rate_revoked_at);
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/subscriptions/sub_legacy_founder'));
    }

    public function test_voluntary_cancellation_is_confirmed_from_paddle_subscription_history(): void
    {
        config()->set('cashier.api_key', 'test_api_key');
        config()->set('cashier.sandbox', true);
        Http::fake([
            'https://sandbox-api.paddle.com/subscriptions/sub_customer_cancel/history' => Http::response([
                'data' => [[
                    'reason' => 'customer_request',
                    'detail' => ['action' => 'subscription_canceled'],
                ]],
            ], 200),
        ]);
        $user = $this->convertedFounder('ctm_customer_cancel', 'sub_customer_cancel');

        app(PaddleWebhookListener::class)->handle(new WebhookReceived([
            'event_type' => 'subscription.canceled',
            'data' => [
                'id' => 'sub_customer_cancel',
                'customer_id' => 'ctm_customer_cancel',
                'custom_data' => ['user_id' => $user->id],
            ],
        ]));

        $this->assertNotNull($user->fresh()->founder_rate_revoked_at);
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/subscriptions/sub_customer_cancel/history'));
    }

    public function test_non_customer_cancellation_ends_access_without_revoking_founder_rate(): void
    {
        config()->set('cashier.api_key', 'test_api_key');
        config()->set('cashier.sandbox', true);
        Http::fake([
            'https://sandbox-api.paddle.com/subscriptions/sub_seller_cancel/history' => Http::response([
                'data' => [[
                    'reason' => 'seller_request',
                    'detail' => ['action' => 'subscription_canceled'],
                ]],
            ], 200),
        ]);
        $user = $this->convertedFounder('ctm_seller_cancel', 'sub_seller_cancel');

        app(PaddleWebhookListener::class)->handle(new WebhookReceived([
            'event_type' => 'subscription.canceled',
            'data' => [
                'id' => 'sub_seller_cancel',
                'customer_id' => 'ctm_seller_cancel',
                'custom_data' => ['user_id' => $user->id],
            ],
        ]));

        $user->refresh();
        $this->assertFalse($user->is_subscribed);
        $this->assertSame('tier_1', $user->subscription_tier);
        $this->assertNull($user->founder_rate_revoked_at);
    }

    private function convertedFounder(string $customerId, string $subscriptionId): User
    {
        return User::factory()->create([
            'paddle_id' => $customerId,
            'paddle_subscription_id' => $subscriptionId,
            'is_founder' => true,
            'founder_converted_at' => now()->subDays(5),
            'subscription_tier' => 'tier_3',
            'is_subscribed' => true,
            'plan_name' => 'Tier 2 (Founder)',
        ]);
    }

    public function test_transaction_payment_failed_does_not_activate_subscription(): void
    {
        $user = User::factory()->create([
            'paddle_id' => 'ctm_fail_01',
            'subscription_tier' => 'tier_1',
            'is_subscribed' => false,
        ]);

        $listener = app(PaddleWebhookListener::class);
        $listener->handle(new WebhookReceived([
            'event_type' => 'transaction.payment_failed',
            'data' => [
                'id' => 'txn_fail_123',
                'customer_id' => 'ctm_fail_01',
                'custom_data' => ['user_id' => $user->id],
            ],
        ]));

        $user->refresh();
        $this->assertFalse($user->is_subscribed);
        $this->assertEquals('tier_1', $user->subscription_tier);
    }

    public function test_revoked_or_expired_founder_cannot_convert_via_transaction_completed(): void
    {
        $user = User::factory()->create([
            'paddle_id' => 'ctm_revoked_01',
            'is_founder' => true,
            'founder_converted_at' => null,
            'founder_rate_revoked_at' => now()->subDay(),
            'subscription_tier' => 'tier_1',
            'is_subscribed' => false,
        ]);

        $listener = app(PaddleWebhookListener::class);
        $listener->handle(new WebhookReceived([
            'event_type' => 'transaction.completed',
            'data' => [
                'customer_id' => 'ctm_revoked_01',
                'custom_data' => [
                    'user_id' => $user->id,
                    'is_founder_offer' => true,
                ],
            ],
        ]));

        $user->refresh();
        $this->assertNull($user->founder_converted_at);
        $this->assertEquals('tier_1', $user->subscription_tier);
        $this->assertFalse($user->is_subscribed);
        Mail::assertNotSent(FounderConversionWelcomeEmail::class);
    }

    public function test_webhook_middleware_fails_closed_in_production_without_secret(): void
    {
        config()->set('cashier.webhook_secret', '');

        $middleware = new ValidatePaddleWebhookPayload;
        $request = Request::create('/paddle/webhook', 'POST', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode(['event_type' => 'transaction.completed']));

        $origEnv = $this->app['env'];
        $this->app['env'] = 'production';
        try {
            $resp = $middleware->handle($request, fn () => response('ok', 200));
            $this->assertSame(503, $resp->getStatusCode());
        } finally {
            $this->app['env'] = $origEnv;
        }
    }
}
