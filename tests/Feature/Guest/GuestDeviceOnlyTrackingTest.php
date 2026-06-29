<?php

namespace Tests\Feature\Guest;

use App\Models\EarTrainingQuizAttempt;
use App\Models\GuestDevice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Helpers\EarTrainingTestHelpers;
use Tests\TestCase;
use Database\Seeders\GuestAccessSettingSeeder;

class GuestDeviceOnlyTrackingTest extends TestCase
{
    use RefreshDatabase, EarTrainingTestHelpers;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(GuestAccessSettingSeeder::class);
    }

    public function test_guest_without_device_headers_cannot_track_attempts()
    {
        $level = $this->createLevelWithQuizzes(1, 2, ['level' => 'beginner']);
        $quiz = $level->quizzes->first();
        $questionId = $quiz->questions->first()->id;

        // Try to start a quiz WITHOUT device headers
        $response = $this->postJson("/api/ear-training/next-question", [
            'ear_training_quiz_id' => $quiz->id,
            'is_first_question'    => true,
            'current_question_index' => 0,
        ]);

        $response->assertStatus(200);
        
        // Should not have created any tracked attempt
        $this->assertEquals(0, EarTrainingQuizAttempt::count());
        
        // Fetch levels -> should be not-started
        $response = $this->getJson('/api/ear-training/levels');
        $this->assertEquals('not-started', $response->json('data.levels.0.status'));
    }

    public function test_guest_with_device_headers_can_track_attempts()
    {
        $level = $this->createLevelWithQuizzes(1, 2, ['level' => 'beginner']);
        $quiz = $level->quizzes->first();
        
        // Create a guest device first (simulating POST /api/guest/identify)
        $device = GuestDevice::create([
            'device_id' => 'dev_123',
            'token'     => 'token_123',
        ]);

        // Start a quiz WITH device headers
        $response = $this->withHeaders([
            'X-Guest-Device-Id' => 'dev_123',
            'X-Guest-Token'     => 'token_123',
        ])->postJson("/api/ear-training/next-question", [
            'ear_training_quiz_id' => $quiz->id,
            'is_first_question'    => true,
            'current_question_index' => 0,
        ]);

        $response->assertStatus(200);
        
        // Should have created an attempt linked to the device
        $this->assertEquals(1, EarTrainingQuizAttempt::count());
        $attempt = EarTrainingQuizAttempt::first();
        $this->assertEquals($device->id, $attempt->guest_device_id);
        $this->assertNull($attempt->user_id);
        
        // Fetch levels -> should show the attempt progress
        $response = $this->withHeaders([
            'X-Guest-Device-Id' => 'dev_123',
            'X-Guest-Token'     => 'token_123',
        ])->getJson('/api/ear-training/levels');
        
        $this->assertEquals(1, $response->json('data.overall_progress.answered'));
    }

    public function test_guest_registration_syncs_data_and_cleans_device()
    {
        // 1. Create a guest device
        $device = GuestDevice::create([
            'device_id' => 'dev_sync_123',
            'token'     => 'token_sync_123',
        ]);

        // 2. Create some guest data linked to this device
        EarTrainingQuizAttempt::create([
            'ear_training_quiz_id' => 1,
            'guest_device_id'      => $device->id,
            'total_questions'      => 10,
            'correct_answers'      => 5,
            'current_question_index' => 5,
            'score'                => 50,
            'status'               => 'in_progress',
        ]);

        // 3. Register user with this device_id and token
        $registerData = [
            'name'                  => 'Test User',
            'email'                 => 'testsync@example.com',
            'password'              => 'Password123!',
            'password_confirmation' => 'Password123!',
            'is_age_verified'       => true,
            'device_id'             => 'dev_sync_123',
            'token'                 => 'token_sync_123',
        ];

        $response = $this->postJson('/api/auth/register', $registerData);
        $response->assertStatus(201);
        
        // Verify guest_synced flag is true
        $this->assertTrue($response->json('data.guest_synced'));
        
        $userId = $response->json('data.user.id');

        // 4. Verify data was synced
        $attempt = EarTrainingQuizAttempt::first();
        $this->assertEquals($userId, $attempt->user_id);
        $this->assertEquals($device->id, $attempt->guest_device_id); // Kept for audit

        // 5. Verify the device record is cleaned up (deleted)
        $this->assertNull(GuestDevice::find($device->id));
    }
}
