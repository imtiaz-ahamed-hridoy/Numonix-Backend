<?php

namespace Tests\Feature\Guest;

use App\Models\EarTrainingLevel;
use App\Models\GuestDevice;
use App\Models\GuestAccessSetting;
use App\Models\Learning;
use App\Models\LearningGroup;
use App\Models\User;
use App\Services\ContentAccessConfig;
use App\Services\GuestFingerprintService;
use Database\Seeders\GuestAccessSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\Helpers\EarTrainingTestHelpers;
use Tests\TestCase;

/**
 * Tests admin dynamic access control through the API.
 *
 * Validates that tier limits, premium flags, and hidden categories
 * configured in guest_access_settings are properly enforced when
 * guests (with all 3 headers) or authenticated users access content.
 */
class GuestAdminAccessControlTest extends TestCase
{
    use RefreshDatabase, EarTrainingTestHelpers;

    private GuestDevice $device;
    private string $fingerprint;
    private GuestFingerprintService $fingerprintService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fingerprintService = app(GuestFingerprintService::class);
        $this->seed(GuestAccessSettingSeeder::class);
        ContentAccessConfig::clearCache();
        GuestAccessSetting::clearCache();

        $deviceId   = 'access_control_' . Str::random(6);
        $token      = 'access_token_' . Str::random(6);
        $this->fingerprint = $this->fingerprintService->compute($deviceId, $token);

        $this->device = GuestDevice::create([
            'device_id'         => $deviceId,
            'token'             => $token,
            'guest_fingerprint' => $this->fingerprint,
        ]);
    }

    private function guestHeaders(): array
    {
        return [
            'X-Guest-Device-Id'   => $this->device->device_id,
            'X-Guest-Token'       => $this->device->token,
            'X-Guest-Fingerprint' => $this->fingerprint,
        ];
    }

    private function createLesson(array $extra = []): Learning
    {
        $data = array_merge([
            'title'        => 'Lesson ' . Str::random(6),
            'subtitle'     => 'Test',
            'slug'         => Str::slug('lesson-' . uniqid()),
            'category'     => 'lesson',
            'read_time'    => '5 min',
            'summary'      => 'Test summary',
            'is_published' => true,
            'status'       => 'active',
        ], $extra);

        return Learning::create($data);
    }

    /* ==================================================================
     * SECTION 1: Tier 1 Learning Limits via API
     * ================================================================*/

    /** @test */
    public function guest_sees_limit_applied_in_learning_listing(): void
    {
        // With default tier1_limit_lesson = 6, create 7 lessons
        // The 7th should be locked (tier_limit_exceeded)
        for ($i = 0; $i < 7; $i++) {
            $this->createLesson();
        }

        $response = $this->withHeaders($this->guestHeaders())
            ->getJson('/api/learnings');

        $response->assertStatus(200);
        $learnings = $response->json('data.learnings');

        $this->assertCount(7, $learnings);

        // First 6 should be unlocked
        for ($i = 0; $i < 6; $i++) {
            $this->assertFalse($learnings[$i]['is_locked'], "Learning {$i} should be unlocked");
        }

        // 7th should be locked
        $this->assertTrue($learnings[6]['is_locked'], '7th learning should be locked');
        $this->assertEquals('tier_limit_exceeded', $learnings[6]['lock_reason']);
    }

    /** @test */
    public function guest_cannot_access_locked_learning_detail(): void
    {
        // Create 7 lessons — 7th is beyond limit
        for ($i = 0; $i < 7; $i++) {
            if ($i === 6) {
                $lastLearning = $this->createLesson();
            } else {
                $this->createLesson();
            }
        }

        $response = $this->withHeaders($this->guestHeaders())
            ->getJson("/api/learnings/show/{$lastLearning->id}");

        $response->assertStatus(403);
        $response->assertJsonPath('status', 403);
    }

    /** @test */
    public function guest_cannot_access_locked_learning_summary(): void
    {
        for ($i = 0; $i < 7; $i++) {
            if ($i === 6) {
                $lastLearning = $this->createLesson();
            } else {
                $this->createLesson();
            }
        }

        $response = $this->withHeaders($this->guestHeaders())
            ->getJson("/api/learnings/summary/{$lastLearning->id}");

        $response->assertStatus(403);
    }

    /** @test */
    public function admin_changing_limit_dynamically_affects_guest_access(): void
    {
        // Create 4 lessons
        for ($i = 0; $i < 4; $i++) {
            $this->createLesson();
        }

        // Set limit to 2
        GuestAccessSetting::set('tier1_limit_lesson', 2);
        ContentAccessConfig::clearCache();

        $response = $this->withHeaders($this->guestHeaders())
            ->getJson('/api/learnings');

        $learnings = $response->json('data.learnings');
        $this->assertFalse($learnings[0]['is_locked']);
        $this->assertFalse($learnings[1]['is_locked']);
        $this->assertTrue($learnings[2]['is_locked'], '3rd should be locked after limit change to 2');
        $this->assertTrue($learnings[3]['is_locked']);

        // Now increase limit to 99
        GuestAccessSetting::set('tier1_limit_lesson', 99);
        ContentAccessConfig::clearCache();

        $response = $this->withHeaders($this->guestHeaders())
            ->getJson('/api/learnings');

        $learnings = $response->json('data.learnings');
        foreach ($learnings as $learning) {
            $this->assertFalse($learning['is_locked'], 'All should be unlocked with limit=99');
        }
    }

    /* ==================================================================
     * SECTION 2: Premium Flag Enforcement
     * ================================================================*/

    /** @test */
    public function premium_learning_is_locked_for_guest_even_at_position_1(): void
    {
        $this->createLesson(['is_premium' => true]);

        $response = $this->withHeaders($this->guestHeaders())
            ->getJson('/api/learnings');

        $learnings = $response->json('data.learnings');
        $this->assertTrue($learnings[0]['is_locked']);
        $this->assertEquals('subscription_required', $learnings[0]['lock_reason']);
    }

    /** @test */
    public function premium_learning_is_unlocked_for_tier_2_user(): void
    {
        $this->createLesson(['is_premium' => true]);

        $user = User::factory()->create(['subscription_tier' => 'tier_2']);
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/learnings');
        $learnings = $response->json('data.learnings');
        $this->assertFalse($learnings[0]['is_locked']);
    }

    /** @test */
    public function non_premium_learning_is_accessible_to_all(): void
    {
        $this->createLesson(['is_premium' => false]);

        // Guest
        $response = $this->withHeaders($this->guestHeaders())
            ->getJson('/api/learnings');
        $this->assertFalse($response->json('data.learnings.0.is_locked'));

        // Tier 1
        $tier1 = User::factory()->create(['subscription_tier' => 'tier_1']);
        Sanctum::actingAs($tier1);
        $response = $this->getJson('/api/learnings');
        $this->assertFalse($response->json('data.learnings.0.is_locked'));
    }

    /* ==================================================================
     * SECTION 3: Group-Gated Categories (Case Studies, FNH Architecture)
     * ================================================================*/

    /** @test */
    public function premium_group_case_study_is_locked_for_guest(): void
    {
        $group = LearningGroup::create([
            'category'   => 'case_study',
            'label'      => 'Premium Case Studies',
            'is_premium' => true,
        ]);
        Learning::create([
            'title'        => 'Premium Case Study',
            'subtitle'     => 'Test',
            'slug'         => 'premium-case-study',
            'category'     => 'case_study',
            'read_time'    => '5 min',
            'summary'      => 'Test',
            'is_published' => true,
            'status'       => 'active',
            'group_id'     => $group->id,
        ]);

        $response = $this->withHeaders($this->guestHeaders())
            ->getJson('/api/learnings/case-studies');

        $response->assertStatus(200);
        $groups = $response->json('data.groups');
        $this->assertTrue($groups[0]['is_locked'], 'Premium group should be locked for guest');
    }

    /** @test */
    public function free_group_case_study_is_unlocked_for_guest(): void
    {
        $group = LearningGroup::create([
            'category'   => 'case_study','label' => 'Tier 1 Case Studies',
            'is_premium' => false,
        ]);
        Learning::create(['title' => 'Tier 1 Case Study',
            'subtitle'     => 'Test','slug' => 'tier-1-case-study',
            'category'     => 'case_study',
            'read_time'    => '5 min',
            'summary'      => 'Test',
            'is_published' => true,
            'status'       => 'active',
            'group_id'     => $group->id,
        ]);

        $response = $this->withHeaders($this->guestHeaders())
            ->getJson('/api/learnings/case-studies');

        $response->assertStatus(200);
        $groups = $response->json('data.groups');
        $this->assertFalse($groups[0]['is_locked'], 'Tier 1 group should be unlocked for guest');
    }

    /* ==================================================================
     * SECTION 4: Ear Training Tier Limits
     * ================================================================*/

    /** @test */
    public function guest_et_limits_enforced_in_levels_listing(): void
    {
        // Default: tier1_ear_training_beginner_levels = 1
        // So first beginner level is accessible, second is locked
        $this->createLevel(['level' => 'beginner']);
        $this->createLevel(['level' => 'beginner']);

        $response = $this->withHeaders($this->guestHeaders())
            ->getJson('/api/ear-training/levels');

        $response->assertStatus(200);
        $levels = $response->json('data.levels');

        $this->assertFalse($levels[0]['is_locked'], 'First beginner should be unlocked');
        $this->assertTrue($levels[1]['is_locked'], 'Second beginner should be locked');
        $this->assertEquals('tier_limit_exceeded', $levels[1]['lock_reason']);
    }

    /** @test */
    public function intermediate_et_level_is_locked_for_guest_by_default(): void
    {
        // Default: tier1_ear_training_intermediate_levels = 0
        $this->createLevel(['level' => 'intermediate']);

        $response = $this->withHeaders($this->guestHeaders())
            ->getJson('/api/ear-training/levels');

        $levels = $response->json('data.levels');
        $this->assertTrue($levels[0]['is_locked']);
        $this->assertEquals('subscription_required', $levels[0]['lock_reason']);
    }

    /** @test */
    public function admin_toggling_et_intermediate_unlocks_for_guest(): void
    {
        GuestAccessSetting::set('tier1_ear_training_intermediate_levels', 1);
        ContentAccessConfig::clearCache();

        $this->createLevel(['level' => 'intermediate']);

        $response = $this->withHeaders($this->guestHeaders())
            ->getJson('/api/ear-training/levels');

        $levels = $response->json('data.levels');
        $this->assertFalse($levels[0]['is_locked'], 'Intermediate should be unlocked after toggle');
    }

    /** @test */
    public function tier2_bypasses_et_limits(): void
    {
        $this->createLevel(['level' => 'beginner']);
        $this->createLevel(['level' => 'beginner']);
        $this->createLevel(['level' => 'intermediate']);
        $this->createLevel(['level' => 'advance']);

        $user = User::factory()->create(['subscription_tier' => 'tier_2']);
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/ear-training/levels');
        $levels = $response->json('data.levels');

        foreach ($levels as $level) {
            $this->assertFalse($level['is_locked'], "{$level['name']} should be unlocked for tier 2");
        }
    }

    /** @test */
    public function premium_et_level_is_locked_for_guest_even_within_limit(): void
    {
        $this->createLevel(['level' => 'beginner', 'is_premium' => true]);

        $response = $this->withHeaders($this->guestHeaders())
            ->getJson('/api/ear-training/levels');

        $levels = $response->json('data.levels');
        $this->assertTrue($levels[0]['is_locked']);
        $this->assertEquals('subscription_required', $levels[0]['lock_reason']);
    }

    /** @test */
    public function explicitly_freed_et_level_is_unlocked_for_guest(): void
    {
        $this->createLevel(['level' => 'advance', 'is_premium' => false]);

        $response = $this->withHeaders($this->guestHeaders())
            ->getJson('/api/ear-training/levels');

        $levels = $response->json('data.levels');
        $this->assertFalse($levels[0]['is_locked']);
    }

    /* ==================================================================
     * SECTION 5: Hidden Categories
     * ================================================================*/

    /** @test */
    public function advanced_insight_is_hidden_for_guest_when_configured(): void
    {
        GuestAccessSetting::set('hidden_categories', json_encode(['advanced_insight']));
        ContentAccessConfig::clearCache();

        Learning::create([
            'title'        => 'Hidden Insight',
            'subtitle'     => 'Test',
            'slug'         => 'hidden-insight',
            'category'     => 'advanced_insight',
            'read_time'    => '5 min',
            'summary'      => 'Test',
            'is_published' => true,
            'status'       => 'active',
        ]);

        // The index excludes hidden categories entirely
        $response = $this->withHeaders($this->guestHeaders())
            ->getJson('/api/learnings');

        $response->assertStatus(200);
        $learnings = $response->json('data.learnings');
        $categories = collect($learnings)->pluck('category')->unique()->toArray();
        $this->assertNotContains('advanced_insight', $categories,
            'advanced_insight should be excluded from guest listing');
    }

    /** @test */
    public function tier2_can_see_advanced_insight(): void
    {
        GuestAccessSetting::set('hidden_categories', json_encode(['advanced_insight']));
        ContentAccessConfig::clearCache();

        Learning::create([
            'title'        => 'Visible Insight',
            'subtitle'     => 'Test',
            'slug'         => 'visible-insight',
            'category'     => 'advanced_insight',
            'read_time'    => '5 min',
            'summary'      => 'Test',
            'is_published' => true,
            'status'       => 'active',
        ]);

        $user = User::factory()->create(['subscription_tier' => 'tier_2']);
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/learnings');
        $learnings = $response->json('data.learnings');
        $categories = collect($learnings)->pluck('category')->unique()->toArray();
        $this->assertContains('advanced_insight', $categories,
            'advanced_insight should be visible to tier 2');
    }

    /* ==================================================================
     * SECTION 6: Home Module Access
     * ================================================================*/

    /** @test */
    public function home_modules_show_lock_status_for_guests(): void
    {
        // Seed a test home module
        \App\Models\HomeModule::create([
            'title'       => 'Lessons',
            'description' => 'Learn the fundamentals',
            'module_type' => 'learning_category',
            'module_key'  => 'lesson',
            'icon_url'    => 'https://example.com/icon.png',
            'cta_text'    => 'Start Learning',
            'sort_order'  => 1,
            'is_premium'  => false,
            'status'      => 'active',
        ]);

        $response = $this->withHeaders($this->guestHeaders())
            ->getJson('/api/home');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                'modules' => [
                    '*' => [
                        'id', 'title', 'is_locked', 'module_type', 'route',
                    ],
                ],
            ],
        ]);
    }

    /* ==================================================================
     * SECTION 7: User Progress with Access Control
     * ================================================================*/

    /** @test */
    public function guest_progress_shows_locked_status(): void
    {
        $this->createLevel(['level' => 'beginner']);
        $this->createLevel(['level' => 'intermediate']);

        $response = $this->withHeaders($this->guestHeaders())
            ->getJson('/api/user/progress');

        $response->assertStatus(200);
        $earTrainingItems = $response->json('data.items.categories');

        // Find ear training category
        $etCategory = collect($earTrainingItems)->firstWhere('key', 'ear_training');
        $this->assertNotNull($etCategory);

        // Beginner should be unlocked, intermediate locked
        $items = $etCategory['items'];
        $this->assertFalse($items[0]['is_locked'], 'Beginner should be unlocked');
    }
}
