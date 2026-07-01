<?php

namespace Tests\Feature\Guest;

use App\Models\GuestDevice;
use App\Models\User;
use App\Services\GuestFingerprintService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Laravel\Socialite\Facades\Socialite;
use Tests\TestCase;

/**
 * Feature tests for the SocialLoginController guest_fingerprint validation.
 *
 * The security fix ensures that when guest data is synced during social login,
 * the server recomputes the fingerprint and validates it using hash_equals()
 * before syncing. Previously, the fingerprint was not validated.
 *
 * These tests:
 *   1. Mock the Socialite provider to return fake user data (bypassing external API calls)
 *   2. Create GuestDevice records in the database
 *   3. Call /api/social/login with various guest credential combinations
 *   4. Verify the sync behavior matches expectations
 */
class SocialLoginSyncTest extends TestCase
{
    use RefreshDatabase;

    private GuestFingerprintService $fingerprintService;
    private int $createdQuizId = 0;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->fingerprintService = app(GuestFingerprintService::class);
    }

    /* ------------------------------------------------------------------
     * Helpers
     * ----------------------------------------------------------------*/

    /**
     * Mock the Socialite Google provider to return a fake user.
     */
    private function mockGoogleProvider(array $overrides = []): void
    {
        $fakeUser = new \Laravel\Socialite\Two\User();
        $fakeUser->id = $overrides['id'] ?? 'google_12345';
        $fakeUser->email = $overrides['email'] ?? 'social_test_' . uniqid() . '@example.com';
        $fakeUser->name = $overrides['name'] ?? 'Social Test User';
        $fakeUser->avatar = $overrides['avatar'] ?? null;
        $fakeUser->token = 'mock_google_token';
        $fakeUser->refreshToken = null;

        Socialite::shouldReceive('driver')
            ->with('google')
            ->andReturnSelf()
            ->shouldReceive('stateless')
            ->andReturnSelf()
            ->shouldReceive('userFromToken')
            ->once()
            ->andReturn($fakeUser);
    }

    /**
     * Create a GuestDevice with a correct HMAC fingerprint.
     */
    private function createGuestDevice(array $overrides = []): GuestDevice
    {
        $deviceId = 'social_device_' . uniqid();
        $token    = 'social_token_' . uniqid();

        $defaults = [
            'device_id'         => $deviceId,
            'token'             => $token,
            'guest_fingerprint' => $this->fingerprintService->compute($deviceId, $token),
        ];

        return GuestDevice::create(array_merge($defaults, $overrides));
    }

    /**
     * Create guest ear training data linked to a device.
     * Returns the created EarTrainingQuizAttempt for assertions.
     */
    private function createGuestData(GuestDevice $device): \App\Models\EarTrainingQuizAttempt
    {
        $level = \App\Models\EarTrainingLevel::create(['level' => 'Beginner', 'is_premium' => false]);
        $quiz  = \App\Models\EarTrainingQuiz::create([
            'ear_training_level_id' => $level->id,
            'title'                => 'Social Sync Quiz',
            'status'               => 'published',
        ]);
        $this->createdQuizId = $quiz->id;

        return \App\Models\EarTrainingQuizAttempt::create([
            'guest_device_id'      => $device->id,
            'ear_training_quiz_id' => $quiz->id,
            'total_questions'      => 10,
            'correct_answers'      => 7,
            'score'                => 70,
            'status'               => 'completed',
        ]);
    }

    /* ------------------------------------------------------------------
     * Test 1: Valid fingerprint syncs guest data
     * ----------------------------------------------------------------*/

    /** @test */
    public function social_login_syncs_guest_data_when_valid_fingerprint_provided(): void
    {
        $this->mockGoogleProvider();

        // Create a guest device with guest data
        $device = $this->createGuestDevice();
        $this->createGuestData($device);

        // Social login with correct guest credentials
        $response = $this->postJson('/api/social/login', [
            'provider'          => 'google',
            'token'             => 'mock_google_token',
            'device_id'         => $device->device_id,
            'guest_token'       => $device->token,
            'guest_fingerprint' => $device->guest_fingerprint,
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.is_new_account', true);

        // Get the created user
        $user = User::where('email', $response->json('data.user.email'))->first();
        $this->assertNotNull($user);

        // Guest data should be synced to the user
        $this->assertDatabaseHas('ear_training_quiz_attempts', [
            'ear_training_quiz_id' => $this->createdQuizId,
            'user_id'              => $user->id,
        ]);

        // Guest device should be deleted after sync
        $this->assertDatabaseMissing('guest_devices', ['id' => $device->id]);
    }

    /* ------------------------------------------------------------------
     * Test 2: Wrong fingerprint skips sync (security fix)
     * ----------------------------------------------------------------*/

    /** @test */
    public function social_login_skips_sync_when_fingerprint_is_wrong(): void
    {
        $this->mockGoogleProvider();

        // Create a guest device with guest data
        $device = $this->createGuestDevice();
        $this->createGuestData($device);

        Log::shouldReceive('warning')
            ->once()
            ->withArgs(function ($message) {
                return str_contains($message, 'fingerprint mismatch');
            });

        // Social login with WRONG fingerprint (tampered value)
        $tamperedFingerprint = 'tampered_fingerprint_value_that_does_not_match';

        $response = $this->postJson('/api/social/login', [
            'provider'          => 'google',
            'token'             => 'mock_google_token',
            'device_id'         => $device->device_id,
            'guest_token'       => $device->token,
            'guest_fingerprint' => $tamperedFingerprint,
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.is_new_account', true);

        // Get the created user
        $user = User::where('email', $response->json('data.user.email'))->first();
        $this->assertNotNull($user);

        // Guest data should NOT be synced (fingerprint validation failed)
        $this->assertDatabaseHas('ear_training_quiz_attempts', [
            'ear_training_quiz_id' => $this->createdQuizId,
            'user_id'              => null,  // still null — not synced
        ]);

        // Guest device should still exist (not deleted)
        $this->assertDatabaseHas('guest_devices', ['id' => $device->id]);
    }

    /* ------------------------------------------------------------------
     * Test 3: Social login without guest credentials still works
     * ----------------------------------------------------------------*/

    /** @test */
    public function social_login_without_guest_credentials_still_works(): void
    {
        $this->mockGoogleProvider();

        // No device credentials at all
        $response = $this->postJson('/api/social/login', [
            'provider' => 'google',
            'token'    => 'mock_google_token',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.is_new_account', true);

        // Verify user was created
        $user = User::where('email', $response->json('data.user.email'))->first();
        $this->assertNotNull($user);
        $this->assertEquals('google', $user->socialite_provider);
    }

    /** @test */
    public function social_login_without_fingerprint_does_not_sync(): void
    {
        $this->mockGoogleProvider();

        $device = $this->createGuestDevice();
        $this->createGuestData($device);

        // Provide device_id and guest_token but WITHOUT guest_fingerprint
        $response = $this->postJson('/api/social/login', [
            'provider'    => 'google',
            'token'       => 'mock_google_token',
            'device_id'   => $device->device_id,
            'guest_token' => $device->token,
            // guest_fingerprint is NOT sent
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.is_new_account', true);

        // Guest data should NOT be synced (fingerprint was missing)
        $this->assertDatabaseHas('ear_training_quiz_attempts', [
            'ear_training_quiz_id' => $this->createdQuizId,
            'user_id'              => null,
        ]);

        // Device should still exist
        $this->assertDatabaseHas('guest_devices', ['id' => $device->id]);
    }

    /* ------------------------------------------------------------------
     * Test 4: Existing account skips guest sync
     * ----------------------------------------------------------------*/

    /** @test */
    public function social_login_existing_account_skips_sync(): void
    {
        // Create an existing user
        $existingUser = User::factory()->create([
            'email' => 'existing@example.com',
        ]);

        $this->mockGoogleProvider(['email' => 'existing@example.com']);

        // Create a guest device with data
        $device = $this->createGuestDevice();
        $this->createGuestData($device);

        // Social login with existing email — should return is_new_account = false
        $response = $this->postJson('/api/social/login', [
            'provider'          => 'google',
            'token'             => 'mock_google_token',
            'device_id'         => $device->device_id,
            'guest_token'       => $device->token,
            'guest_fingerprint' => $device->guest_fingerprint,
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.is_new_account', false);

        // Guest data should NOT be synced (isNewAccount is false)
        $this->assertDatabaseHas('ear_training_quiz_attempts', [
            'ear_training_quiz_id' => $this->createdQuizId,
            'user_id'              => null,
        ]);
    }

    /* ------------------------------------------------------------------
     * Test 5: Already-migrated device skips sync
     * ----------------------------------------------------------------*/

    /** @test */
    public function social_login_with_migrated_device_skips_sync(): void
    {
        $this->mockGoogleProvider();

        $existingUser = User::factory()->create();

        // Device already migrated (user_id is set)
        $device = $this->createGuestDevice(['user_id' => $existingUser->id]);
        $this->createGuestData($device);

        // Social login with correct credentials (device is already migrated)
        $response = $this->postJson('/api/social/login', [
            'provider'          => 'google',
            'token'             => 'mock_google_token',
            'device_id'         => $device->device_id,
            'guest_token'       => $device->token,
            'guest_fingerprint' => $device->guest_fingerprint,
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.is_new_account', true);

        // Guest device should still exist (not deleted because sync wasn't called)
        $this->assertDatabaseHas('guest_devices', ['id' => $device->id]);
    }

    /* ------------------------------------------------------------------
     * Test 6: Missing device_id skips sync
     * ----------------------------------------------------------------*/

    /** @test */
    public function social_login_without_device_id_does_not_sync(): void
    {
        $this->mockGoogleProvider();

        $device = $this->createGuestDevice();
        $this->createGuestData($device);

        // Only send guest_token and guest_fingerprint, but NOT device_id
        $response = $this->postJson('/api/social/login', [
            'provider'          => 'google',
            'token'             => 'mock_google_token',
            'guest_token'       => $device->token,
            'guest_fingerprint' => $device->guest_fingerprint,
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.is_new_account', true);

        // No sync should happen
        $this->assertDatabaseHas('ear_training_quiz_attempts', [
            'ear_training_quiz_id' => $this->createdQuizId,
            'user_id'              => null,
        ]);
    }

    /* ------------------------------------------------------------------
     * Test 7: Facebook provider also validates fingerprint
     * ----------------------------------------------------------------*/

    /** @test */
    public function social_login_facebook_validates_fingerprint(): void
    {
        // Mock Facebook provider
        $fakeUser = new \Laravel\Socialite\Two\User();
        $fakeUser->id = 'fb_67890';
        $fakeUser->email = 'fb_test_' . uniqid() . '@example.com';
        $fakeUser->name = 'FB Test User';
        $fakeUser->avatar = null;
        $fakeUser->token = 'mock_fb_token';
        $fakeUser->refreshToken = null;

        Socialite::shouldReceive('driver')
            ->with('facebook')
            ->andReturnSelf()
            ->shouldReceive('stateless')
            ->andReturnSelf()
            ->shouldReceive('userFromToken')
            ->once()
            ->andReturn($fakeUser);

        $device = $this->createGuestDevice();
        $this->createGuestData($device);

        // Social login with WRONG fingerprint
        $response = $this->postJson('/api/social/login', [
            'provider'          => 'facebook',
            'token'             => 'mock_fb_token',
            'device_id'         => $device->device_id,
            'guest_token'       => $device->token,
            'guest_fingerprint' => 'wrong_fingerprint',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.is_new_account', true);

        // Guest data should NOT be synced (fingerprint validation failed)
        $this->assertDatabaseHas('ear_training_quiz_attempts', [
            'ear_training_quiz_id' => $this->createdQuizId,
            'user_id'              => null,
        ]);
    }

    /* ------------------------------------------------------------------
     * Test 8: Invalid provider returns validation error
     * ----------------------------------------------------------------*/

    /** @test */
    public function social_login_with_invalid_provider_returns_422(): void
    {
        $response = $this->postJson('/api/social/login', [
            'provider' => 'invalid_provider',
            'token'    => 'some_token',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['provider']);
    }

    /* ------------------------------------------------------------------
     * Test 9: Empty guest_fingerprint field skips sync
     * ----------------------------------------------------------------*/

    /** @test */
    public function social_login_with_empty_guest_fingerprint_skips_sync(): void
    {
        $this->mockGoogleProvider();

        $device = $this->createGuestDevice();
        $this->createGuestData($device);

        // Send device_id and guest_token but empty guest_fingerprint
        $response = $this->postJson('/api/social/login', [
            'provider'          => 'google',
            'token'             => 'mock_google_token',
            'device_id'         => $device->device_id,
            'guest_token'       => $device->token,
            'guest_fingerprint' => '',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.is_new_account', true);

        // No sync should happen
        $this->assertDatabaseHas('ear_training_quiz_attempts', [
            'ear_training_quiz_id' => $this->createdQuizId,
            'user_id'              => null,
        ]);
    }
}
