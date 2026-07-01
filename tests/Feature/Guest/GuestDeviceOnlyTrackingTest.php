<?php

namespace Tests\Feature\Guest;

use App\Models\EarTrainingQuizAttempt;
use App\Models\GuestDevice;
use App\Models\User;
use App\Services\GuestFingerprintService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Helpers\EarTrainingTestHelpers;
use Tests\TestCase;
use Database\Seeders\GuestAccessSettingSeeder;

class GuestDeviceOnlyTrackingTest extends TestCase
{
    use RefreshDatabase, EarTrainingTestHelpers;

    private GuestFingerprintService $fingerprintService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fingerprintService = app(GuestFingerprintService::class);
        $this->seed(GuestAccessSettingSeeder::class);
    }

    /**
     * Compute the correct HMAC fingerprint for a given device_id and token.
     */
    private function fp(string $deviceId, string $token): string
    {
        return $this->fingerprintService->compute($deviceId, $token);
    }

    public function test_guest_without_device_headers_cannot_track_attempts()
    {
        $level = $this->createLevelWithQuizzes(1, 2, ['level' => 'beginner']);
        $quiz = $level->quizzes->first();
        $questionId = $quiz->questions->first()->id;

        // Try to start a quiz WITHOUT device headers
        // This should be rejected by the middleware since guest headers are required
        $response = $this->postJson("/api/ear-training/next-question", [
            'quiz_id'     => $quiz->id,
            'question_id' => $questionId,
            'answer'      => null,
        ]);

        // The middleware requires all 3 guest headers — unauthenticated requests without
        // them should get 422, not 200
        $response->assertStatus(422);
        
        // Should not have created any tracked attempt
        $this->assertEquals(0, EarTrainingQuizAttempt::count());
    }

    public function test_guest_with_device_headers_can_track_attempts()
    {
        $level = $this->createLevelWithQuizzes(1, 2, ['level' => 'beginner']);
        $quiz = $level->quizzes->first();
        
        $deviceId = 'dev_123';
        $token    = 'token_123';
        $fingerprint = $this->fp($deviceId, $token);

        // Create a guest device with correct HMAC fingerprint
        $device = GuestDevice::create([
            'device_id'         => $deviceId,
            'token'             => $token,
            'guest_fingerprint' => $fingerprint,
        ]);

        $questionId = $quiz->questions->first()->id;

        // Start a quiz WITH all 3 guest headers
        $response = $this->withHeaders([
            'X-Guest-Device-Id'    => $deviceId,
            'X-Guest-Token'        => $token,
            'X-Guest-Fingerprint'  => $fingerprint,
        ])->postJson("/api/ear-training/next-question", [
            'quiz_id'     => $quiz->id,
            'question_id' => $questionId,
            'answer'      => 0,
        ]);

        $response->assertStatus(200);
        
        // Should have created an attempt linked to the device
        $this->assertEquals(1, EarTrainingQuizAttempt::count());
        $attempt = EarTrainingQuizAttempt::first();
        $this->assertEquals($device->id, $attempt->guest_device_id);
        $this->assertNull($attempt->user_id);
        
        // Fetch levels -> should show the attempt progress (1 question answered)
        $response = $this->withHeaders([
            'X-Guest-Device-Id'    => $deviceId,
            'X-Guest-Token'        => $token,
            'X-Guest-Fingerprint'  => $fingerprint,
        ])->getJson('/api/ear-training/levels');
        
        $this->assertEquals(1, $response->json('data.overall_progress.answered'));
    }

    public function test_guest_registration_syncs_data_and_cleans_device()
    {
        $deviceId = 'dev_sync_123';
        $token    = 'token_sync_123';
        $fingerprint = $this->fp($deviceId, $token);

        // 1. Create a guest device with correct HMAC fingerprint
        $device = GuestDevice::create([
            'device_id'         => $deviceId,
            'token'             => $token,
            'guest_fingerprint' => $fingerprint,
        ]);

        // 2. Create a level + quiz + attempt linked to this device
        $level = \App\Models\EarTrainingLevel::create([
            'level' => 'Beginner',
            'is_premium' => false,
            'status' => 'published',
        ]);
        $quiz = \App\Models\EarTrainingQuiz::create([
            'ear_training_level_id' => $level->id,
            'title' => 'Test Sync Quiz',
            'status' => 'published',
        ]);

        EarTrainingQuizAttempt::create([
            'ear_training_quiz_id' => $quiz->id,
            'guest_device_id'      => $device->id,
            'total_questions'      => 10,
            'correct_answers'      => 5,
            'current_question_index' => 5,
            'score'                => 50,
            'status'               => 'in_progress',
        ]);

        // 3. Register user with all three guest credentials
        $registerData = [
            'name'                  => 'Test User',
            'email'                 => 'testsync@example.com',
            'password'              => 'Password123!',
            'password_confirmation' => 'Password123!',
            'is_age_verified'       => true,
            'device_id'             => $deviceId,
            'token'                 => $token,
            'guest_fingerprint'     => $fingerprint,
        ];

        $response = $this->postJson('/api/register', $registerData);
        $response->assertStatus(201);
        
        // Verify guest_synced flag is true
        $this->assertTrue($response->json('data.guest_synced'));
        
        $userId = $response->json('data.user.id');

        // 4. Verify data was synced — user_id is set on the attempt
        $attempt = EarTrainingQuizAttempt::first();
        $this->assertEquals($userId, $attempt->user_id);

        // guest_device_id is nulled by cleanupGuestData() before the device
        // is deleted to prevent cascadeOnDelete from removing reassigned data.
        $this->assertNull($attempt->guest_device_id);

        // 5. Verify the device record is cleaned up (deleted)
        $this->assertNull(GuestDevice::find($device->id));
    }
}
