<?php

namespace Tests\Feature\Subscription;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubscriptionStatusApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_subscription_status(): void
    {
        $response = $this->getJson('/api/subscription/status');

        $response->assertStatus(401);
    }

    public function test_regular_user_subscription_status(): void
    {
        $user = User::factory()->create([
            'subscription_tier' => 'tier_1',
            'is_subscribed' => false,
            'is_founder' => false,
        ]);

        $response = $this->actingAs($user)->getJson('/api/subscription/status');

        $response->assertStatus(200);
        $response->assertJson([
            'status' => 200,
            'data' => [
                'subscription_tier' => 'tier_1',
                'is_subscribed' => false,
                'is_founder' => false,
            ],
        ]);
    }

    public function test_founder_trial_subscription_status(): void
    {
        $trialEnd = Carbon::now()->addDays(20);
        $user = User::factory()->create([
            'subscription_tier' => 'tier_2',
            'is_subscribed' => true,
            'is_founder' => true,
            'founder_trial_ends_at' => $trialEnd,
            'plan_name' => 'Founder Trial',
        ]);

        $response = $this->actingAs($user)->getJson('/api/subscription/status');

        $response->assertStatus(200);
        $response->assertJson([
            'status' => 200,
            'data' => [
                'subscription_tier' => 'tier_2',
                'is_subscribed' => true,
                'is_founder' => true,
                'plan_name' => 'Founder Trial',
                'founder_trial_ends_at' => $trialEnd->toIso8601String(),
            ],
        ]);
    }
}
