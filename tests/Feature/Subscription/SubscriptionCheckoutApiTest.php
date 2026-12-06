<?php

namespace Tests\Feature\Subscription;

use App\Models\User;
use App\Services\PaddleService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class SubscriptionCheckoutApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_checkout_endpoint(): void
    {
        $response = $this->getJson('/api/subscription/checkout');
        $response->assertStatus(401);

        $responsePost = $this->postJson('/api/subscription/checkout');
        $responsePost->assertStatus(401);
    }

    public function test_authenticated_user_receives_checkout_url(): void
    {
        $user = User::factory()->create([
            'subscription_tier' => 'tier_1',
            'is_subscribed'     => false,
            'is_founder'        => false,
        ]);

        $mockPaddle = Mockery::mock(PaddleService::class);
        $mockPaddle->shouldReceive('generateCheckoutLink')
            ->once()
            ->andReturn('https://buy.paddle.com/checkout/test-session-123');

        $this->app->instance(PaddleService::class, $mockPaddle);

        $response = $this->actingAs($user)->postJson('/api/subscription/checkout');

        $response->assertStatus(200);
        $response->assertJson([
            'status' => 200,
            'data'   => [
                'checkout_url'     => 'https://buy.paddle.com/checkout/test-session-123',
                'is_founder_offer' => false,
            ],
        ]);
    }

    public function test_active_founder_gets_founder_checkout_offer(): void
    {
        $user = User::factory()->create([
            'subscription_tier'     => 'tier_2',
            'is_subscribed'         => true,
            'is_founder'            => true,
            'founder_trial_ends_at' => Carbon::now()->addDays(15),
            'founder_checkout_link' => null,
        ]);

        $mockPaddle = Mockery::mock(PaddleService::class);
        $mockPaddle->shouldReceive('generateCheckoutLink')
            ->once()
            ->andReturn('https://buy.paddle.com/checkout/founder-offer-456');

        $this->app->instance(PaddleService::class, $mockPaddle);

        $response = $this->actingAs($user)->getJson('/api/subscription/checkout');

        $response->assertStatus(200);
        $response->assertJson([
            'status' => 200,
            'data'   => [
                'checkout_url'     => 'https://buy.paddle.com/checkout/founder-offer-456',
                'is_founder_offer' => true,
            ],
        ]);

        $this->assertDatabaseHas('users', [
            'id'                    => $user->id,
            'founder_checkout_link' => 'https://buy.paddle.com/checkout/founder-offer-456',
        ]);
    }

    public function test_fallback_membership_url_when_paddle_api_returns_empty(): void
    {
        $user = User::factory()->create();

        $mockPaddle = Mockery::mock(PaddleService::class);
        $mockPaddle->shouldReceive('generateCheckoutLink')
            ->once()
            ->andReturn('');

        $this->app->instance(PaddleService::class, $mockPaddle);

        $response = $this->actingAs($user)->postJson('/api/subscription/checkout');

        $response->assertStatus(200);
        $this->assertEquals('https://numonix.app/membership', $response->json('data.checkout_url'));
    }

    public function test_non_founder_cannot_claim_founder_rate_even_if_requested(): void
    {
        config()->set('cashier.founder_price_id', 'pri_founder_25');
        config()->set('cashier.tier_2_price_id', 'pri_tier1_34');
        config()->set('cashier.tier_3_price_id', 'pri_tier2_49');

        $regularUser = User::factory()->create([
            'is_founder'        => false,
            'subscription_tier' => 'tier_1',
        ]);

        $this->assertSame('pri_tier2_49', PaddleService::resolvePriceId($regularUser, 'founder'));
        $this->assertSame('pri_tier1_34', PaddleService::resolvePriceId($regularUser, 'tier_2'));

        $mockPaddle = Mockery::mock(PaddleService::class);
        $mockPaddle->shouldReceive('generateCheckoutLink')
            ->once()
            ->withArgs(function ($user, $priceId, $customData) {
                return $priceId === 'pri_tier2_49' && ($customData['is_founder_offer'] ?? true) === false;
            })
            ->andReturn('https://buy.paddle.com/checkout/standard-tier2');
        $this->app->instance(PaddleService::class, $mockPaddle);

        $response = $this->actingAs($regularUser)->postJson('/api/subscription/checkout', [
            'tier' => 'founder',
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('data.is_founder_offer', false);
    }

    public function test_private_staging_membership_requires_auth_and_renders_paddle_sandbox(): void
    {
        $this->get(route('staging.membership'))->assertRedirect('/login');

        $admin = User::factory()->create(['role' => 'Admin']);
        $resp = $this->actingAs($admin)->get(route('staging.membership'));

        $resp->assertStatus(200);
        $resp->assertSee('Private NumoniX Membership Checkout');
        $resp->assertSee('34');
        $resp->assertSee('49');
        $resp->assertSee('25');
        $resp->assertSee('cdn.paddle.com/paddle/v2/paddle.js');
    }

    public function test_paddle_service_creates_real_transaction_checkout_url_and_renders_checkout_page(): void
    {
        config()->set('cashier.api_key', 'test_fake_api_key');
        config()->set('cashier.client_side_token', 'test_fake_client_token');
        config()->set('cashier.sandbox', true);
        config()->set('cashier.founder_price_id', 'pri_founder_25');

        \Illuminate\Support\Facades\Http::fake([
            '*/transactions' => \Illuminate\Support\Facades\Http::response([
                'data' => [
                    'id'       => 'txn_01unittest123',
                    'status'   => 'draft',
                    'checkout' => ['url' => 'https://localhost/?_ptxn=txn_01unittest123'],
                ],
            ], 201),
            '*/transactions/txn_01unittest123' => \Illuminate\Support\Facades\Http::response([
                'data' => [
                    'id'            => 'txn_01unittest123',
                    'currency_code' => 'GBP',
                    'details'       => ['totals' => ['total' => '2500']],
                    'items'         => [['price_id' => 'pri_founder_25']],
                ],
            ], 200),
        ]);

        $founder = User::factory()->create([
            'paddle_id'                => 'ctm_unit_01',
            'is_founder'               => true,
            'founder_trial_ends_at'    => now()->subDay(),
            'founder_offer_expires_at' => now()->addDays(13),
        ]);

        $service = app(PaddleService::class);
        $url = $service->generateFounderCheckoutLink($founder);

        $this->assertSame(route('paddle.checkout.page', ['_ptxn' => 'txn_01unittest123']), $url);

        $page = $this->get($url);
        $page->assertStatus(200);
        $page->assertSee('Tier 2 (Founder)');
        $page->assertSee('£25.00 / month');
        $page->assertSee('txn_01unittest123');
        $page->assertSee("Paddle.Environment.set('sandbox')", false);
    }
}
