<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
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
            'is_subscribed'     => false,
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
            'is_founder'            => true,
            'founder_trial_ends_at' => now()->addDays(10),
            'subscription_tier'     => 'tier_3',
        ]);
        $this->assertTrue($user->isFounderTrialActive());

        $this->actingAs($user)->postJson('/api/profile/delete-account', ['password' => 'password'])
            ->assertOk();

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        Http::assertNothingSent();
    }

    public function test_paying_member_subscription_is_cancelled_immediately_then_user_and_cashier_rows_deleted(): void
    {
        $this->fakePaddleWithSubscriptions('ctm_member', ['sub_member']);

        $user = User::factory()->create([
            'paddle_id'              => 'ctm_member',
            'paddle_subscription_id' => 'sub_member',
            'subscription_tier'      => 'tier_2',
            'is_subscribed'          => true,
            'plan_name'              => 'Tier 1',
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
            'paddle_id'              => 'ctm_founder',
            'paddle_subscription_id' => null,
            'is_founder'             => true,
            'founder_trial_ends_at'  => now()->subDays(40),
            'founder_converted_at'   => now()->subDays(20),
            'subscription_tier'      => 'tier_3',
            'is_subscribed'          => true,
            'plan_name'              => 'Tier 2 (Founder)',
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
            'paddle_id'              => $customerId,
            'paddle_subscription_id' => $subscriptionId,
            'subscription_tier'      => 'tier_2',
            'is_subscribed'          => true,
        ]);
        $this->createCashierRows($user, $customerId, $subscriptionId);

        return $user;
    }

    private function createCashierRows(User $user, string $customerId, string $subscriptionId): void
    {
        Customer::forceCreate([
            'billable_id'   => $user->id,
            'billable_type' => $user->getMorphClass(),
            'paddle_id'     => $customerId,
            'name'          => $user->name,
            'email'         => $user->email,
        ]);

        $subscription = Subscription::forceCreate([
            'billable_id'   => $user->id,
            'billable_type' => $user->getMorphClass(),
            'type'          => 'default',
            'paddle_id'     => $subscriptionId,
            'status'        => 'active',
        ]);

        SubscriptionItem::forceCreate([
            'subscription_id' => $subscription->id,
            'product_id'      => 'pro_test',
            'price_id'        => 'pri_test',
            'status'          => 'active',
            'quantity'        => 1,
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
