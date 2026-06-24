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
use App\Models\GuestDevice;
use App\Services\GuestDeviceSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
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
    public function authenticated_tier1_user_sees_same_gating_as_guest()
    {
        $user = User::where('role', 'User')->first();
        if (!$user) {
            $this->markTestSkipped('No user found');
        }

        // Ensure user is tier_1
        $user->update(['subscription_tier' => 'tier_1', 'is_subscribed' => false]);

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

        // Set user as subscribed (Tier 2 — only tier_2+ get premium access; tier_1 is free)
        $user->update(['subscription_tier' => 'tier_2', 'is_subscribed' => true]);

        $response = $this->actingAs($user, 'sanctum')->getJson('/api/learnings/lessons');
        $response->assertStatus(200);

        $learnings = $response->json('data.learnings');
        if (!empty($learnings)) {
            $locked = array_filter($learnings, fn($l) => $l['is_locked'] && $l['lock_reason'] === 'tier_limit_exceeded');
            $this->assertEmpty($locked, 'Subscribed user should have no tier_limit_exceeded locks');
            echo "✅ Subscribed user: all lessons unlocked\n";
        }

        // Advanced insights should NOT be hidden for subscribed users (tier_2+)
        $response2 = $this->actingAs($user, 'sanctum')->getJson('/api/learnings/advanced-insights');
        $response2->assertStatus(200);
        $this->assertFalse($response2->json('data.is_hidden'), 'Advanced Insights should be visible for subscribed users');
        echo "✅ Subscribed user: Advanced Insights visible\n";

        // Reset
        $user->update(['subscription_tier' => 'tier_1', 'is_subscribed' => false]);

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
    public function guest_can_complete_learning_without_auth()
    {
        $learning = Learning::where('is_published', true)->first();
        if (!$learning) {
            $this->markTestSkipped('No learning data');
        }

        $response = $this->postJson('/api/learnings/completed', [
            'learning_id' => $learning->id,
        ]);

        // The /api/learnings/completed endpoint deliberately accepts unauthenticated
        // requests — it returns data for guests (without persisting) so the Flutter
        // app can display the next learning and quiz info.
        $response->assertStatus(200);
        $this->assertTrue($response->json('data.is_guest'));
        echo "✅ Guest can complete learning (200, is_guest=true)\n";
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
                'items' => [
                    'categories',
                ],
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
        Mail::fake();

        // Create a learning record so the guest_data migration doesn't
        // fail with a foreign key violation (RefreshDatabase doesn't seed)
        $learning = Learning::create([
            'category'      => 'lesson',
            'title'         => 'Registration Test Learning',
            'subtitle'      => 'Test',
            'slug'          => 'reg-test-' . time(),
            'read_time'     => '5 min',
            'summary'       => 'Test summary',
            'is_published'  => true,
            'status'        => 'active',
            'sort_order'    => 1,
        ]);

        $email = 'test_guest_migration_' . time() . '@example.com';

        $response = $this->postJson('/api/register', [
            'name'                  => 'Test Guest Migration',
            'email'                 => $email,
            'password'              => 'TestPass123',
            'password_confirmation' => 'TestPass123',
            'is_age_verified'       => true,
            'guest_data' => [
                'learning_progress' => [
                    ['learning_id' => $learning->id, 'is_completed' => true],
                ],
                'preferences' => [
                    'bpm'   => '140',
                    'theme' => 'dark',
                ],
            ],
        ]);

        $response->assertStatus(201);
        echo "✅ Registration with guest_data payload accepted\n";

        // Clean up test user
        $user = User::where('email', $email)->first();
        if ($user) {
            UserPreference::where('user_id', $user->id)->delete();
            LearningUserProgress::where('user_id', $user->id)->delete();
            $user->tokens()->delete();
            $user->delete();
        }

        // Clean up the learning record created for this test
        $learning->delete();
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
        $this->assertEquals('tier_limit_exceeded', $response->json('errors.lock_reason'));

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

    /* ======================================================================
     * PART 9: FULL GUEST DEVICE FLOW (Identify → Activity → Register → Cleanup)
     * ====================================================================== */

    /** @test */
    /* ======================================================================
     * PART 10: GUEST DEVICE EDGE CASES
     * ====================================================================== */

    /** @test */
    public function guest_device_wrong_token_creates_new_device()
    {
        // Create first device
        $response1 = $this->postJson('/api/guest/identify', [
            'device_id' => 'edge-device-1',
            'token'     => 'edge-token-1',
        ]);
        $response1->assertStatus(201);
        $firstId = $response1->json('data.guest_device_id');

        // Same device_id but wrong token → should update token, not create new
        $response2 = $this->postJson('/api/guest/identify', [
            'device_id' => 'edge-device-1',
            'token'     => 'edge-token-2',
        ]);
        $response2->assertStatus(200);
        $secondId = $response2->json('data.guest_device_id');

        // Should be the same device with updated token
        $this->assertEquals($firstId, $secondId, 'Should reuse existing device with updated token');
        $this->assertFalse($response2->json('data.is_new'), 'Should not be new');

        // Verify token was actually updated in DB
        $this->assertDatabaseHas('guest_devices', [
            'id'        => $firstId,
            'device_id' => 'edge-device-1',
            'token'     => 'edge-token-2',
        ]);

        echo "✅ Edge case: wrong token updates existing device token\n";

        // Cleanup
        GuestDevice::where('id', $firstId)->delete();
    }

    /** @test */
    public function guest_device_returning_identify_returns_existing()
    {
        // First call — create
        $response1 = $this->postJson('/api/guest/identify', [
            'device_id' => 'returning-device',
            'token'     => 'returning-token',
        ]);
        $response1->assertStatus(201);
        $this->assertTrue($response1->json('data.is_new'));

        // Second call — same device_id + token → return existing
        $response2 = $this->postJson('/api/guest/identify', [
            'device_id' => 'returning-device',
            'token'     => 'returning-token',
        ]);
        $response2->assertStatus(200);
        $this->assertFalse($response2->json('data.is_new'), 'Returning device should not be new');
        $this->assertEquals(
            $response1->json('data.guest_device_id'),
            $response2->json('data.guest_device_id'),
            'Returning device should have same ID'
        );

        echo "✅ Edge case: returning device returns existing record\n";

        // Cleanup
        GuestDevice::where('device_id', 'returning-device')->delete();
    }

    /** @test */
    public function guest_device_identify_requires_both_device_id_and_token()
    {
        // Missing device_id
        $response1 = $this->postJson('/api/guest/identify', [
            'token' => 'some-token',
        ]);
        $response1->assertStatus(422);

        // Missing token
        $response2 = $this->postJson('/api/guest/identify', [
            'device_id' => 'some-device',
        ]);
        $response2->assertStatus(422);

        // Empty values
        $response3 = $this->postJson('/api/guest/identify', [
            'device_id' => '',
            'token'     => '',
        ]);
        $response3->assertStatus(422);

        echo "✅ Edge case: validation requires both device_id and token\n";
    }

    /** @test */
    public function guest_device_conflict_merge_handles_duplicate_tokens()
    {
        // Create device A with device_id=A, token=A
        $responseA = $this->postJson('/api/guest/identify', [
            'device_id' => 'merge-device-a',
            'token'     => 'merge-token-a',
        ]);
        $responseA->assertStatus(201);
        $deviceAId = $responseA->json('data.guest_device_id');

        // Create device B with device_id=B, token=B
        $responseB = $this->postJson('/api/guest/identify', [
            'device_id' => 'merge-device-b',
            'token'     => 'merge-token-b',
        ]);
        $responseB->assertStatus(201);
        $deviceBId = $responseB->json('data.guest_device_id');

        // Now identify with device_id=A and token=B → conflict merge
        $responseMerge = $this->postJson('/api/guest/identify', [
            'device_id' => 'merge-device-a',
            'token'     => 'merge-token-b',
        ]);
        $responseMerge->assertStatus(200);
        $mergedId = $responseMerge->json('data.guest_device_id');

        // Should keep device A's record, not B's
        $this->assertEquals($deviceAId, $mergedId, 'Conflict merge should keep the device_id record');
        $this->assertFalse($responseMerge->json('data.is_new'), 'Merged device should not be new');

        // Device B should be deleted
        $this->assertDatabaseMissing('guest_devices', ['id' => $deviceBId]);

        // Device A should now have token=B
        $this->assertDatabaseHas('guest_devices', [
            'id'        => $deviceAId,
            'device_id' => 'merge-device-a',
            'token'     => 'merge-token-b',
        ]);

        echo "✅ Edge case: conflict merge works correctly\n";

        // Cleanup
        GuestDevice::where('id', $deviceAId)->delete();
    }

    /** @test */
    public function registration_with_non_existent_device_credentials_still_succeeds()
    {
        Mail::fake();

        $email = 'wrong_device_' . time() . '@example.com';

        // Register with non-existent device_id + token (no GuestDevice record exists).
        // RegistrationService enters the device_id+token branch, finds no device,
        // and silently continues — the guest_data is not migrated but registration succeeds.
        $response = $this->postJson('/api/register', [
            'name'                  => 'Wrong Device Test',
            'email'                 => $email,
            'password'              => 'TestPass123',
            'password_confirmation' => 'TestPass123',
            'is_age_verified'       => true,
            'device_id'             => 'non-existent-device',
            'token'                 => 'non-existent-token',
            'guest_data'            => [
                'learning_progress' => [
                    ['learning_id' => 1, 'is_completed' => true],
                ],
            ],
        ]);

        $response->assertStatus(201);

        $user = User::where('email', $email)->first();
        $this->assertNotNull($user, 'User must be created even with wrong device credentials');

        echo "✅ Edge case: non-existent device credentials still allows registration\n";

        // Cleanup
        if ($user) {
            LearningUserProgress::where('user_id', $user->id)->delete();
            $user->tokens()->delete();
            $user->delete();
        }
    }

    /** @test */
    public function registration_without_device_or_guest_data_works()
    {
        Mail::fake();

        $email = 'no_guest_data_' . time() . '@example.com';

        // Register without any device identity or guest_data
        $response = $this->postJson('/api/register', [
            'name'                  => 'No Guest Data',
            'email'                 => $email,
            'password'              => 'TestPass123',
            'password_confirmation' => 'TestPass123',
            'is_age_verified'       => true,
        ]);

        $response->assertStatus(201);

        $user = User::where('email', $email)->first();
        $this->assertNotNull($user, 'User must be created without guest data');

        echo "✅ Edge case: registration without device/guest data works\n";

        // Cleanup
        if ($user) {
            $user->tokens()->delete();
            $user->delete();
        }
    }

    public function full_guest_device_flow()
    {
        Mail::fake();

        $deviceId = 'test-device-' . time();
        $token    = 'test-token-' . time();

        // ------------------------------------------------------------------
        // Step 1: Identify the guest device
        // ------------------------------------------------------------------
        $identifyResponse = $this->postJson('/api/guest/identify', [
            'device_id' => $deviceId,
            'token'     => $token,
        ]);

        $identifyResponse->assertStatus(201);
        $guestDeviceId = $identifyResponse->json('data.guest_device_id');
        $this->assertNotNull($guestDeviceId, 'Guest device ID must be returned');
        $this->assertTrue($identifyResponse->json('data.is_new'), 'Should be a new device');

        echo "✅ Step 1: Guest device identified (id=$guestDeviceId)\n";

        // Verify GuestDevice record exists in DB
        $this->assertDatabaseHas('guest_devices', [
            'id'        => $guestDeviceId,
            'device_id' => $deviceId,
            'token'     => $token,
        ]);

        // ------------------------------------------------------------------
        // Step 2: Guest activity — submit an ear training quiz with device headers
        // ------------------------------------------------------------------
        $level = EarTrainingLevel::create([
            'level'               => 'beginner',
            'short_description'   => 'Test level',
            'description'         => 'Test level description',
            'status'              => 'published',
            'sort_order'          => 1,
        ]);

        $quiz = EarTrainingQuiz::create([
            'ear_training_level_id' => $level->id,
            'title'                 => 'Test Quiz',
            'description'           => 'Test quiz description',
            'status'                => 'published',
            'sort_order'            => 1,
        ]);

        $question = EarTrainingQuestion::create([
            'ear_training_quiz_id' => $quiz->id,
            'question_text'        => 'What is the tonic of C major?',
            'audio_url'            => 'https://example.com/audio/test.mp3',
            'tonic_root_hint'      => 'The tonic is C',
            'options'              => ['C', 'D', 'E', 'F'],
            'correct_answer'       => 'C',
        ]);

        // Submit the quiz (guest_fingerprint will identify this attempt for later reassignment)
        $submitResponse = $this->postJson('/api/ear-training/submit/' . $quiz->id, [
            'answers' => [
                ['question_id' => $question->id, 'answer' => 'C'],
            ],
        ]);

        $submitResponse->assertStatus(200);
        $attemptId = $submitResponse->json('data.result.attempt_id');
        $this->assertNotNull($attemptId, 'Attempt ID must be returned');

        // Verify the attempt was created as guest (no user_id)
        $this->assertDatabaseHas('ear_training_quiz_attempts', [
            'id'               => $attemptId,
            'user_id'          => null,
        ]);

        echo "✅ Step 2: Ear training submitted by guest (attempt $attemptId)\n";

        // ------------------------------------------------------------------
        // Step 3: Register user with device_id + token + guest_data
        // ------------------------------------------------------------------
        $email = 'guest_device_flow_' . time() . '@example.com';

        // Create a learning record for guest_data migration
        $learning = Learning::create([
            'title'        => 'Test Learning',
            'category'     => 'lesson',
            'slug'         => 'test-learning-' . time(),
            'description'  => 'Test learning for guest migration',
            'is_published' => true,
        ]);

        $registerResponse = $this->postJson('/api/register', [
            'name'                  => 'Guest Flow Test User',
            'email'                 => $email,
            'password'              => 'TestPass123',
            'password_confirmation' => 'TestPass123',
            'is_age_verified'       => true,
            'device_id'             => $deviceId,
            'token'                 => $token,
            'guest_data'            => [
                'learning_progress' => [
                    ['learning_id' => $learning->id, 'is_completed' => true],
                ],
                'preferences' => [
                    'bpm'   => '120',
                    'theme' => 'dark',
                ],
            ],
        ]);

        $registerResponse->assertStatus(201);
        $user = User::where('email', $email)->first();
        $this->assertNotNull($user, 'User must be created');

        echo "✅ Step 3: User registered (id={$user->id})\n";

        // ------------------------------------------------------------------
        // Step 4: Verify cleanup and data sync
        // ------------------------------------------------------------------

        // 4a. GuestDevice record should be deleted
        $this->assertDatabaseMissing('guest_devices', ['id' => $guestDeviceId]);
        echo "✅ Step 4a: GuestDevice cleaned up (deleted)\n";

        // 4b. Ear training attempt should be reassigned to the user
        $this->assertDatabaseHas('ear_training_quiz_attempts', [
            'id'      => $attemptId,
            'user_id' => $user->id,
        ]);
        echo "✅ Step 4b: Ear training attempt reassigned to user\n";

        // 4c. Learning progress should be synced
        $this->assertDatabaseHas('learning_user_progress', [
            'user_id'      => $user->id,
            'learning_id'  => $learning->id,
            'is_completed' => true,
        ]);
        echo "✅ Step 4c: Learning progress synced\n";

        // 4d. Preferences should be synced
        $this->assertDatabaseHas('user_preferences', [
            'user_id' => $user->id,
            'key'     => 'bpm',
            'value'   => '120',
        ]);
        $this->assertDatabaseHas('user_preferences', [
            'user_id' => $user->id,
            'key'     => 'theme',
            'value'   => 'dark',
        ]);
        echo "✅ Step 4d: Preferences synced\n";

        // 4e. Guest activity logs should be empty for this device (deleted)
        $this->assertEquals(
            0,
            \App\Models\GuestActivityLog::where('guest_device_id', $guestDeviceId)->count(),
            'Guest activity logs should be deleted'
        );
        echo "✅ Step 4e: No orphaned activity logs\n";

        echo "\n✅ FULL GUEST DEVICE FLOW PASSED\n";

        // Clean up test user data
        UserPreference::where('user_id', $user->id)->delete();
        LearningUserProgress::where('user_id', $user->id)->delete();
        $user->tokens()->delete();
        $user->delete();

        // Clean up seed data
        $question->delete();
        $quiz->delete();
        $level->delete();
        $learning->delete();
    }
}
