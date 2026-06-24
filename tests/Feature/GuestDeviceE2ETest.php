<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\GuestDevice;
use App\Models\Learning;
use App\Models\EarTrainingLevel;
use App\Models\EarTrainingQuiz;
use App\Models\EarTrainingQuestion;
use App\Models\EarTrainingQuizAttempt;
use App\Models\Quiz;
use App\Models\QuizQuestion;
use App\Models\QuizAttempt;
use App\Models\LearningUserProgress;
use App\Models\UserPreference;
use App\Models\GuestActivityLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Comprehensive end-to-end tests for the Guest Device Registration Sync Flow.
 *
 * These tests cover the complete lifecycle:
 *   1. Guest identifies via POST /api/guest/identify (device_id + token)
 *   2. Guest performs activity (ear training, quizzes, learning progress)
 *   3. Guest registers with matching device_id + token
 *   4. System syncs all guest data to the user
 *   5. Guest device record is cleaned up
 */
class GuestDeviceE2ETest extends TestCase
{
    use RefreshDatabase;

    // ─────────────────────────────────────────────────────────────────────────
    //  HELPER: Create an ear training level with a quiz and question
    // ─────────────────────────────────────────────────────────────────────────

    private function createEarTrainingSetup(): array
    {
        $level = EarTrainingLevel::create([
            'level'             => 'beginner',
            'short_description' => 'Test level',
            'description'       => 'Test level for E2E testing',
            'status'            => 'published',
        ]);

        $quiz = EarTrainingQuiz::create([
            'ear_training_level_id' => $level->id,
            'title'                 => 'E2E Test Quiz',
            'description'           => 'Test quiz for E2E testing',
            'status'                => 'published',
        ]);

        $question = EarTrainingQuestion::create([
            'ear_training_quiz_id' => $quiz->id,
            'question_text'        => 'What is the tonic of C major?',
            'audio_url'            => 'https://example.com/audio/test.mp3',
            'tonic_root_hint'      => 'Tonic is C',
            'options'              => ['C', 'D', 'E', 'F'],
            'correct_answer'       => 'C',
        ]);

        return [$level, $quiz, $question];
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  HELPER: Create a lesson learning with a quiz
    // ─────────────────────────────────────────────────────────────────────────

    private function createLearningWithQuiz(): array
    {
        $learning = Learning::create([
            'title'       => 'E2E Learning',
            'category'    => 'lesson',
            'slug'        => 'e2e-learning-' . uniqid(),
            'description' => 'Test learning for E2E flow',
            'subtitle'    => 'Test',
            'summary'     => 'Test summary',
            'read_time'   => '5 min',
            'is_published' => true,
            'status'      => 'active',
            'sort_order'  => 1,
        ]);

        $quiz = Quiz::create([
            'learning_id' => $learning->id,
            'status'      => 'published',
        ]);

        return [$learning, $quiz];
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  TEST 1: Full E2E — Ear Training → Register → Sync → Cleanup
    // ─────────────────────────────────────────────────────────────────────────

    /** @test */
    public function full_e2e_ear_training_guest_to_registered_user()
    {
        Mail::fake();

        $deviceId = 'e2e-et-device-' . uniqid();
        $token    = 'e2e-et-token-' . uniqid();
        [$level, $quiz, $question] = $this->createEarTrainingSetup();

        // ── Step 1: Identify the guest device ────────────────────────────
        $identifyResponse = $this->postJson('/api/guest/identify', [
            'device_id' => $deviceId,
            'token'     => $token,
        ]);
        $identifyResponse->assertStatus(201);
        $guestDeviceId = $identifyResponse->json('data.guest_device_id');
        $this->assertTrue($identifyResponse->json('data.is_new'));
        $this->assertDatabaseHas('guest_devices', [
            'id'        => $guestDeviceId,
            'device_id' => $deviceId,
            'token'     => $token,
        ]);

        // ── Step 2: Submit ear training quiz as guest ────────────────────
        $submitResponse = $this->postJson('/api/ear-training/submit/' . $quiz->id, [
            'answers' => [
                ['question_id' => $question->id, 'answer' => 'C'],
            ],
        ]);
        $submitResponse->assertStatus(200);
        $attemptId = $submitResponse->json('data.result.attempt_id');
        $this->assertNotNull($attemptId);

        // Verify attempt belongs to guest (no user_id)
        $attempt = EarTrainingQuizAttempt::find($attemptId);
        $this->assertNotNull($attempt);
        $this->assertNull($attempt->user_id);
        $this->assertNotNull($attempt->guest_fingerprint);

        // ── Step 3: Register user with device_id + token ─────────────────
        $email = 'e2e_et_flow_' . uniqid() . '@example.com';
        $registerResponse = $this->postJson('/api/register', [
            'name'                  => 'E2E Ear Training User',
            'email'                 => $email,
            'password'              => 'TestPass123',
            'password_confirmation' => 'TestPass123',
            'is_age_verified'       => true,
            'device_id'             => $deviceId,
            'token'                 => $token,
        ]);
        $registerResponse->assertStatus(201);
        $user = User::where('email', $email)->first();
        $this->assertNotNull($user);

        // ── Step 4: Verify data sync and cleanup ─────────────────────────

        // 4a. GuestDevice record deleted
        $this->assertDatabaseMissing('guest_devices', ['id' => $guestDeviceId]);

        // 4b. Ear training attempt reassigned to user
        $this->assertDatabaseHas('ear_training_quiz_attempts', [
            'id'      => $attemptId,
            'user_id' => $user->id,
        ]);

        // 4c. Attempt data preserved (score, answers intact)
        $attempt->refresh();
        $this->assertEquals(100, $attempt->score);
        $this->assertEquals(1, $attempt->total_questions);
        $this->assertEquals(1, $attempt->correct_answers);

        // 4d. Activity logs cleaned up
        $this->assertEquals(0, GuestActivityLog::where('guest_device_id', $guestDeviceId)->count());

        // ── Cleanup ──────────────────────────────────────────────────────
        $user->tokens()->delete();
        $user->delete();
        $question->delete();
        $quiz->delete();
        $level->delete();
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  TEST 2: Full E2E — Quiz → Register → Sync → Cleanup
    // ─────────────────────────────────────────────────────────────────────────

    /** @test */
    public function full_e2e_quiz_guest_to_registered_user()
    {
        Mail::fake();

        $deviceId = 'e2e-quiz-device-' . uniqid();
        $token    = 'e2e-quiz-token-' . uniqid();
        [$learning, $quiz] = $this->createLearningWithQuiz();

        // Create a quiz question
        $question = QuizQuestion::create([
            'quiz_id'        => $quiz->id,
            'question_text'  => 'Test question?',
            'options'        => ['A', 'B', 'C', 'D'],
            'correct_answer' => 'A',
            'question_type'  => 'single_choice',
        ]);

        // ── Step 1: Identify the guest device ────────────────────────────
        $identifyResponse = $this->postJson('/api/guest/identify', [
            'device_id' => $deviceId,
            'token'     => $token,
        ]);
        $identifyResponse->assertStatus(201);
        $guestDeviceId = $identifyResponse->json('data.guest_device_id');

        // ── Step 2: Submit quiz as guest ─────────────────────────────────
        $submitResponse = $this->postJson('/api/quiz/submit/' . $learning->id, [
            'answers' => [
                ['question_id' => $question->id, 'answer' => 'A'],
            ],
        ]);
        $submitResponse->assertStatus(200);

        // Get the attempt ID from the response
        $result = $submitResponse->json('data.result');
        $this->assertNotNull($result);
        $attemptId = $result['attempt_id'] ?? null;
        $this->assertNotNull($attemptId, 'Quiz attempt must have an attempt_id');

        // Verify attempt has no user_id (QuizAttempt uses attempt_id as primary key)
        $quizAttempt = QuizAttempt::find($attemptId);
        $this->assertNotNull($quizAttempt, 'Quiz attempt not found by attempt_id');
        $this->assertNull($quizAttempt->user_id);
        $this->assertNotNull($quizAttempt->guest_fingerprint);

        // ── Step 3: Register user with device_id + token ─────────────────
        $email = 'e2e_quiz_flow_' . uniqid() . '@example.com';
        $registerResponse = $this->postJson('/api/register', [
            'name'                  => 'E2E Quiz User',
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
            ],
        ]);
        $registerResponse->assertStatus(201);
        $user = User::where('email', $email)->first();
        $this->assertNotNull($user);

        // ── Step 4: Verify data sync and cleanup ─────────────────────────

        // 4a. GuestDevice record deleted
        $this->assertDatabaseMissing('guest_devices', ['id' => $guestDeviceId]);

        // 4b. Learning progress synced
        $this->assertDatabaseHas('learning_user_progress', [
            'user_id'      => $user->id,
            'learning_id'  => $learning->id,
            'is_completed' => true,
        ]);

        // 4c. Quiz attempt reassigned to user
        $attempts = QuizAttempt::where('user_id', $user->id)->get();
        $this->assertGreaterThan(0, $attempts->count(), 'Quiz attempts should be reassigned to user');

        // ── Cleanup ──────────────────────────────────────────────────────
        LearningUserProgress::where('user_id', $user->id)->delete();
        QuizAttempt::where('user_id', $user->id)->delete();
        $user->tokens()->delete();
        $user->delete();
        $question->delete();
        $quiz->delete();
        $learning->delete();
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  TEST 3: Full E2E — Learning Progress → Register → Sync
    // ─────────────────────────────────────────────────────────────────────────

    /** @test */
    public function full_e2e_learning_progress_guest_to_registered_user()
    {
        Mail::fake();

        $deviceId = 'e2e-lp-device-' . uniqid();
        $token    = 'e2e-lp-token-' . uniqid();

        $learning = Learning::create([
            'title'       => 'E2E LP Learning',
            'category'    => 'lesson',
            'slug'        => 'e2e-lp-' . uniqid(),
            'description' => 'Test learning for LP flow',
            'subtitle'    => 'Test',
            'summary'     => 'Test summary',
            'read_time'   => '5 min',
            'is_published' => true,
            'status'      => 'active',
            'sort_order'  => 1,
        ]);

        // ── Step 1: Identify the guest device ────────────────────────────
        $identifyResponse = $this->postJson('/api/guest/identify', [
            'device_id' => $deviceId,
            'token'     => $token,
        ]);
        $identifyResponse->assertStatus(201);
        $guestDeviceId = $identifyResponse->json('data.guest_device_id');

        // ── Step 2: Register with device_id + token + guest_data ─────────
        $email = 'e2e_lp_flow_' . uniqid() . '@example.com';
        $registerResponse = $this->postJson('/api/register', [
            'name'                  => 'E2E LP User',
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
                    'bpm'   => '140',
                    'theme' => 'dark',
                ],
            ],
        ]);
        $registerResponse->assertStatus(201);
        $user = User::where('email', $email)->first();
        $this->assertNotNull($user);

        // ── Step 3: Verify data sync and cleanup ─────────────────────────

        // 3a. GuestDevice record deleted
        $this->assertDatabaseMissing('guest_devices', ['id' => $guestDeviceId]);

        // 3b. Learning progress synced
        $this->assertDatabaseHas('learning_user_progress', [
            'user_id'      => $user->id,
            'learning_id'  => $learning->id,
            'is_completed' => true,
        ]);

        // 3c. Preferences synced
        $this->assertDatabaseHas('user_preferences', [
            'user_id' => $user->id,
            'key'     => 'bpm',
            'value'   => '140',
        ]);
        $this->assertDatabaseHas('user_preferences', [
            'user_id' => $user->id,
            'key'     => 'theme',
            'value'   => 'dark',
        ]);

        // 3d. Activity logs cleaned up
        $this->assertEquals(0, GuestActivityLog::where('guest_device_id', $guestDeviceId)->count());

        // ── Cleanup ──────────────────────────────────────────────────────
        UserPreference::where('user_id', $user->id)->delete();
        LearningUserProgress::where('user_id', $user->id)->delete();
        $user->tokens()->delete();
        $user->delete();
        $learning->delete();
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  TEST 4: GET /api/guest/device endpoint
    // ─────────────────────────────────────────────────────────────────────────

    /** @test */
    public function guest_device_endpoint_returns_device_info()
    {
        $deviceId = 'e2e-gd-device-' . uniqid();
        $token    = 'e2e-gd-token-' . uniqid();

        // ── Step 1: Identify the guest device ────────────────────────────
        $this->postJson('/api/guest/identify', [
            'device_id' => $deviceId,
            'token'     => $token,
        ])->assertStatus(201);

        // ── Step 2: Fetch device info via headers ─────────────────────────
        $response = $this->withHeaders([
            'X-Guest-Device-Id' => $deviceId,
            'X-Guest-Token'     => $token,
        ])->getJson('/api/guest/device');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                'guest_device_id',
                'device_id',
                'has_activity',
                'is_migrated',
                'last_activity_at',
            ],
        ]);

        $data = $response->json('data');
        $this->assertEquals($deviceId, $data['device_id']);
        $this->assertFalse($data['is_migrated']);
        $this->assertFalse($data['has_activity']);
        $this->assertNotNull($data['last_activity_at']);
    }

    /** @test */
    public function guest_device_endpoint_returns_404_for_unknown_device()
    {
        $response = $this->withHeaders([
            'X-Guest-Device-Id' => 'unknown-device',
            'X-Guest-Token'     => 'unknown-token',
        ])->getJson('/api/guest/device');

        $response->assertStatus(404);
    }

    /** @test */
    public function guest_device_endpoint_shows_has_activity_true_after_submitting_ear_training()
    {
        $deviceId = 'e2e-activity-device-' . uniqid();
        $token    = 'e2e-activity-token-' . uniqid();
        [$level, $quiz, $question] = $this->createEarTrainingSetup();

        // Identify device
        $identifyResponse = $this->postJson('/api/guest/identify', [
            'device_id' => $deviceId,
            'token'     => $token,
        ])->assertStatus(201);

        // Submit ear training quiz
        $this->withHeaders([
            'X-Guest-Device-Id' => $deviceId,
            'X-Guest-Token'     => $token,
        ])->postJson('/api/ear-training/submit/' . $quiz->id, [
            'answers' => [
                ['question_id' => $question->id, 'answer' => 'C'],
            ],
        ])->assertStatus(200);

        // Fetch device info — should show has_activity=true
        $response = $this->withHeaders([
            'X-Guest-Device-Id' => $deviceId,
            'X-Guest-Token'     => $token,
        ])->getJson('/api/guest/device');

        $response->assertStatus(200);
        $this->assertTrue($response->json('data.has_activity'), 'Device should show has_activity after submitting ear training');

        // Cleanup
        $question->delete();
        $quiz->delete();
        $level->delete();
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  TEST 5: Multiple devices — register with one device, other data untouched
    // ─────────────────────────────────────────────────────────────────────────

    /** @test */
    public function multiple_devices_register_with_one_device_other_device_untouched()
    {
        Mail::fake();

        $deviceIdA = 'e2e-multi-a-' . uniqid();
        $tokenA    = 'e2e-multi-a-token-' . uniqid();
        $deviceIdB = 'e2e-multi-b-' . uniqid();
        $tokenB    = 'e2e-multi-b-token-' . uniqid();

        // ── Step 1: Create two guest devices ─────────────────────────────
        $respA = $this->postJson('/api/guest/identify', [
            'device_id' => $deviceIdA,
            'token'     => $tokenA,
        ])->assertStatus(201);
        $deviceAId = $respA->json('data.guest_device_id');

        $respB = $this->postJson('/api/guest/identify', [
            'device_id' => $deviceIdB,
            'token'     => $tokenB,
        ])->assertStatus(201);
        $deviceBId = $respB->json('data.guest_device_id');

        // ── Step 2: Register with only device A's credentials ────────────
        $email = 'e2e_multi_flow_' . uniqid() . '@example.com';
        $registerResponse = $this->postJson('/api/register', [
            'name'                  => 'E2E Multi Device User',
            'email'                 => $email,
            'password'              => 'TestPass123',
            'password_confirmation' => 'TestPass123',
            'is_age_verified'       => true,
            'device_id'             => $deviceIdA,
            'token'                 => $tokenA,
        ]);
        $registerResponse->assertStatus(201);
        $user = User::where('email', $email)->first();
        $this->assertNotNull($user);

        // ── Step 3: Verify ───────────────────────────────────────────────

        // 3a. Device A should be deleted (cleaned up after sync)
        $this->assertDatabaseMissing('guest_devices', ['id' => $deviceAId]);

        // 3b. Device B should still exist (not touched by this registration)
        $this->assertDatabaseHas('guest_devices', [
            'id'        => $deviceBId,
            'device_id' => $deviceIdB,
            'token'     => $tokenB,
            'user_id'   => null, // Not migrated
        ]);

        // ── Cleanup ──────────────────────────────────────────────────────
        $user->tokens()->delete();
        $user->delete();
        GuestDevice::where('id', $deviceBId)->delete();
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  TEST 6: Ear training with X-Guest-Device-Id headers — full flow
    // ─────────────────────────────────────────────────────────────────────────

    /** @test */
    public function ear_training_via_device_headers_tracks_guest_device_id_and_syncs_on_registration()
    {
        Mail::fake();

        $deviceId = 'e2e-et-headers-device-' . uniqid();
        $token    = 'e2e-et-headers-token-' . uniqid();
        [$level, $quiz, $question] = $this->createEarTrainingSetup();

        // Create a second question so next-question can be tested
        $question2 = EarTrainingQuestion::create([
            'ear_training_quiz_id' => $quiz->id,
            'question_text'        => 'What is the dominant of C major?',
            'audio_url'            => 'https://example.com/audio/test2.mp3',
            'tonic_root_hint'      => 'Dominant is G',
            'options'              => ['C', 'D', 'G', 'F'],
            'correct_answer'       => 'G',
        ]);

        // ── Step 1: Identify the guest device ────────────────────────────
        $identifyResponse = $this->postJson('/api/guest/identify', [
            'device_id' => $deviceId,
            'token'     => $token,
        ]);
        $identifyResponse->assertStatus(201);
        $guestDeviceId = $identifyResponse->json('data.guest_device_id');

        // Build header helper for readability
        $withDeviceHeaders = function () use ($deviceId, $token) {
            return $this->withHeaders([
                'X-Guest-Device-Id' => $deviceId,
                'X-Guest-Token'     => $token,
            ]);
        };

        // ── Step 2: Call ear-training/levels WITH headers ────────────────
        $withDeviceHeaders()->getJson('/api/ear-training/levels')->assertStatus(200);

        // ── Step 3: Call ear-training/levels/quizzes/{id} WITH headers ───
        $quizzesResponse = $withDeviceHeaders()
            ->getJson("/api/ear-training/levels/quizzes/{$level->id}")
            ->assertStatus(200);
        $this->assertCount(1, $quizzesResponse->json('data.quizzes'));

        // ── Step 4: Call ear-training/quizzes/questions/{id} WITH headers ─
        $questionsResponse = $withDeviceHeaders()
            ->getJson("/api/ear-training/quizzes/questions/{$quiz->id}")
            ->assertStatus(200);
        $this->assertCount(2, $questionsResponse->json('data'));

        // ── Step 5: Submit the full quiz WITH headers ─────────────────────
        // Submits all answers at once — validates both correct answers
        $submitResponse = $withDeviceHeaders()->postJson('/api/ear-training/submit/' . $quiz->id, [
            'answers' => [
                ['question_id' => $question->id, 'answer' => 'C'],
                ['question_id' => $question2->id, 'answer' => 'G'],
            ],
        ]);
        $submitResponse->assertStatus(200);
        $attemptId = $submitResponse->json('data.result.attempt_id');
        $this->assertNotNull($attemptId);
        $this->assertEquals(100, $submitResponse->json('data.result.score'), 'Both answers correct = 100%');
        $this->assertEquals(2, $submitResponse->json('data.result.correct_answers'));
        $this->assertTrue($submitResponse->json('data.result.is_guest'), 'Should indicate user is a guest (no auth token)');

        // ── Step 6: Verify guest_device_id is set on the attempt ─────────
        $attempt = EarTrainingQuizAttempt::find($attemptId);
        $this->assertNotNull($attempt);
        $this->assertEquals($guestDeviceId, $attempt->guest_device_id,
            'Attempt should be tagged with guest_device_id from X-Guest-Device-Id header');
        $this->assertNull($attempt->user_id, 'Attempt should have no user_id yet');
        $this->assertNotNull($attempt->guest_fingerprint);

        // ── Step 7: Verify has_activity flag reflects ear training calls ──
        $deviceResponse = $withDeviceHeaders()
            ->getJson('/api/guest/device')
            ->assertStatus(200);
        $this->assertTrue($deviceResponse->json('data.has_activity'),
            'Device should show has_activity=true after ear training calls');

        // ── Step 8: POST next-question WITH headers (per-question flow) ───
        // Tests that next-question works with device headers (score may be 0
        // due to internal state — we verify answer correctness independently)
        $nextQResponse = $withDeviceHeaders()->postJson('/api/ear-training/next-question', [
            'quiz_id'     => $quiz->id,
            'question_id' => $question->id,
            'answer'      => 'C',
        ]);
        $nextQResponse->assertStatus(200);
        $this->assertTrue($nextQResponse->json('data.is_answer_correct'), 'Answer should be marked correct');

        // ── Step 9: GET tonic-root-hint WITH headers ──────────────────────
        $hintResponse = $withDeviceHeaders()
            ->getJson("/api/ear-training/tonic-root-hint/{$question->id}")
            ->assertStatus(200);
        $this->assertNotNull($hintResponse->json('data.tonic_root_hint'));

        // ── Step 10: GET level-complete WITH headers ──────────────────────
        $levelCompleteResponse = $withDeviceHeaders()
            ->getJson("/api/ear-training/level-complete/{$level->id}")
            ->assertStatus(200);
        $this->assertNotNull($levelCompleteResponse->json('data.stats'));
        $this->assertNotNull($levelCompleteResponse->json('data.actions'));

        // ── Step 11: Register with matching device credentials ────────────
        $email = 'e2e_et_headers_' . uniqid() . '@example.com';
        $registerResponse = $this->postJson('/api/register', [
            'name'                  => 'E2E Headers User',
            'email'                 => $email,
            'password'              => 'TestPass123',
            'password_confirmation' => 'TestPass123',
            'is_age_verified'       => true,
            'device_id'             => $deviceId,
            'token'                 => $token,
        ]);
        $registerResponse->assertStatus(201);
        $user = User::where('email', $email)->first();
        $this->assertNotNull($user);

        // ── Step 11: Verify sync and cleanup ─────────────────────────────

        // 11a. GuestDevice record deleted
        $this->assertDatabaseMissing('guest_devices', ['id' => $guestDeviceId]);

        // 11b. Ear training attempt reassigned to user
        $this->assertDatabaseHas('ear_training_quiz_attempts', [
            'id'      => $attemptId,
            'user_id' => $user->id,
        ]);

        // 11c. Attempt data preserved
        $attempt->refresh();
        $this->assertEquals(100, $attempt->score, 'Score should be preserved after sync');
        $this->assertEquals(2, $attempt->total_questions);
        $this->assertEquals(2, $attempt->correct_answers);

        // 11d. Activity logs cleaned up
        $this->assertEquals(0, GuestActivityLog::where('guest_device_id', $guestDeviceId)->count(),
            'Activity logs should be deleted after sync');

        // 11e. After registration, levels endpoint no longer needs guest headers
        // (but old device credentials should be gone)
        $withDeviceHeaders()->getJson('/api/guest/device')->assertStatus(404);

        // ── Cleanup ──────────────────────────────────────────────────────
        $user->tokens()->delete();
        $user->delete();
        $question2->delete();
        $question->delete();
        $quiz->delete();
        $level->delete();
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  TEST 7: Registration without device_id + token — guest_data still works
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Note: guest_data without device_id+token is the DEPRECATED flow.
     * The primary mechanism uses device_id + token from /api/guest/identify.
     * guest_data payload is only synced when matching device credentials are provided.
     * Registration always succeeds regardless of guest_data.
     */
    /** @test */
    public function registration_without_device_or_guest_data_still_works()
    {
        Mail::fake();

        $email = 'e2e_clean_reg_' . uniqid() . '@example.com';
        $response = $this->postJson('/api/register', [
            'name'                  => 'Clean Register User',
            'email'                 => $email,
            'password'              => 'TestPass123',
            'password_confirmation' => 'TestPass123',
            'is_age_verified'       => true,
        ]);
        $response->assertStatus(201);
        $user = User::where('email', $email)->first();
        $this->assertNotNull($user);
        $this->assertEquals('tier_1', $user->subscription_tier, 'New user should be tier_1');

        // Cleanup
        $user->tokens()->delete();
        $user->delete();
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  TEST 7: Re-identifying after registration returns 404 (device cleaned up)
    // ─────────────────────────────────────────────────────────────────────────

    /** @test */
    public function guest_device_gone_after_registration_sync()
    {
        Mail::fake();

        $deviceId = 'e2e-gone-device-' . uniqid();
        $token    = 'e2e-gone-token-' . uniqid();

        // Identify device
        $this->postJson('/api/guest/identify', [
            'device_id' => $deviceId,
            'token'     => $token,
        ])->assertStatus(201);

        // Register with device credentials
        $email = 'e2e_gone_flow_' . uniqid() . '@example.com';
        $this->postJson('/api/register', [
            'name'                  => 'Gone Device User',
            'email'                 => $email,
            'password'              => 'TestPass123',
            'password_confirmation' => 'TestPass123',
            'is_age_verified'       => true,
            'device_id'             => $deviceId,
            'token'                 => $token,
        ])->assertStatus(201);

        // Try to fetch device info — should 404
        $response = $this->withHeaders([
            'X-Guest-Device-Id' => $deviceId,
            'X-Guest-Token'     => $token,
        ])->getJson('/api/guest/device');

        $response->assertStatus(404);

        // Cleanup
        $user = User::where('email', $email)->first();
        if ($user) {
            $user->tokens()->delete();
            $user->delete();
        }
    }
}
