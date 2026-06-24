<?php

use App\Models\User;
use App\Models\GuestDevice;
use App\Models\Learning;
use App\Models\LearningUserProgress;
use App\Models\EarTrainingLevel;
use App\Models\EarTrainingQuiz;
use App\Models\EarTrainingQuestion;
use App\Models\EarTrainingQuizAttempt;
use App\Models\QuizAttempt;
use App\Models\UserPreference;
use App\Models\GuestActivityLog;
use App\Services\GuestDeviceSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->service = app(GuestDeviceSyncService::class);
});

/* ======================================================================
 * GuestDeviceSyncService::sync()
 * ====================================================================== */

test('sync migrates guest learning progress to user', function () {
    $user = User::factory()->create();
    $device = GuestDevice::create([
        'device_id'         => 'test-device-lp',
        'token'             => 'test-token-lp',
        'guest_fingerprint' => 'test-fp-1',
        'last_activity_at'  => now(),
    ]);
    $learning = Learning::create([
        'title'        => 'Test Learning',
        'category'     => 'lesson',
        'slug'         => 'test-learning-lp',
        'description'  => 'Test',
        'is_published' => true,
    ]);

    $this->service->sync($user, $device, [
        'learning_progress' => [
            ['learning_id' => $learning->id, 'is_completed' => true],
        ],
        'preferences' => [],
    ]);

    $this->assertDatabaseHas('learning_user_progress', [
        'user_id'      => $user->id,
        'learning_id'  => $learning->id,
        'is_completed' => true,
    ]);

    $this->assertDatabaseMissing('guest_devices', ['id' => $device->id]);
});

test('sync reassigns ear training attempts by fingerprint', function () {
    $user = User::factory()->create();
    $device = GuestDevice::create([
        'device_id'         => 'test-device-et',
        'token'             => 'test-token-et',
        'guest_fingerprint' => 'et-reassign-fp',
        'last_activity_at'  => now(),
    ]);

    $level = EarTrainingLevel::create([
        'level'             => 'beginner',
        'short_description' => 'Test',
        'description'       => 'Test',
        'status'            => 'published',
    ]);
    $quiz = EarTrainingQuiz::create([
        'ear_training_level_id' => $level->id,
        'title'                 => 'Test Quiz',
        'description'           => 'Test',
        'status'                => 'published',
    ]);
    $attempt = EarTrainingQuizAttempt::create([
        'guest_fingerprint'    => 'et-reassign-fp',
        'user_id'              => null,
        'ear_training_quiz_id' => $quiz->id,
        'total_questions'      => 10,
        'correct_answers'      => 5,
        'current_question_index' => 0,
        'score'                => 50,
        'status'               => 'completed',
        'answered_question_ids'  => [],
        'hint_used_question_ids' => [],
        'total_hints_used'       => 0,
    ]);

    $this->service->sync($user, $device, null);

    $this->assertDatabaseHas('ear_training_quiz_attempts', [
        'id'      => $attempt->id,
        'user_id' => $user->id,
    ]);
});

test('sync reassigns quiz attempts by fingerprint', function () {
    $user = User::factory()->create();
    $device = GuestDevice::create([
        'device_id'         => 'test-device-qa',
        'token'             => 'test-token-qa',
        'guest_fingerprint' => 'quiz-reassign-fp',
        'last_activity_at'  => now(),
    ]);

    $learning = Learning::create([
        'title'        => 'Quiz Test Learning',
        'category'     => 'lesson',
        'slug'         => 'quiz-test-learning-' . time(),
        'description'  => 'Test',
        'is_published' => true,
    ]);
    $quiz = \App\Models\Quiz::create([
        'learning_id' => $learning->id,
        'status'      => 'published',
    ]);

    $attempt = QuizAttempt::create([
        'guest_fingerprint'    => 'quiz-reassign-fp',
        'user_id'              => null,
        'learning_id'          => $learning->id,
        'quiz_id'              => $quiz->id,
        'total_questions'      => 5,
        'attempted_questions'  => 5,
        'correct_answers'      => 3,
        'score'                => 60,
        'answers_data'         => [],
    ]);

    $this->assertNotNull($attempt->attempt_id, 'QuizAttempt must have attempt_id after creation');

    $this->service->sync($user, $device, null);

    // QuizAttempt uses attempt_id as primary key, not id
    $this->assertDatabaseHas('quiz_attempts', [
        'attempt_id' => $attempt->attempt_id,
        'user_id'    => $user->id,
    ]);
});

test('sync migrates user preferences', function () {
    $user = User::factory()->create();
    $device = GuestDevice::create([
        'device_id'         => 'test-device-prefs',
        'token'             => 'test-token-prefs',
        'guest_fingerprint' => 'prefs-fp',
        'last_activity_at'  => now(),
    ]);

    $this->service->sync($user, $device, [
        'learning_progress' => [],
        'preferences' => [
            'bpm'   => '120',
            'theme' => 'dark',
            'nested' => ['key' => 'value'],
        ],
    ]);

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

    $pref = UserPreference::where('user_id', $user->id)->where('key', 'nested')->first();
    expect(json_decode($pref->value, true))->toBe(['key' => 'value']);
});

test('sync does not duplicate existing quiz attempts', function () {
    $user = User::factory()->create();
    $device = GuestDevice::create([
        'device_id'         => 'test-device-nd',
        'token'             => 'test-token-nd',
        'guest_fingerprint' => 'no-dup-fp',
        'last_activity_at'  => now(),
    ]);

    $level = EarTrainingLevel::create([
        'level'             => 'beginner',
        'short_description' => 'Test',
        'description'       => 'Test',
        'status'            => 'published',
    ]);
    $quiz = EarTrainingQuiz::create([
        'ear_training_level_id' => $level->id,
        'title'                 => 'Test Quiz',
        'description'           => 'Test',
        'status'                => 'published',
    ]);

    EarTrainingQuizAttempt::create([
        'ear_training_quiz_id'   => $quiz->id,
        'user_id'                => $user->id,
        'guest_fingerprint'      => null,
        'total_questions'        => 10,
        'correct_answers'        => 8,
        'current_question_index' => 0,
        'score'                  => 80,
        'status'                 => 'completed',
        'answered_question_ids'  => [],
        'hint_used_question_ids' => [],
        'total_hints_used'       => 0,
    ]);

    $this->service->sync($user, $device, [
        'ear_training_progress' => [
            ['ear_training_quiz_id' => $quiz->id, 'score' => 100, 'status' => 'completed'],
        ],
        'learning_progress' => [],
        'preferences'       => [],
    ]);

    $this->assertEquals(
        1,
        EarTrainingQuizAttempt::where('user_id', $user->id)->where('ear_training_quiz_id', $quiz->id)->count()
    );
});

test('sync cleans up guest activity logs', function () {
    $user = User::factory()->create();
    $device = GuestDevice::create([
        'device_id'         => 'test-device-cl',
        'token'             => 'test-token-cl',
        'guest_fingerprint' => 'cleanup-fp',
        'last_activity_at'  => now(),
    ]);

    $device->activityLogs()->create([
        'session_id' => 'test-session-1',
        'url'        => '/api/learnings',
        'endpoint'   => '/api/learnings',
        'method'     => 'GET',
    ]);
    $device->activityLogs()->create([
        'session_id' => 'test-session-2',
        'url'        => '/api/ear-training/levels',
        'endpoint'   => '/api/ear-training/levels',
        'method'     => 'GET',
    ]);

    $this->service->sync($user, $device, null);

    $this->assertEquals(
        0,
        GuestActivityLog::where('guest_device_id', $device->id)->count()
    );

    $this->assertDatabaseMissing('guest_devices', ['id' => $device->id]);
});

test('sync handles null guest data gracefully', function () {
    $user = User::factory()->create();
    $device = GuestDevice::create([
        'device_id'         => 'test-device-null',
        'token'             => 'test-token-null',
        'guest_fingerprint' => 'null-data-fp',
        'last_activity_at'  => now(),
    ]);

    $this->service->sync($user, $device, null);

    $this->assertDatabaseMissing('guest_devices', ['id' => $device->id]);
});

test('sync handles empty guest data gracefully', function () {
    $user = User::factory()->create();
    $device = GuestDevice::create([
        'device_id'         => 'test-device-empty',
        'token'             => 'test-token-empty',
        'guest_fingerprint' => 'empty-data-fp',
        'last_activity_at'  => now(),
    ]);

    $this->service->sync($user, $device, []);

    $this->assertDatabaseMissing('guest_devices', ['id' => $device->id]);
});

test('sync cleans up device even with empty guest data', function () {
    $user = User::factory()->create();
    $device = GuestDevice::create([
        'device_id'         => 'test-device-tx',
        'token'             => 'test-token-tx',
        'guest_fingerprint' => 'tx-fp',
        'last_activity_at'  => now(),
    ]);

    $this->service->sync($user, $device, [
        'learning_progress' => [],
        'preferences'       => [],
    ]);

    $this->assertDatabaseMissing('guest_devices', ['id' => $device->id]);
});
