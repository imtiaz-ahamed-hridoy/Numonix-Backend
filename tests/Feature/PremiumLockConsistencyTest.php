<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;
use App\Models\Learning;
use App\Models\User;
use App\Services\ContentAccessConfig;
use Database\Seeders\TestDatabaseSeeder;

/**
 * Verify the core rule: is_premium=false → is_locked=ALWAYS false.
 * No learning should ever return is_premium=false with is_locked=true.
 */
class PremiumLockConsistencyTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');
        $this->seed(TestDatabaseSeeder::class);
    }

    /** @test */
    public function all_learnings_with_is_premium_false_are_unlocked_for_guests()
    {
        $learnings = Learning::where('is_published', true)
            ->whereIn('status', ['active', 'coming_soon'])
            ->orderBy('category')
            ->orderBy('sort_order')
            ->get();

        $this->assertGreaterThan(0, $learnings->count(), 'Must have learnings to test');

        $categoryPositions = [];
        $violations = [];

        foreach ($learnings as $learning) {
            $cat = $learning->category;
            $categoryPositions[$cat] = ($categoryPositions[$cat] ?? 0) + 1;
            $position = $categoryPositions[$cat];

            $access = ContentAccessConfig::isLearningAccessible($learning, null, $position);

            // If is_premium is explicitly false, is_locked MUST be false
            if ($learning->is_premium === false && $access['is_locked'] === true) {
                $violations[] = [
                    'id'       => $learning->id,
                    'title'    => $learning->title,
                    'category' => $learning->category,
                    'position' => $position,
                    'is_premium' => $learning->is_premium,
                    'is_locked'  => $access['is_locked'],
                    'lock_reason' => $access['lock_reason'],
                ];
            }

            $this->assertFalse(
                $learning->is_premium === false && $access['is_locked'] === true,
                "VIOLATION: Learning #{$learning->id} '{$learning->title}' has is_premium=false but is_locked=true (reason: {$access['lock_reason']})"
            );
        }

        // Also verify via the API endpoint itself (integration test)
        $response = $this->getJson('/api/learnings');
        $response->assertStatus(200);

        $apiLearnings = $response->json('data.learnings');
        $this->assertNotEmpty($apiLearnings);

        $apiViolations = [];
        foreach ($apiLearnings as $item) {
            if ($item['is_premium'] === false && $item['is_locked'] === true) {
                $apiViolations[] = $item;
            }
        }

        $this->assertEmpty($apiViolations, 'API returned learnings with is_premium=false but is_locked=true. Violations: ' . json_encode($apiViolations));
    }

    /** @test */
    public function api_learnings_endpoint_never_returns_contradictory_flags()
    {
        // Hit every learning endpoint and check for contradictions
        $endpoints = [
            '/api/learnings',
            '/api/learnings/lessons',
            '/api/learnings/core-theory',
        ];

        foreach ($endpoints as $endpoint) {
            $response = $this->getJson($endpoint);
            $response->assertStatus(200);

            $learnings = $response->json('data.learnings') ?? [];

            foreach ($learnings as $item) {
                if (isset($item['is_premium']) && isset($item['is_locked'])) {
                    $this->assertFalse(
                        $item['is_premium'] === false && $item['is_locked'] === true,
                        "VIOLATION at {$endpoint}: Learning '{$item['title']}' has is_premium=false but is_locked=true (reason: {$item['lock_reason']})"
                    );
                }
            }
        }
    }

    /** @test */
    public function subscribed_users_always_get_unlocked()
    {
        $user = User::factory()->create([
            'subscription_tier' => 'tier_2',
            'is_subscribed' => true,
        ]);

        $learnings = Learning::where('is_published', true)
            ->whereIn('status', ['active', 'coming_soon'])
            ->get();

        $categoryPositions = [];

        foreach ($learnings as $learning) {
            $cat = $learning->category;
            $categoryPositions[$cat] = ($categoryPositions[$cat] ?? 0) + 1;
            $position = $categoryPositions[$cat];

            $access = ContentAccessConfig::isLearningAccessible($learning, $user, $position);

            $this->assertFalse(
                $access['is_locked'],
                "Subscribed user should never see locked content. Learning #{$learning->id} '{$learning->title}' is locked."
            );
        }
    }

    /** @test */
    public function tier_2_users_get_full_access_while_tier_1_is_limited()
    {
        $tier1 = User::factory()->create(['subscription_tier' => 'tier_1', 'is_subscribed' => true]);
        $tier2 = User::factory()->create(['subscription_tier' => 'tier_2', 'is_subscribed' => true]);

        $learnings = Learning::where('is_published', true)
            ->whereIn('status', ['active', 'coming_soon'])
            ->get();

        $categoryPositions1 = [];
        $categoryPositions2 = [];
        $tier1Locked = 0;
        $tier2Locked = 0;

        foreach ($learnings as $learning) {
            $cat = $learning->category;
            $categoryPositions1[$cat] = ($categoryPositions1[$cat] ?? 0) + 1;
            $categoryPositions2[$cat] = ($categoryPositions2[$cat] ?? 0) + 1;

            $access1 = ContentAccessConfig::isLearningAccessible($learning, $tier1, $categoryPositions1[$cat]);
            $access2 = ContentAccessConfig::isLearningAccessible($learning, $tier2, $categoryPositions2[$cat]);

            if ($access1['is_locked']) $tier1Locked++;
            if ($access2['is_locked']) $tier2Locked++;
        }

        // Tier 2 should have MORE unlocked items (or equal) than Tier 1
        $this->assertGreaterThanOrEqual(
            $tier2Locked, $tier1Locked,
            "Tier 1 should have at least as many locked items as Tier 2. Tier 1 locked: $tier1Locked, Tier 2 locked: $tier2Locked"
        );

        // Tier 2 should see everything unlocked
        $this->assertEquals(0, $tier2Locked, "Tier 2 should have zero locked items (unlimited premium access)");
    }
}
