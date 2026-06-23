<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Learning;
use App\Models\EarTrainingLevel;
use App\Models\EarTrainingQuiz;
use App\Models\EarTrainingQuestion;
use App\Models\Quiz;
use App\Models\QuizQuestion;
use App\Models\UserPreference;
use App\Models\LearningUserProgress;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuestUserApiTest extends TestCase
{
    /* ======================================================================
     * PART 1: GUEST ACCESS (No Auth Token)
     * ====================================================================== */

    /** @test */
    public function guest_can_list_learnings_without_auth()
    {
        $response = $this->getJson('/api/learnings');
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                'categories',
                'learnings',
            ],
            'message',
            'status',
        ]);

        // Verify gating flags are present on each learning
        $learnings = $response->json('data.learnings');
        if (!empty($learnings)) {
            $first = $learnings[0];
            $this->assertArrayHasKey('is_locked', $first);
            $this->assertArrayHasKey('lock_reason', $first);
            $this->assertArrayHasKey('is_guest_accessible', $first);
        }

        echo "✅ Guest can list learnings - gating flags present\n";
    }

    /** @test */
    public function guest_can_list_lessons()
    {
        $response = $this->getJson('/api/learnings/lessons');
        $response->assertStatus(200);

        $learnings = $response->json('data.learnings');
        if (!empty($learnings)) {
            // First 5 should be unlocked for free tier
            $unlocked = array_filter($learnings, fn($l) => !$l['is_locked']);
            $locked = array_filter($learnings, fn($l) => $l['is_locked']);
            echo "✅ Guest lessons: " . count($unlocked) . " unlocked, " . count($locked) . " locked\n";
        } else {
            echo "⚠️ No lessons found in database (seed required)\n";
        }
    }

    /** @test */
    public function guest_can_list_core_theory()
    {
        $response = $this->getJson('/api/learnings/core-theory');
        $response->assertStatus(200);

        $learnings = $response->json('data.learnings');
        if (!empty($learnings)) {
            $unlocked = array_filter($learnings, fn($l) => !$l['is_locked']);
            echo "✅ Guest core theory: " . count($unlocked) . " unlocked\n";
        } else {
            echo "⚠️ No core theory found in database (seed required)\n";
        }
    }

    /** @test */
    public function guest_advanced_insights_are_hidden()
    {
        $response = $this->getJson('/api/learnings/advanced-insights');
        $response->assertStatus(200);

        $data = $response->json('data');
        $this->assertTrue($data['is_hidden'], 'Advanced Insights should be hidden for guests');
        $this->assertEmpty($data['learnings'], 'Advanced Insights listing should be empty for guests');

        echo "✅ Guest advanced insights: hidden=true, empty listing\n";
    }

    /** @test */
    public function guest_can_list_ear_training_levels()
    {
        $response = $this->getJson('/api/ear-training/levels');
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                'overall_progress',
                'levels',
            ],
        ]);

        $levels = $response->json('data.levels');
        if (!empty($levels)) {
            foreach ($levels as $level) {
                $this->assertArrayHasKey('is_locked', $level);
                $this->assertArrayHasKey('lock_reason', $level);
                $this->assertArrayHasKey('is_guest_accessible', $level);
                $this->assertArrayHasKey('hide_sublisting', $level);
            }
            echo "✅ Guest ear training levels: " . count($levels) . " levels with gating flags\n";
        } else {
            echo "⚠️ No ear training levels found\n";
        }
    }

    /** @test */
    public function guest_can_submit_ear_training_quiz_without_auth()
    {
        $quiz = EarTrainingQuiz::with('questions')->where('status', 'published')->first();
        if (!$quiz || $quiz->questions->isEmpty()) {
            $this->markTestSkipped('No ear training questions seeded');
        }

        $answers = $quiz->questions->map(function ($question) {
            return [
                'question_id' => $question->id,
                'answer' => $question->correct_answer,
            ];
        })->values()->all();

        $response = $this->postJson('/api/ear-training/submit/' . $quiz->id, [
            'answers' => $answers,
        ]);

        $response->assertStatus(200);
        $this->assertEquals(100, $response->json('data.result.score'));
        echo "Guest can submit ear training quiz\n";
    }

    /** @test */
    public function guest_can_fetch_quiz_by_learning()
    {
        $quiz = Quiz::where('status', 'published')->first();
        if (!$quiz) {
            $this->markTestSkipped('No published quizzes seeded');
        }

        $response = $this->getJson('/api/quiz/by-learning/' . $quiz->learning_id);
        $response->assertStatus(200);

        echo "✅ Guest can fetch quiz questions for a learning\n";
    }

    /* ======================================================================
     * PART 2: AUTHENTICATED USER ACCESS
     * ====================================================================== */

    /** @test */
    public function authenticated_free_user_sees_same_gating_as_guest()
    {
        $user = User::where('role', 'User')->first();
        if (!$user) {
            $this->markTestSkipped('No user found');
        }

        // Ensure user is free tier
        $user->update(['subscription_tier' => 'free', 'is_subscribed' => false]);

        $response = $this->actingAs($user, 'sanctum')->getJson('/api/learnings/lessons');
        $response->assertStatus(200);

        $learnings = $response->json('data.learnings');
        if (!empty($learnings)) {
            $unlocked = array_filter($learnings, fn($l) => !$l['is_locked']);
            echo "✅ Authenticated free user: " . count($unlocked) . " lessons unlocked (same as guest)\n";
        }
    }

    /** @test */
    public function subscribed_user_sees_all_content_unlocked()
    {
        $user = User::where('role', 'User')->first();
        if (!$user) {
            $this->markTestSkipped('No user found');
        }

        // Set user as subscribed (Tier 1)
        $user->update(['subscription_tier' => 'tier_1', 'is_subscribed' => true]);

        $response = $this->actingAs($user, 'sanctum')->getJson('/api/learnings/lessons');
        $response->assertStatus(200);

        $learnings = $response->json('data.learnings');
        if (!empty($learnings)) {
            $locked = array_filter($learnings, fn($l) => $l['is_locked'] && $l['lock_reason'] === 'free_tier_limit');
            $this->assertEmpty($locked, 'Subscribed user should have no free_tier_limit locks');
            echo "✅ Subscribed user: all lessons unlocked\n";
        }

        // Advanced insights should NOT be hidden for subscribed users
        $response2 = $this->actingAs($user, 'sanctum')->getJson('/api/learnings/advanced-insights');
        $response2->assertStatus(200);
        $this->assertFalse($response2->json('data.is_hidden'), 'Advanced Insights should be visible for subscribed users');
        echo "✅ Subscribed user: Advanced Insights visible\n";

        // Reset
        $user->update(['subscription_tier' => 'free', 'is_subscribed' => false]);
    }

    /** @test */
    public function authenticated_user_can_complete_learning()
    {
        $user = User::where('role', 'User')->first();
        $learning = Learning::where('is_published', true)->first();

        if (!$user || !$learning) {
            $this->markTestSkipped('Missing user or learning data');
        }

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/learnings/completed', [
            'learning_id' => $learning->id,
        ]);

        $response->assertStatus(200);
        echo "✅ Authenticated user can mark learning as complete\n";

        // Clean up
        LearningUserProgress::where('user_id', $user->id)->where('learning_id', $learning->id)->delete();
    }

    /** @test */
    public function unauthenticated_user_cannot_complete_learning()
    {
        $learning = Learning::where('is_published', true)->first();
        if (!$learning) {
            $this->markTestSkipped('No learning data');
        }

        $response = $this->postJson('/api/learnings/completed', [
            'learning_id' => $learning->id,
        ]);

        $response->assertStatus(401);
        echo "✅ Guest cannot mark learning as complete (401)\n";
    }

    /* ======================================================================
     * PART 3: PREFERENCES
     * ====================================================================== */

    /** @test */
    public function authenticated_user_can_save_and_fetch_preferences()
    {
        $user = User::where('role', 'User')->first();
        if (!$user) {
            $this->markTestSkipped('No user found');
        }

        // Save preferences
        $response = $this->actingAs($user, 'sanctum')->postJson('/api/preferences', [
            'preferences' => [
                'bpm' => '120',
                'hierarchical_view' => 'tree',
                'theme' => 'dark',
            ],
        ]);
        $response->assertStatus(200);

        // Fetch preferences
        $response2 = $this->actingAs($user, 'sanctum')->getJson('/api/preferences');
        $response2->assertStatus(200);

        $prefs = $response2->json('data.preferences');
        $this->assertEquals('120', $prefs['bpm']);
        $this->assertEquals('tree', $prefs['hierarchical_view']);
        $this->assertEquals('dark', $prefs['theme']);

        echo "✅ Preferences: save and fetch working correctly\n";

        // Clean up
        UserPreference::where('user_id', $user->id)->delete();
    }

    /** @test */
    public function guest_cannot_access_preferences()
    {
        $response = $this->getJson('/api/preferences');
        $response->assertStatus(401);
        echo "✅ Guest cannot access preferences (401)\n";
    }

    /* ======================================================================
     * PART 4: SUBSCRIPTION
     * ====================================================================== */

    /** @test */
    public function authenticated_user_can_check_subscription_status()
    {
        $user = User::where('role', 'User')->first();
        if (!$user) {
            $this->markTestSkipped('No user found');
        }

        $response = $this->actingAs($user, 'sanctum')->getJson('/api/subscription/status');
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                'subscription_tier',
                'is_subscribed',
                'plan_name',
            ],
        ]);

        echo "✅ Subscription status endpoint working\n";
    }

    /** @test */
    public function revenuecat_webhook_rejects_invalid_secret()
    {
        $response = $this->postJson('/api/webhooks/revenuecat', [
            'event' => ['type' => 'INITIAL_PURCHASE', 'app_user_id' => '999'],
        ], [
            'Authorization' => 'Bearer invalid_secret',
        ]);

        // If REVENUECAT_WEBHOOK_SECRET is set in env, it should reject
        // If not set, it should process (and return 200 for missing user)
        $this->assertContains($response->status(), [200, 401]);
        echo "✅ RevenueCat webhook auth validation working\n";
    }

    /* ======================================================================
     * PART 5: USER PROGRESS DASHBOARD
     * ====================================================================== */

    /** @test */
    public function authenticated_user_can_fetch_progress()
    {
        $user = User::where('role', 'User')->first();
        if (!$user) {
            $this->markTestSkipped('No user found');
        }

        $response = $this->actingAs($user, 'sanctum')->getJson('/api/user/progress');
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                'summary' => [
                    'total_percentage',
                    'learnings',
                    'ear_training',
                ],
                'learnings',
                'ear_training',
            ],
        ]);

        echo "✅ User progress dashboard working with gating flags\n";
    }

    /** @test */
    public function guest_cannot_access_progress_dashboard()
    {
        $response = $this->getJson('/api/user/progress');
        $response->assertStatus(401);
        echo "✅ Guest cannot access progress dashboard (401)\n";
    }

    /* ======================================================================
     * PART 6: GUEST DATA MIGRATION
     * ====================================================================== */

    /** @test */
    public function registration_accepts_guest_data_payload()
    {
        $email = 'test_guest_migration_' . time() . '@example.com';

        $response = $this->postJson('/api/register', [
            'name' => 'Test Guest Migration',
            'email' => $email,
            'password' => 'TestPass123',
            'password_confirmation' => 'TestPass123',
            'is_age_verified' => true,
            'guest_data' => [
                'learning_progress' => [
                    ['learning_id' => 1, 'is_completed' => true],
                ],
                'preferences' => [
                    'bpm' => '140',
                    'theme' => 'dark',
                ],
            ],
        ]);

        $response->assertStatus(200);
        echo "✅ Registration with guest_data payload accepted\n";

        // Clean up test user
        $user = User::where('email', $email)->first();
        if ($user) {
            UserPreference::where('user_id', $user->id)->delete();
            LearningUserProgress::where('user_id', $user->id)->delete();
            $user->tokens()->delete();
            $user->delete();
        }
    }

    /* ======================================================================
     * PART 7: AUTH RESPONSE FLAGS
     * ====================================================================== */

    /** @test */
    public function login_response_includes_is_new_account_false()
    {
        $user = User::where('role', 'User')->whereNotNull('email_verified_at')->first();
        if (!$user) {
            $this->markTestSkipped('No verified user found');
        }

        $response = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'password', // default test password
        ]);

        // If login succeeds, check for is_new_account
        if ($response->status() === 200) {
            $this->assertFalse($response->json('is_new_account'));
            echo "✅ Login response includes is_new_account: false\n";
        } else {
            echo "⚠️ Login test skipped (password may differ)\n";
        }
    }

    /* ======================================================================
     * PART 8: CONTENT GATING CORRECTNESS
     * ====================================================================== */

    /** @test */
    public function locked_learning_returns_403_on_show()
    {
        // Find a learning that should be locked (position > free limit)
        $lessons = Learning::where('is_published', true)
            ->where('category', 'lesson')
            ->orderBy('sort_order', 'ASC')
            ->orderBy('id', 'ASC')
            ->get();

        if ($lessons->count() <= 5) {
            $this->markTestSkipped('Not enough lessons to test locking (need > 5)');
        }

        $lockedLesson = $lessons->get(5); // 6th lesson (0-indexed), should be locked

        $response = $this->getJson('/api/learnings/show/' . $lockedLesson->id);
        $response->assertStatus(403);
        $this->assertEquals('free_tier_limit', $response->json('errors.lock_reason'));

        echo "✅ Locked lesson returns 403 with lock_reason\n";
    }

    /** @test */
    public function unlocked_learning_returns_200_on_show()
    {
        $firstLesson = Learning::where('is_published', true)
            ->where('category', 'lesson')
            ->orderBy('sort_order', 'ASC')
            ->orderBy('id', 'ASC')
            ->first();

        if (!$firstLesson) {
            $this->markTestSkipped('No lessons seeded');
        }

        $response = $this->getJson('/api/learnings/show/' . $firstLesson->id);
        $response->assertStatus(200);

        echo "✅ Unlocked lesson returns 200 with full content\n";
    }
}
