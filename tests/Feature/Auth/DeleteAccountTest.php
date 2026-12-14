<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Laravel\Paddle\Customer;
use Laravel\Paddle\Subscription;
use Laravel\Paddle\SubscriptionItem;
use Tests\TestCase;

/**
 * POST /api/profile/delete-account must cancel every live Paddle
 * subscription immediately before deleting the account, and must delete
 * nothing if Paddle fails.
 */
class DeleteAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_account_deletion_requires_a_password(): void
    {
        Http::fake();
        $user = User::factory()->create();

        $this->actingAs($user)->postJson('/api/profile/delete-account')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');

        $this->assertDatabaseHas('users', ['id' => $user->id]);
        Http::assertNothingSent();
    }

    public function test_account_deletion_rejects_an_incorrect_password_before_calling_paddle(): void
    {
        Http::fake();
        $user = User::factory()->create([
            'paddle_id' => 'ctm_wrong_password',
            'is_subscribed' => true,
        ]);

        $this->actingAs($user)->postJson('/api/profile/delete-account', ['password' => 'not-the-password'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');

        $this->assertDatabaseHas('users', ['id' => $user->id]);
        Http::assertNothingSent();
    }

    public function test_database_failure_does_not_expose_exception_details_or_delete_the_user(): void
    {
        Http::fake();
        $user = User::factory()->create();
        $databaseManager = DB::getFacadeRoot();

        try {
            DB::partialMock()->shouldReceive('transaction')
                ->once()
                ->andThrow(new \RuntimeException('sensitive SQL diagnostic'));

            $response = $this->actingAs($user)
                ->postJson('/api/profile/delete-account', ['password' => 'password']);
        } finally {
            DB::swap($databaseManager);
        }

        $response->assertInternalServerError()
            ->assertDontSee('sensitive SQL diagnostic')
            ->assertJson(['message' => 'Account could not be deleted. Please try again or contact support.']);

        $this->assertDatabaseHas('users', ['id' => $user->id]);
        Http::assertNothingSent();
    }

    private const API = 'https://sandbox-api.paddle.com';

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();

        config([
            'cashier.api_key' => 'test_paddle_key',
            'cashier.sandbox' => true,
        ]);
    }

    public function test_free_user_is_deleted_without_calling_paddle(): void
    {
        Http::fake();
        $user = User::factory()->create([
            'subscription_tier' => 'tier_1',
            'is_subscribed' => false,
        ]);

        $this->actingAs($user)->postJson('/api/profile/delete-account', ['password' => 'password'])
            ->assertOk()
            ->assertJson(['message' => 'Account deleted successfully']);

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        Http::assertNothingSent();
    }

    public function test_trial_founder_is_deleted_without_calling_paddle(): void
    {
        Http::fake();
        $user = User::factory()->create([
            'is_founder' => true,
            'founder_trial_ends_at' => now()->addDays(10),
            'subscription_tier' => 'tier_3',
        ]);
        $this->assertTrue($user->isFounderTrialActive());

        $this->actingAs($user)->postJson('/api/profile/delete-account', ['password' => 'password'])
            ->assertOk();

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        Http::assertNothingSent();
    }

    public function test_subscribed_account_without_a_paddle_customer_id_is_not_deleted(): void
    {
        Http::fake();
        $user = User::factory()->create([
            'paddle_id' => null,
            'paddle_subscription_id' => null,
            'is_subscribed' => true,
        ]);

        $this->actingAs($user)->postJson('/api/profile/delete-account', ['password' => 'password'])
            ->assertStatus(502);

        $this->assertDatabaseHas('users', ['id' => $user->id]);
        Http::assertNothingSent();
    }

    public function test_local_live_subscription_without_a_paddle_customer_id_is_not_deleted(): void
    {
        Http::fake();
        $user = User::factory()->create([
            'paddle_id' => null,
            'paddle_subscription_id' => null,
            'is_subscribed' => false,
        ]);
        Subscription::forceCreate([
            'billable_id' => $user->id,
            'billable_type' => $user->getMorphClass(),
            'type' => 'default',
            'paddle_id' => 'sub_orphaned_customer_mapping',
            'status' => 'active',
        ]);

        $this->actingAs($user)->postJson('/api/profile/delete-account', ['password' => 'password'])
            ->assertStatus(502);

        $this->assertDatabaseHas('users', ['id' => $user->id]);
        Http::assertNothingSent();
    }

    public function test_conflicting_user_and_cashier_customer_ids_fail_closed(): void
    {
        Http::fake();
        $user = User::factory()->create([
            'paddle_id' => 'ctm_user_mapping',
            'paddle_subscription_id' => 'sub_customer_mapping',
            'is_subscribed' => true,
        ]);
        $this->createCashierRows($user, 'ctm_cashier_mapping', 'sub_customer_mapping');

        $this->actingAs($user)->postJson('/api/profile/delete-account', ['password' => 'password'])
            ->assertStatus(502);

        $this->assertDatabaseHas('users', ['id' => $user->id]);
        $this->assertDatabaseHas('customers', ['paddle_id' => 'ctm_cashier_mapping']);
        Http::assertNothingSent();
    }

    public function test_paying_member_subscription_is_cancelled_immediately_then_user_and_cashier_rows_deleted(): void
    {
        $this->fakePaddleWithSubscriptions('ctm_member', ['sub_member']);

        $user = User::factory()->create([
            'paddle_id' => 'ctm_member',
            'paddle_subscription_id' => 'sub_member',
            'subscription_tier' => 'tier_2',
            'is_subscribed' => true,
            'plan_name' => 'Tier 1',
        ]);
        $this->createCashierRows($user, 'ctm_member', 'sub_member');

        $this->actingAs($user)->postJson('/api/profile/delete-account', ['password' => 'password'])
            ->assertOk();

        $this->assertCancelledImmediately(['sub_member']);
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertDatabaseMissing('customers', ['paddle_id' => 'ctm_member']);
        $this->assertDatabaseMissing('subscriptions', ['paddle_id' => 'sub_member']);
        $this->assertDatabaseCount('subscription_items', 0);
    }

    public function test_converted_founder_subscription_is_found_in_paddle_even_when_not_stored_locally(): void
    {
        // Older Founder rows may have no paddle_subscription_id and no Cashier
        // subscription row: the live subscription must come from Paddle.
        $this->fakePaddleWithSubscriptions('ctm_founder', ['sub_founder']);

        $user = User::factory()->create([
            'paddle_id' => 'ctm_founder',
            'paddle_subscription_id' => null,
            'is_founder' => true,
            'founder_trial_ends_at' => now()->subDays(40),
            'founder_converted_at' => now()->subDays(20),
            'subscription_tier' => 'tier_3',
            'is_subscribed' => true,
            'plan_name' => 'Tier 2 (Founder)',
        ]);

        $this->actingAs($user)->postJson('/api/profile/delete-account', ['password' => 'password'])
            ->assertOk();

        $this->assertCancelledImmediately(['sub_founder']);
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_every_live_subscription_is_cancelled(): void
    {
        $this->fakePaddleWithSubscriptions('ctm_multi', ['sub_one', 'sub_two']);

        $user = User::factory()->create(['paddle_id' => 'ctm_multi', 'is_subscribed' => true]);

        $this->actingAs($user)->postJson('/api/profile/delete-account', ['password' => 'password'])
            ->assertOk();

        $this->assertCancelledImmediately(['sub_one', 'sub_two']);
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_subscriptions_are_cancelled_across_all_paddle_pages(): void
    {
        $firstPageIds = array_map(fn (int $number) => 'sub_'.str_pad((string) $number, 26, '0', STR_PAD_LEFT), range(1, 200));
        $lastId = 'sub_'.str_pad('201', 26, '0', STR_PAD_LEFT);
        $firstPageLastId = end($firstPageIds);
        $nextUrl = self::API.'/subscriptions?'.http_build_query([
            'customer_id' => 'ctm_many',
            'status' => 'active,trialing,past_due,paused',
            'per_page' => 200,
            'after' => $firstPageLastId,
        ]);

        Http::fake([
            self::API.'/subscriptions?*' => Http::sequence()
                ->push([
                    'data' => array_map(fn ($id) => ['id' => $id, 'customer_id' => 'ctm_many', 'status' => 'active'], $firstPageIds),
                    'meta' => ['pagination' => ['has_more' => true, 'next' => $nextUrl]],
                ], 200)
                ->push([
                    'data' => [['id' => $lastId, 'customer_id' => 'ctm_many', 'status' => 'active']],
                    'meta' => ['pagination' => ['has_more' => false, 'next' => $nextUrl]],
                ], 200),
            self::API.'/subscriptions/*/cancel' => fn (Request $request) => preg_match(
                '#/subscriptions/([^/]+)/cancel$#',
                parse_url($request->url(), PHP_URL_PATH) ?? '',
                $matches
            ) === 1
                ? Http::response(['data' => ['id' => $matches[1], 'status' => 'canceled']], 200)
                : Http::response([], 500),
        ]);

        $user = User::factory()->create(['paddle_id' => 'ctm_many', 'is_subscribed' => true]);

        $this->actingAs($user)->postJson('/api/profile/delete-account', ['password' => 'password'])
            ->assertOk();

        $cancelRequests = Http::recorded(fn (Request $request) => $request->method() === 'POST'
            && str_ends_with(parse_url($request->url(), PHP_URL_PATH) ?? '', '/cancel'));

        $this->assertCount(201, $cancelRequests);
        $this->assertTrue($cancelRequests->every(fn ($pair) => $pair[0]['effective_from'] === 'immediately'));
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_active_subscription_scheduled_to_cancel_is_requested_to_cancel_immediately(): void
    {
        Http::fake([
            self::API.'/subscriptions?*' => Http::response([
                'data' => [[
                    'id' => 'sub_scheduled',
                    'customer_id' => 'ctm_scheduled',
                    'status' => 'active',
                    'scheduled_change' => [
                        'action' => 'cancel',
                        'effective_at' => now()->addDays(10)->toIso8601String(),
                    ],
                ]],
                'meta' => ['pagination' => ['has_more' => false, 'next' => self::API.'/subscriptions?customer_id=ctm_scheduled']],
            ], 200),
            self::API.'/subscriptions/sub_scheduled/cancel' => Http::response([
                'data' => ['id' => 'sub_scheduled', 'status' => 'canceled', 'scheduled_change' => null],
            ], 200),
        ]);

        $user = User::factory()->create(['paddle_id' => 'ctm_scheduled', 'is_subscribed' => true]);

        $this->actingAs($user)->postJson('/api/profile/delete-account', ['password' => 'password'])
            ->assertOk();

        Http::assertSent(fn (Request $request) => $request->method() === 'POST'
            && $request->url() === self::API.'/subscriptions/sub_scheduled/cancel'
            && $request['effective_from'] === 'immediately');
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_paused_subscription_is_requested_to_cancel_immediately(): void
    {
        Http::fake([
            self::API.'/subscriptions?*' => Http::response([
                'data' => [[
                    'id' => 'sub_paused',
                    'customer_id' => 'ctm_paused',
                    'status' => 'paused',
                ]],
                'meta' => ['pagination' => ['has_more' => false, 'next' => self::API.'/subscriptions']],
            ], 200),
            self::API.'/subscriptions/sub_paused/cancel' => Http::response([
                'data' => ['id' => 'sub_paused', 'status' => 'canceled'],
            ], 200),
        ]);

        $user = User::factory()->create(['paddle_id' => 'ctm_paused', 'is_subscribed' => false]);

        $this->actingAs($user)->postJson('/api/profile/delete-account', ['password' => 'password'])
            ->assertOk();

        Http::assertSent(fn (Request $request) => $request->method() === 'POST'
            && $request->url() === self::API.'/subscriptions/sub_paused/cancel'
            && $request['effective_from'] === 'immediately');
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_account_is_retained_when_paddle_rejects_cancellation_near_billing(): void
    {
        Http::fake([
            self::API.'/subscriptions?*' => Http::response([
                'data' => [[
                    'id' => 'sub_near_billing',
                    'customer_id' => 'ctm_near_billing',
                    'status' => 'active',
                    'next_billed_at' => now()->addMinutes(10)->toIso8601String(),
                ]],
                'meta' => ['pagination' => ['has_more' => false, 'next' => self::API.'/subscriptions']],
            ], 200),
            self::API.'/subscriptions/sub_near_billing/cancel' => Http::response([], 400),
        ]);

        $user = $this->subscribedUserWithCashierRows('ctm_near_billing', 'sub_near_billing');

        $this->actingAs($user)->postJson('/api/profile/delete-account', ['password' => 'password'])
            ->assertStatus(502);

        $this->assertNothingDeleted($user, 'ctm_near_billing', 'sub_near_billing');
        Http::assertSent(fn (Request $request) => $request->method() === 'POST'
            && $request->url() === self::API.'/subscriptions/sub_near_billing/cancel'
            && $request['effective_from'] === 'immediately');
    }

    public function test_account_is_not_deleted_when_paddle_does_not_confirm_immediate_cancellation(): void
    {
        Http::fake([
            self::API.'/subscriptions?*' => Http::response([
                'data' => [[
                    'id' => 'sub_not_canceled',
                    'customer_id' => 'ctm_not_canceled',
                    'status' => 'active',
                ]],
                'meta' => ['pagination' => ['has_more' => false, 'next' => self::API.'/subscriptions']],
            ], 200),
            self::API.'/subscriptions/sub_not_canceled/cancel' => Http::response([
                'data' => [
                    'id' => 'sub_not_canceled',
                    'status' => 'active',
                    'scheduled_change' => ['action' => 'cancel'],
                ],
            ], 200),
        ]);

        $user = $this->subscribedUserWithCashierRows('ctm_not_canceled', 'sub_not_canceled');

        $this->actingAs($user)->postJson('/api/profile/delete-account', ['password' => 'password'])
            ->assertStatus(502);

        $this->assertNothingDeleted($user, 'ctm_not_canceled', 'sub_not_canceled');
    }

    public function test_invalid_pagination_cursor_fails_closed_without_cancelling_or_deleting(): void
    {
        Http::fake([
            self::API.'/subscriptions?*' => Http::response([
                'data' => [['id' => 'sub_cursor', 'customer_id' => 'ctm_cursor', 'status' => 'active']],
                'meta' => ['pagination' => [
                    'has_more' => true,
                    'next' => 'https://attacker.example/subscriptions?after=sub_cursor',
                ]],
            ], 200),
        ]);

        $user = $this->subscribedUserWithCashierRows('ctm_cursor', 'sub_cursor');

        $this->actingAs($user)->postJson('/api/profile/delete-account', ['password' => 'password'])
            ->assertStatus(502);

        $this->assertNothingDeleted($user, 'ctm_cursor', 'sub_cursor');
        Http::assertNotSent(fn (Request $request) => $request->method() === 'POST'
            && str_ends_with(parse_url($request->url(), PHP_URL_PATH) ?? '', '/cancel'));
    }

    public function test_subscription_without_customer_id_fails_closed_without_cancelling_or_deleting(): void
    {
        Http::fake([
            self::API.'/subscriptions?*' => Http::response([
                'data' => [['id' => 'sub_missing_customer', 'status' => 'active']],
                'meta' => ['pagination' => ['has_more' => false, 'next' => self::API.'/subscriptions']],
            ], 200),
        ]);

        $user = $this->subscribedUserWithCashierRows('ctm_missing_customer', 'sub_missing_customer');

        $this->actingAs($user)->postJson('/api/profile/delete-account', ['password' => 'password'])
            ->assertStatus(502);

        $this->assertNothingDeleted($user, 'ctm_missing_customer', 'sub_missing_customer');
        Http::assertNotSent(fn (Request $request) => $request->method() === 'POST'
            && str_ends_with(parse_url($request->url(), PHP_URL_PATH) ?? '', '/cancel'));
    }

    public function test_account_is_retained_when_a_later_cancel_fails_after_an_earlier_cancel_succeeded(): void
    {
        Http::fake([
            self::API.'/subscriptions?*' => Http::response([
                'data' => [
                    ['id' => 'sub_first', 'customer_id' => 'ctm_partial', 'status' => 'active'],
                    ['id' => 'sub_second', 'customer_id' => 'ctm_partial', 'status' => 'active'],
                ],
                'meta' => ['pagination' => ['has_more' => false, 'next' => self::API.'/subscriptions']],
            ], 200),
            self::API.'/subscriptions/sub_first/cancel' => Http::response([
                'data' => ['id' => 'sub_first', 'status' => 'canceled'],
            ], 200),
            self::API.'/subscriptions/sub_second/cancel' => Http::response('Bad Gateway', 502),
        ]);

        $user = $this->subscribedUserWithCashierRows('ctm_partial', 'sub_first');

        $this->actingAs($user)->postJson('/api/profile/delete-account', ['password' => 'password'])
            ->assertStatus(502);

        $this->assertNothingDeleted($user, 'ctm_partial', 'sub_first');
        Http::assertSent(fn (Request $request) => $request->method() === 'POST'
            && $request->url() === self::API.'/subscriptions/sub_first/cancel'
            && $request['effective_from'] === 'immediately');
        Http::assertSent(fn (Request $request) => $request->method() === 'POST'
            && $request->url() === self::API.'/subscriptions/sub_second/cancel'
            && $request['effective_from'] === 'immediately');
    }

    public function test_nothing_is_deleted_when_paddle_cannot_be_reached(): void
    {
        Http::fake(['*' => Http::failedConnection('Connection timed out')]);

        $user = $this->subscribedUserWithCashierRows('ctm_down', 'sub_down');
        $user->createToken('app');

        $this->actingAs($user)->postJson('/api/profile/delete-account', ['password' => 'password'])
            ->assertStatus(502)
            ->assertJsonPath('message', fn ($m) => str_contains($m, 'your account has not been deleted'));

        $this->assertNothingDeleted($user, 'ctm_down', 'sub_down');
        $this->assertSame(1, $user->tokens()->count());
    }

    public function test_nothing_is_deleted_when_paddle_returns_an_error(): void
    {
        Http::fake([
            self::API.'/subscriptions?*' => Http::response([
                'error' => ['type' => 'request_error', 'code' => 'internal_error', 'detail' => 'Something went wrong'],
            ], 500),
        ]);

        $user = $this->subscribedUserWithCashierRows('ctm_err', 'sub_err');

        $this->actingAs($user)->postJson('/api/profile/delete-account', ['password' => 'password'])
            ->assertStatus(502);

        $this->assertNothingDeleted($user, 'ctm_err', 'sub_err');
    }

    public function test_nothing_is_deleted_when_the_cancel_call_fails(): void
    {
        Http::fake([
            self::API.'/subscriptions?*' => Http::response(['data' => [['id' => 'sub_stuck', 'status' => 'active']]], 200),
            self::API.'/subscriptions/sub_stuck/cancel' => Http::response('Bad Gateway', 502),
        ]);

        $user = $this->subscribedUserWithCashierRows('ctm_stuck', 'sub_stuck');

        $this->actingAs($user)->postJson('/api/profile/delete-account', ['password' => 'password'])
            ->assertStatus(502);

        $this->assertNothingDeleted($user, 'ctm_stuck', 'sub_stuck');
    }

    /* ------------------------------------------------------------------ */

    /**
     * Fake Paddle: the list endpoint returns the given live subscriptions for
     * the customer, and each cancel succeeds.
     */
    private function fakePaddleWithSubscriptions(string $customerId, array $subscriptionIds): void
    {
        $fakes = [
            self::API.'/subscriptions?*' => Http::response([
                'data' => array_map(fn ($id) => ['id' => $id, 'customer_id' => $customerId, 'status' => 'active'], $subscriptionIds),
                'meta' => ['pagination' => ['has_more' => false, 'next' => self::API.'/subscriptions']],
            ], 200),
        ];

        foreach ($subscriptionIds as $id) {
            $fakes[self::API."/subscriptions/{$id}/cancel"] = Http::response([
                'data' => ['id' => $id, 'status' => 'canceled', 'canceled_at' => now()->toIso8601String()],
            ], 200);
        }

        Http::fake($fakes);
    }

    private function assertCancelledImmediately(array $subscriptionIds): void
    {
        Http::assertSent(fn (Request $r) => $r->method() === 'GET'
            && str_starts_with($r->url(), self::API.'/subscriptions?')
            && str_contains($r->url(), 'customer_id=')
            && str_contains(urldecode($r->url()), 'status=active,trialing,past_due,paused'));

        foreach ($subscriptionIds as $id) {
            Http::assertSent(fn (Request $r) => $r->method() === 'POST'
                && $r->url() === self::API."/subscriptions/{$id}/cancel"
                && $r['effective_from'] === 'immediately');
        }
    }

    private function subscribedUserWithCashierRows(string $customerId, string $subscriptionId): User
    {
        $user = User::factory()->create([
            'paddle_id' => $customerId,
            'paddle_subscription_id' => $subscriptionId,
            'subscription_tier' => 'tier_2',
            'is_subscribed' => true,
        ]);
        $this->createCashierRows($user, $customerId, $subscriptionId);

        return $user;
    }

    private function createCashierRows(User $user, string $customerId, string $subscriptionId): void
    {
        Customer::forceCreate([
            'billable_id' => $user->id,
            'billable_type' => $user->getMorphClass(),
            'paddle_id' => $customerId,
            'name' => $user->name,
            'email' => $user->email,
        ]);

        $subscription = Subscription::forceCreate([
            'billable_id' => $user->id,
            'billable_type' => $user->getMorphClass(),
            'type' => 'default',
            'paddle_id' => $subscriptionId,
            'status' => 'active',
        ]);

        SubscriptionItem::forceCreate([
            'subscription_id' => $subscription->id,
            'product_id' => 'pro_test',
            'price_id' => 'pri_test',
            'status' => 'active',
            'quantity' => 1,
        ]);
    }

    private function assertNothingDeleted(User $user, string $customerId, string $subscriptionId): void
    {
        $this->assertDatabaseHas('users', ['id' => $user->id, 'is_subscribed' => true]);
        $this->assertDatabaseHas('customers', ['paddle_id' => $customerId]);
        $this->assertDatabaseHas('subscriptions', ['paddle_id' => $subscriptionId]);
        $this->assertDatabaseCount('subscription_items', 1);
    }
}
