<?php

namespace Tests\Unit;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;
use App\Models\User;
use App\Models\Learning;
use App\Models\EarTrainingLevel;
use App\Models\LearningGroup;
use App\Models\GuestAccessSetting;
use App\Services\ContentAccessConfig;

class ContentAccessConfigTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->clearContentAccessCache();

        GuestAccessSetting::set('tier1_limit_lesson', 6);
        GuestAccessSetting::set('tier1_limit_core_theory', 6);
        GuestAccessSetting::set('tier1_limit_advanced_insight', 6);
        GuestAccessSetting::set('tier1_limit_case_study', 6);
        GuestAccessSetting::set('tier1_limit_fnh_architecture', 6);
        GuestAccessSetting::set('tier1_ear_training_beginner_levels', 2);
        GuestAccessSetting::set('tier1_ear_training_intermediate_levels', 0);
        GuestAccessSetting::set('tier1_ear_training_advanced_levels', 0);
        GuestAccessSetting::set('hidden_categories', json_encode(['advanced_insight']));

        GuestAccessSetting::set('tier2_limit_lesson', 99);
        GuestAccessSetting::set('tier2_limit_core_theory', 99);
        GuestAccessSetting::set('tier2_limit_advanced_insight', 99);
        GuestAccessSetting::set('tier2_limit_case_study', 99);
        GuestAccessSetting::set('tier2_limit_fnh_architecture', 99);
        GuestAccessSetting::set('tier2_ear_training_beginner_levels', 1);
        GuestAccessSetting::set('tier2_ear_training_intermediate_levels', 1);
        GuestAccessSetting::set('tier2_ear_training_advanced_levels', 1);
        GuestAccessSetting::set('tier2_hidden_categories', json_encode([]));
    }

    private function clearContentAccessCache(): void
    {
        ContentAccessConfig::clearCache();
        GuestAccessSetting::clearCache();
    }

    private function createLearning(array $overrides = []): Learning
    {
        return Learning::create(array_merge([
            'category'      => 'lesson',
            'title'         => 'Test Learning',
            'subtitle'      => 'Test subtitle',
            'slug'          => 'test-learning-' . uniqid(),
            'read_time'     => '5 min read',
            'summary'       => 'Test summary',
            'is_published'  => true,
            'status'        => 'active',
        ], $overrides));
    }

    private function createEarTrainingLevel(array $overrides = []): EarTrainingLevel
    {
        return EarTrainingLevel::create(array_merge([
            'level'              => 'beginner',
            'short_description'  => 'Test level',
            'description'        => 'Test description',
            'status'             => 'published',
        ], $overrides));
    }

    private function createTieredUser(string $tier, bool $subscribed = true): User
    {
        return User::factory()->create([
            'subscription_tier' => $tier,
            'is_subscribed'     => $subscribed,
        ]);
    }

    private function countLockedLearnings(?User $user, $learnings): array
    {
        $categoryPositions = [];
        $locked = 0;
        $unlocked = 0;

        foreach ($learnings as $learning) {
            $cat = $learning->category;
            $categoryPositions[$cat] = ($categoryPositions[$cat] ?? 0) + 1;
            $access = ContentAccessConfig::isLearningAccessible($learning, $user, $categoryPositions[$cat]);
            if ($access['is_locked']) {
                $locked++;
            } else {
                $unlocked++;
            }
        }
        return ['locked' => $locked, 'unlocked' => $unlocked];
    }

    private function resetData(): void
    {
        Learning::query()->delete();
        EarTrainingLevel::query()->delete();
        LearningGroup::query()->delete();
        User::where('email', 'like', 'test-%')->delete();

        // Re-apply ALL GuestAccessSetting values that setUp() sets.
        // This ensures that even after a previous test may have changed
        // them (within the same transaction), the values are correct.
        GuestAccessSetting::set('tier1_limit_lesson', 6);
        GuestAccessSetting::set('tier1_limit_core_theory', 6);
        GuestAccessSetting::set('tier1_limit_advanced_insight', 6);
        GuestAccessSetting::set('tier1_limit_case_study', 6);
        GuestAccessSetting::set('tier1_limit_fnh_architecture', 6);
        GuestAccessSetting::set('tier1_ear_training_beginner_levels', 2);
        GuestAccessSetting::set('tier1_ear_training_intermediate_levels', 0);
        GuestAccessSetting::set('tier1_ear_training_advanced_levels', 0);
        GuestAccessSetting::set('hidden_categories', json_encode(['advanced_insight']));

        GuestAccessSetting::set('tier2_limit_lesson', 99);
        GuestAccessSetting::set('tier2_limit_core_theory', 99);
        GuestAccessSetting::set('tier2_limit_advanced_insight', 99);
        GuestAccessSetting::set('tier2_limit_case_study', 99);
        GuestAccessSetting::set('tier2_limit_fnh_architecture', 99);
        GuestAccessSetting::set('tier2_ear_training_beginner_levels', 1);
        GuestAccessSetting::set('tier2_ear_training_intermediate_levels', 1);
        GuestAccessSetting::set('tier2_ear_training_advanced_levels', 1);
        GuestAccessSetting::set('tier2_hidden_categories', json_encode([]));

        $this->clearContentAccessCache();
    }

    /* ==================================================================
     * 1. resolveUserTier()
     * ================================================================*/

    /** @test */
    public function resolve_user_tier_returns_tier_1_for_guest()
    {
        $this->assertEquals('tier_1', ContentAccessConfig::resolveUserTier(null));
    }

    /** @test */
    public function resolve_user_tier_returns_tier_1_for_tier_1_user_even_without_subscription()
    {
        $this->resetData();
        $user = $this->createTieredUser('tier_1', false);
        $this->assertEquals('tier_1', ContentAccessConfig::resolveUserTier($user));
    }

    /** @test */
    public function resolve_user_tier_returns_tier_1_for_tier_1_user()
    {
        $this->resetData();
        $user = $this->createTieredUser('tier_1');
        $this->assertEquals('tier_1', ContentAccessConfig::resolveUserTier($user));
    }

    /** @test */
    public function resolve_user_tier_returns_tier_2_for_tier_2_user()
    {
        $this->resetData();
        $user = $this->createTieredUser('tier_2');
        $this->assertEquals('tier_2', ContentAccessConfig::resolveUserTier($user));
    }

    /** @test */
    public function resolve_user_tier_returns_tier_3_for_tier_3_user()
    {
        $this->resetData();
        $user = $this->createTieredUser('tier_3');
        $this->assertEquals('tier_3', ContentAccessConfig::resolveUserTier($user));
    }

    /* ==================================================================
     * 2. isLearningAccessible() — Tier equality
     * ================================================================*/

    /** @test */
    public function guest_and_tier_1_see_identical_access_for_non_premium_learnings()
    {
        $this->resetData();
        $learnings = collect();
        for ($i = 1; $i <= 8; $i++) {$learnings->push($this->createLearning(['category' => 'lesson']));

        }

        $tier1UserA = $this->createTieredUser('tier_1', false);
        $tier1UserB = $this->createTieredUser('tier_1');

        $guestCounts = $this->countLockedLearnings(null, $learnings);
        $tier1ACounts = $this->countLockedLearnings($tier1UserA, $learnings);
        $tier1BCounts = $this->countLockedLearnings($tier1UserB, $learnings);

        $this->assertEquals($guestCounts['locked'], $tier1ACounts['locked']);
        $this->assertEquals($guestCounts['locked'], $tier1BCounts['locked']);
        $this->assertEquals($guestCounts['unlocked'], $tier1ACounts['unlocked']);
        $this->assertEquals($guestCounts['unlocked'], $tier1BCounts['unlocked']);
    }

    /** @test */
    public function tier_2_and_tier_3_have_full_access_to_all_learnings()
    {
        $this->resetData();
        $learnings = collect();
        for ($i = 1; $i <= 10; $i++) {
            $learnings->push($this->createLearning(['category' => 'lesson']));
        }

        $tier2 = $this->createTieredUser('tier_2');
        $tier3 = $this->createTieredUser('tier_3');

        $tier2Counts = $this->countLockedLearnings($tier2, $learnings);
        $tier3Counts = $this->countLockedLearnings($tier3, $learnings);

        $this->assertEquals(0, $tier2Counts['locked'], 'Tier 2: zero locked');
        $this->assertEquals(0, $tier3Counts['locked'], 'Tier 3: zero locked');
        $this->assertEquals(10, $tier2Counts['unlocked'], 'Tier 2: all 10 unlocked');
        $this->assertEquals(10, $tier3Counts['unlocked'], 'Tier 3: all 10 unlocked');
    }

    /* ==================================================================
     * 3. Position limits
     * ================================================================*/

    /** @test */
    public function tier_1_users_get_tier1_limit_items_unlocked_and_beyond_locked()
    {
        $this->resetData();
        for ($i = 1; $i <= 7; $i++) {
            $this->createLearning(['category' => 'lesson']);
        }

        $all = Learning::where('category', 'lesson')->orderBy('id')->get();
        $this->assertCount(7, $all);

        $counts = $this->countLockedLearnings(null, $all);
        $this->assertEquals(6, $counts['unlocked'], 'First 6 unlocked');
        $this->assertEquals(1, $counts['locked'], 'Last 1 locked');
    }

    /** @test */
    public function tier_1_users_get_tier1_limit_core_theory()
    {
        $this->resetData();
        for ($i = 1; $i <= 6; $i++) {
            $this->createLearning(['category' => 'core_theory']);
        }

        $all = Learning::where('category', 'core_theory')->orderBy('id')->get();
        $counts = $this->countLockedLearnings(null, $all);

        $this->assertEquals(6, $counts['unlocked'], 'All 6 unlocked (limit=6)');
        $this->assertEquals(0, $counts['locked'], '0 locked');
    }

    /** @test */
    public function tier_2_has_separate_higher_limits_than_tier_1()
    {
        $this->resetData();
        for ($i = 1; $i <= 7; $i++) {
            $this->createLearning(['category' => 'lesson']);
        }

        $all = Learning::where('category', 'lesson')->orderBy('id')->get();
        $this->assertCount(7, $all);

        $tier2 = $this->createTieredUser('tier_2');
        $counts = $this->countLockedLearnings($tier2, $all);

        $this->assertEquals(7, $counts['unlocked'], 'Tier 2: all 7 unlocked');
        $this->assertEquals(0, $counts['locked'], 'Tier 2: 0 locked');
    }

    /** @test */
    public function tier1_limit_advanced_insight_items_beyond_limit_are_hidden()
    {
        $this->resetData();
        // With tier1 limit=6 for all categories, position 7 is beyond the limit
        // and should be locked + hidden (advanced_insight is in hidden_categories).
        $learning = $this->createLearning([
            'category'   => 'advanced_insight',
        ]);

        $access = ContentAccessConfig::isLearningAccessible($learning, null, 7);

        $this->assertTrue($access['is_locked']);
        $this->assertTrue($access['is_hidden']);
        $this->assertEquals('tier_limit_exceeded', $access['lock_reason']);
    }

    /** @test */
    public function advanced_insight_is_not_hidden_for_tier_2_users()
    {
        $this->resetData();
        $learning = $this->createLearning([
            'category'   => 'advanced_insight',
        ]);

        $user = $this->createTieredUser('tier_2');
        $access = ContentAccessConfig::isLearningAccessible($learning, $user, 7);

        $this->assertFalse($access['is_locked']);
        $this->assertFalse($access['is_hidden']);
    }

    /* ==================================================================
     * 4. is_premium flag
     * ================================================================*/

    /** @test */
    public function is_premium_true_locks_content_for_guests()
    {
        $this->resetData();
        $learning = $this->createLearning(['category' => 'lesson', 'is_premium' => true]);

        $access = ContentAccessConfig::isLearningAccessible($learning, null, 1);
        $this->assertTrue($access['is_locked']);
        $this->assertEquals('subscription_required', $access['lock_reason']);
        $this->assertFalse($access['is_guest_accessible']);
    }

    /** @test */
    public function is_premium_true_is_locked_for_tier_1()
    {
        $this->resetData();
        $learning = $this->createLearning(['category' => 'lesson', 'is_premium' => true]);
        $user = $this->createTieredUser('tier_1');
        $access = ContentAccessConfig::isLearningAccessible($learning, $user, 1);
        $this->assertTrue($access['is_locked']);
    }

    /** @test */
    public function is_premium_true_is_unlocked_for_tier_2()
    {
        $this->resetData();
        $learning = $this->createLearning(['category' => 'lesson', 'is_premium' => true]);
        $user = $this->createTieredUser('tier_2');
        $access = ContentAccessConfig::isLearningAccessible($learning, $user, 1);
        $this->assertFalse($access['is_locked']);
    }

    /** @test */
    public function is_premium_false_always_unlocked_for_everyone()
    {
        $this->resetData();
        $learning = $this->createLearning(['category' => 'advanced_insight', 'is_premium' => false]);

        $access = ContentAccessConfig::isLearningAccessible($learning, null, 1);
        $this->assertFalse($access['is_locked']);
        $this->assertTrue($access['is_guest_accessible']);

        $tier1 = $this->createTieredUser('tier_1');
        $access = ContentAccessConfig::isLearningAccessible($learning, $tier1, 1);
        $this->assertFalse($access['is_locked']);

        $tier2 = $this->createTieredUser('tier_2');
        $access = ContentAccessConfig::isLearningAccessible($learning, $tier2, 1);
        $this->assertFalse($access['is_locked']);
    }

    /* ==================================================================
     * 5. Group-gated categories
     * ================================================================*/

    /** @test */
    public function group_gated_case_study_locked_when_group_is_premium_for_tier_1()
    {
        $this->resetData();
        $group = LearningGroup::create([
            'category' => 'case_study', 'label' => 'Popular Songs', 'is_premium' => true,
        ]);
        $learning = $this->createLearning([
            'category' => 'case_study', 'group_id' => $group->id,
        ]);

        $access = ContentAccessConfig::isLearningAccessible($learning, null, 1);
        $this->assertTrue($access['is_locked']);
        $this->assertEquals('subscription_required', $access['lock_reason']);

        $user = $this->createTieredUser('tier_2');
        $access = ContentAccessConfig::isLearningAccessible($learning, $user, 1);
        $this->assertFalse($access['is_locked']);
    }

    /** @test */
    public function group_gated_case_study_unlocked_when_group_is_free()
    {
        $this->resetData();
        $group = LearningGroup::create([
            'category' => 'case_study', 'label' => 'Popular Songs', 'is_premium' => false,
        ]);
        $learning = $this->createLearning([
            'category' => 'case_study', 'group_id' => $group->id,
        ]);

        $access = ContentAccessConfig::isLearningAccessible($learning, null, 1);
        $this->assertFalse($access['is_locked']);
        $this->assertTrue($access['is_guest_accessible']);
    }

    /* ==================================================================
     * 6. Ear Training tier equality
     * ================================================================*/

    /** @test */
    public function et_guest_and_tier_1_see_identical_access()
    {
        $this->resetData();
        $beginner = $this->createEarTrainingLevel(['level' => 'beginner']);
        $intermediate = $this->createEarTrainingLevel(['level' => 'intermediate']);
        $advance = $this->createEarTrainingLevel(['level' => 'advance']);

        $tier1UserA = $this->createTieredUser('tier_1', false);
        $tier1UserB = $this->createTieredUser('tier_1');

        foreach ([null, $tier1UserA, $tier1UserB] as $user) {
            $b = ContentAccessConfig::isEarTrainingLevelAccessible($beginner, $user, 1);
            $i = ContentAccessConfig::isEarTrainingLevelAccessible($intermediate, $user, 1);
            $a = ContentAccessConfig::isEarTrainingLevelAccessible($advance, $user, 1);

            $this->assertFalse($b['is_locked'], 'beginner unlocked');
            $this->assertTrue($i['is_locked'], 'intermediate locked');
            $this->assertTrue($a['is_locked'], 'advance locked');
        }
    }

    /** @test */
    public function et_tier_2_and_tier_3_have_all_levels_unlocked()
    {
        $this->resetData();
        foreach (['beginner', 'intermediate', 'advance'] as $level) {
            $this->createEarTrainingLevel(['level' => $level]);
        }

        $tier2 = $this->createTieredUser('tier_2');
        $tier3 = $this->createTieredUser('tier_3');

        foreach ([$tier2, $tier3] as $user) {
            foreach (EarTrainingLevel::all() as $level) {
                $access = ContentAccessConfig::isEarTrainingLevelAccessible($level, $user, 1);
                $this->assertFalse($access['is_locked'], "{$user->subscription_tier}: {$level->level} unlocked");
            }
        }
    }

    /* ==================================================================
     * 7. Dashboard toggle
     * ================================================================*/

    /** @test */
    public function et_toggling_intermediate_to_free_unlocks_it_for_guests()
    {
        $this->resetData();
        GuestAccessSetting::set('tier1_ear_training_intermediate_levels', 1);
        $this->clearContentAccessCache();

        $level = $this->createEarTrainingLevel(['level' => 'intermediate']);
        $access = ContentAccessConfig::isEarTrainingLevelAccessible($level, null, 1);
        $this->assertFalse($access['is_locked'], 'Intermediate unlocked after toggle ON');
        $this->assertTrue($access['is_guest_accessible']);
    }

    /** @test */
    public function et_toggling_intermediate_off_locks_it_for_tier_1()
    {
        $this->resetData();
        $level = $this->createEarTrainingLevel(['level' => 'intermediate']);
        $access = ContentAccessConfig::isEarTrainingLevelAccessible($level, null, 1);
        $this->assertTrue($access['is_locked'], 'Intermediate locked when toggle OFF');
        $this->assertEquals('subscription_required', $access['lock_reason']);
    }

    /** @test */
    public function et_toggle_only_affects_tier_1_users_not_tier_2()
    {
        $this->resetData();
        GuestAccessSetting::set('tier1_ear_training_intermediate_levels', 0);
        $this->clearContentAccessCache();

        $level = $this->createEarTrainingLevel(['level' => 'intermediate']);

        $this->assertTrue(ContentAccessConfig::isEarTrainingLevelAccessible($level, null, 1)['is_locked']);

        $tier2 = $this->createTieredUser('tier_2');
        $this->assertFalse(ContentAccessConfig::isEarTrainingLevelAccessible($level, $tier2, 1)['is_locked']);
    }

    /** @test */
    public function et_tier2_toggle_controls_tier_2_access()
    {
        $this->resetData();
        GuestAccessSetting::set('tier2_ear_training_intermediate_levels', 0);
        $this->clearContentAccessCache();

        $level = $this->createEarTrainingLevel(['level' => 'intermediate']);

        $tier2 = $this->createTieredUser('tier_2');
        $access = ContentAccessConfig::isEarTrainingLevelAccessible($level, $tier2, 1);
        $this->assertTrue($access['is_locked'], 'Tier 2 locked when tier_2 toggle OFF');

        $tier3 = $this->createTieredUser('tier_3');
        $access = ContentAccessConfig::isEarTrainingLevelAccessible($level, $tier3, 1);
        $this->assertFalse($access['is_locked'], 'Tier 3 bypasses tier_2 toggle');
    }

    /* ==================================================================
     * 8. is_premium flag for ear training
     * ================================================================*/

    /** @test */
    public function et_is_premium_true_locks_level_for_tier_1_users()
    {
        $this->resetData();
        $level = $this->createEarTrainingLevel(['level' => 'advance', 'is_premium' => true]);

        $access = ContentAccessConfig::isEarTrainingLevelAccessible($level, null, 1);
        $this->assertTrue($access['is_locked']);
        $this->assertTrue($access['hide_sublisting']);

        $tier2 = $this->createTieredUser('tier_2');
        $access = ContentAccessConfig::isEarTrainingLevelAccessible($level, $tier2, 1);
        $this->assertFalse($access['is_locked']);
    }

    /** @test */
    public function et_is_premium_false_always_unlocked()
    {
        $this->resetData();
        $level = $this->createEarTrainingLevel(['level' => 'advance', 'is_premium' => false]);

        foreach ([null, $this->createTieredUser('tier_1', false), $this->createTieredUser('tier_2')] as $user) {
            $access = ContentAccessConfig::isEarTrainingLevelAccessible($level, $user, 1);
            $this->assertFalse($access['is_locked']);
            $this->assertFalse($access['hide_sublisting']);
        }
    }

    /* ==================================================================
     * 9. isEarTrainingLevelPremium()
     * ================================================================*/

    /** @test */
    public function et_beginner_is_not_premium_by_default_for_tier_1()
    {
        $this->assertFalse(ContentAccessConfig::isEarTrainingLevelPremium('beginner'));
    }

    /** @test */
    public function et_intermediate_is_premium_by_default_for_tier_1()
    {
        $this->assertTrue(ContentAccessConfig::isEarTrainingLevelPremium('intermediate'));
    }

    /** @test */
    public function et_advance_is_premium_by_default_for_tier_1()
    {
        $this->assertTrue(ContentAccessConfig::isEarTrainingLevelPremium('advance'));
    }

    /** @test */
    public function et_premium_status_updates_dynamically_with_toggle()
    {
        $this->assertTrue(ContentAccessConfig::isEarTrainingLevelPremium('intermediate'));

        GuestAccessSetting::set('tier1_ear_training_intermediate_levels', 1);
        $this->clearContentAccessCache();
        $this->assertFalse(ContentAccessConfig::isEarTrainingLevelPremium('intermediate'));

        GuestAccessSetting::set('tier1_ear_training_intermediate_levels', 0);
        $this->clearContentAccessCache();
        $this->assertTrue(ContentAccessConfig::isEarTrainingLevelPremium('intermediate'));
    }

    /** @test */
    public function et_tier_2_is_premium_default_can_be_toggled()
    {
        $this->assertFalse(ContentAccessConfig::isEarTrainingLevelPremium('intermediate', 'tier_2'));

        GuestAccessSetting::set('tier2_ear_training_intermediate_levels', 0);
        $this->clearContentAccessCache();
        $this->assertTrue(ContentAccessConfig::isEarTrainingLevelPremium('intermediate', 'tier_2'));
    }

    /* ==================================================================
     * 10. Dynamic admin customization
     * ================================================================*/

    /** @test */
    public function changing_tier1_limit_dynamically_affects_access()
    {
        $this->resetData();
        for ($i = 1; $i <= 6; $i++) {
            $this->createLearning(['category' => 'lesson']);
        }
        $all = Learning::where('category', 'lesson')->orderBy('id')->get();

        $counts = $this->countLockedLearnings(null, $all);
        $this->assertEquals(6, $counts['unlocked'], 'Default: 6 unlocked');

        GuestAccessSetting::set('tier1_limit_lesson', 6);
        $this->clearContentAccessCache();
        $counts = $this->countLockedLearnings(null, $all);
        $this->assertEquals(6, $counts['unlocked'], 'After change: all 6 unlocked');
        $this->assertEquals(0, $counts['locked'], 'After change: 0 locked');

        GuestAccessSetting::set('tier1_limit_lesson', 3);
        $this->clearContentAccessCache();
        $counts = $this->countLockedLearnings(null, $all);
        $this->assertEquals(3, $counts['unlocked'], 'After decrease: 3 unlocked');
        $this->assertEquals(3, $counts['locked'], 'After decrease: 3 locked');
    }

    /** @test */
    public function changing_tier2_limit_dynamically_affects_tier_2_access()
    {
        $this->resetData();
        for ($i = 1; $i <= 10; $i++) {
            $this->createLearning(['category' => 'lesson']);
        }
        $all = Learning::where('category', 'lesson')->orderBy('id')->get();

        $tier2 = $this->createTieredUser('tier_2');
        $counts = $this->countLockedLearnings($tier2, $all);
        $this->assertEquals(10, $counts['unlocked'], 'Default tier_2: all 10 unlocked');

        GuestAccessSetting::set('tier2_limit_lesson', 5);
        $this->clearContentAccessCache();
        $counts = $this->countLockedLearnings($tier2, $all);
        $this->assertEquals(5, $counts['unlocked'], 'After limit 5: 5 unlocked');
        $this->assertEquals(5, $counts['locked'], 'After limit 5: 5 locked');

        $tier3 = $this->createTieredUser('tier_3');
        $counts3 = $this->countLockedLearnings($tier3, $all);
        $this->assertEquals(10, $counts3['unlocked'], 'Tier 3: all 10 unlocked');
    }

    /** @test */
    public function changing_hidden_categories_dynamically_affects_access()
    {
        $this->resetData();
        // Use position 7 (beyond tier1 limit of 6) to test hidden status
        $learning = $this->createLearning(['category' => 'advanced_insight']);

        $this->assertTrue(
            ContentAccessConfig::isLearningAccessible($learning, null, 7)['is_hidden'],
            'Default: hidden'
        );

        GuestAccessSetting::set('hidden_categories', json_encode([]));
        $this->clearContentAccessCache();

        $access = ContentAccessConfig::isLearningAccessible($learning, null, 7);
        $this->assertFalse($access['is_hidden'], 'After removal: not hidden');
        $this->assertTrue($access['is_locked'], 'Still locked because beyond limit');
        $this->assertEquals('tier_limit_exceeded', $access['lock_reason']);
    }

    /* ==================================================================
     * 11. Contradiction check
     * ================================================================*/

    /** @test */
    public function no_contradiction_premium_false_with_locked_true()
    {
        $this->resetData();
        $scenarios = [
            [false, 'lesson', 1],
            [false, 'lesson', 10],
            [false, 'core_theory', 1],
            [false, 'advanced_insight', 1],
            [false, 'case_study', 1],
            [false, 'fnh_architecture', 1],
            [null, 'lesson', 1],
            [null, 'lesson', 6],
            [null, 'advanced_insight', 1],
            [true, 'lesson', 1],
        ];

        foreach ($scenarios as [$isPremium, $category, $sortOrder]) {
            $learning = $this->createLearning([
                'category' => $category, 'is_premium' => $isPremium,
            ]);

            foreach ([null, $this->createTieredUser('tier_1', false), $this->createTieredUser('tier_1'), $this->createTieredUser('tier_2')] as $user) {
                $access = ContentAccessConfig::isLearningAccessible($learning, $user, 1);

                if ($isPremium === false) {
                    $this->assertFalse($access['is_locked'],
                        "Contradiction: is_premium=false but locked for {$learning->title}");
                }
            }
        }
    }

    /* ==================================================================
     * 12. Tier hierarchy
     * ================================================================*/

    /** @test */
    public function tier_hierarchy_is_correct()
    {
        $this->resetData();
        $tier1_notSubscribed = $this->createTieredUser('tier_1', false);
        $tier1 = $this->createTieredUser('tier_1');
        $tier2 = $this->createTieredUser('tier_2');
        $tier3 = $this->createTieredUser('tier_3');

        // Tier hierarchy checks
        $this->assertTrue($tier1_notSubscribed->hasTier('tier_1'), 'tier_1 user hasTier(tier_1)');
        $this->assertFalse($tier1_notSubscribed->hasTier('tier_2'));
        $this->assertFalse($tier1_notSubscribed->hasTier('tier_3'));

        $this->assertTrue($tier1->hasTier('tier_1'));
        $this->assertFalse($tier1->hasTier('tier_2'));
        $this->assertFalse($tier1->hasTier('tier_3'));

        $this->assertTrue($tier2->hasTier('tier_1'));
        $this->assertTrue($tier2->hasTier('tier_2'));
        $this->assertFalse($tier2->hasTier('tier_3'));

        $this->assertTrue($tier3->hasTier('tier_1'));
        $this->assertTrue($tier3->hasTier('tier_2'));
        $this->assertTrue($tier3->hasTier('tier_3'));
    }
}
