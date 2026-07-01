<?php

namespace Tests\Feature\Guest;

use App\Models\EarTrainingLevel;
use App\Models\EarTrainingQuiz;
use App\Models\EarTrainingQuizAttempt;
use App\Models\GuestDevice;
use App\Models\User;
use App\Services\GuestFingerprintService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Edge case tests for the guest device system.
 *
 * Covers:
 *   - Duplicate device identification (same device_id returns existing)
 *   - Migrated device reuse (409 from middleware)
 *   - Token conflict resolution (same token, different device_id)
 *   - Duplicate registration attempt (already migrated device)
 *   - Missing/invalid headers
 *
 * All fingerprints are computed server-side using HMAC-SHA256 of
 * device_id|token with APP_KEY as the secret. Tests use the trait
 * to compute the correct fingerprint for each device.
 */
class GuestEdgeCaseTest extends TestCase
{
    use RefreshDatabase;

    private GuestFingerprintService $fingerprintService;

    /* ------------------------------------------------------------------
     * Helpers
     * ----------------------------------------------------------------*/

    /**
     * Compute the correct HMAC fingerprint for a given device_id and token.
     */
    private function fp(string $deviceId, string $token): string
    {
        return $this->fingerprintService->compute($deviceId, $token);
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->fingerprintService = app(GuestFingerprintService::class);
    }

    /* ------------------------------------------------------------------
     * Duplicate device
     * ----------------------------------------------------------------*/

    /** @test */
    public function identifying_with_same_device_id_returns_existing_record(): void
    {
        // First identify creates the device
        $response1 = $this->postJson('/api/guest/identify', [
            'device_id' => 'same_device_1',
            'token'     => 'token_for_device_1',
        ]);
        $response1->assertStatus(201);
        $deviceId1 = $response1->json('data.guest_device_id');
        $fingerprint1 = $response1->json('data.guest_fingerprint');

        // Second identify with same device_id returns existing
        $response2 = $this->postJson('/api/guest/identify', [
            'device_id' => 'same_device_1',
            'token'     => 'token_for_device_1',
        ]);
        $response2->assertStatus(200);
        $this->assertEquals($deviceId1, $response2->json('data.guest_device_id'));
        $this->assertEquals($fingerprint1, $response2->json('data.guest_fingerprint'));
        $this->assertFalse($response2->json('data.is_new'));
    }

    /** @test */
    public function identifying_with_same_device_and_new_token_returns_403(): void
    {
        $this->postJson('/api/guest/identify', [
            'device_id' => 'device_token_update',
            'token'     => 'original_token',
        ])->assertStatus(201);

        // Same device_id, different token → identity mismatch
        $response = $this->postJson('/api/guest/identify', [
            'device_id' => 'device_token_update',
            'token'     => 'updated_token',
        ]);
        $response->assertStatus(403);
    }

    /* ------------------------------------------------------------------
     * Token conflict — same token, different device_id
     * ----------------------------------------------------------------*/

    /** @test */
    public function same_token_with_different_device_id_returns_409(): void
    {
        // First device gets the token
        $this->postJson('/api/guest/identify', [
            'device_id' => 'device_a',
            'token'     => 'shared_token',
        ])->assertStatus(201);

        // Second device with same token but different device_id → token conflict
        // With HMAC-based fingerprints, the fingerprint will be different
        // (derived from different device_id), so the token lookup triggers 409.
        $response = $this->postJson('/api/guest/identify', [
            'device_id' => 'device_b',
            'token'     => 'shared_token',
        ]);
        $response->assertStatus(409);
        $this->assertStringContainsString('token is already registered', $response->json('message'));
    }

    /* ------------------------------------------------------------------
     * Migrated device — middleware returns 409
     * ----------------------------------------------------------------*/

    /** @test */
    public function migrated_device_gets_409_from_middleware(): void
    {
        $deviceId = 'migrated_dev';
        $token    = 'migrated_token';
        $fingerprint = $this->fp($deviceId, $token);

        // Create device with correct HMAC fingerprint
        $device = GuestDevice::create([
            'device_id'         => $deviceId,
            'token'             => $token,
            'guest_fingerprint' => $fingerprint,
        ]);

        // Simulate migration (user_id is set)
        $user = User::factory()->create();
        $device->migrateToUser($user);

        // Any guest API call with these headers should get 409
        $response = $this->withHeaders([
            'X-Guest-Device-Id'   => $deviceId,
            'X-Guest-Token'       => $token,
            'X-Guest-Fingerprint' => $fingerprint,
        ])->getJson('/api/ear-training/levels');

        $response->assertStatus(409);
        $this->assertStringContainsString('already been registered', $response->json('message'));
    }

    /** @test */
    public function migrated_device_gets_409_from_middleware_on_tracking_endpoint(): void
    {
        $deviceId = 'migrated_tracking';
        $token    = 'migrated_tok';
        $fingerprint = $this->fp($deviceId, $token);

        $device = GuestDevice::create([
            'device_id'         => $deviceId,
            'token'             => $token,
            'guest_fingerprint' => $fingerprint,
        ]);
        $device->migrateToUser(User::factory()->create());

        $response = $this->withHeaders([
            'X-Guest-Device-Id'   => $deviceId,
            'X-Guest-Token'       => $token,
            'X-Guest-Fingerprint' => $fingerprint,
        ])->postJson('/api/ear-training/next-question', [
            'quiz_id'     => 1,
            'question_id' => 1,
            'answer'      => null,
        ]);

        $response->assertStatus(409);
    }

    /* ------------------------------------------------------------------
     * Registering an already-migrated device — guest_synced = false
     * ----------------------------------------------------------------*/

    /** @test */
    public function registering_with_already_migrated_device_skips_sync(): void
    {
        $deviceId = 'already_migrated';
        $token    = 'already_migrated_tok';
        $fingerprint = $this->fp($deviceId, $token);

        $existingUser = User::factory()->create();
        GuestDevice::create([
            'device_id'         => $deviceId,
            'token'             => $token,
            'guest_fingerprint' => $fingerprint,
            'user_id'           => $existingUser->id,
        ]);

        $response = $this->postJson('/api/register', [
            'name'                  => 'New User',
            'email'                 => 'newuser@example.com',
            'password'              => 'Password@123',
            'password_confirmation' => 'Password@123',
            'is_age_verified'       => true,
            'device_id'             => $deviceId,
            'token'                 => $token,
            'guest_fingerprint'     => $fingerprint,
        ]);

        $response->assertStatus(201);
        $this->assertFalse($response->json('data.guest_synced'));
    }

    /* ------------------------------------------------------------------
     * Duplicate registration — same device_id registered twice
     * ----------------------------------------------------------------*/

    /** @test */
    public function duplicate_registration_after_sync_creates_new_user_without_sync(): void
    {
        $deviceId = 'dup_reg_device';
        $token    = 'dup_reg_token';
        $fingerprint = $this->fp($deviceId, $token);

        $device = GuestDevice::create([
            'device_id'         => $deviceId,
            'token'             => $token,
            'guest_fingerprint' => $fingerprint,
        ]);

        // First registration — syncs and deletes device
        $response1 = $this->postJson('/api/register', [
            'name'                  => 'First User',
            'email'                 => 'first@example.com',
            'password'              => 'Password@123',
            'password_confirmation' => 'Password@123',
            'is_age_verified'       => true,
            'device_id'             => $deviceId,
            'token'                 => $token,
            'guest_fingerprint'     => $fingerprint,
        ]);
        $response1->assertStatus(201);
        $this->assertTrue($response1->json('data.guest_synced'));

        // Device should be deleted
        $this->assertDatabaseMissing('guest_devices', ['device_id' => $deviceId]);

        // Second registration with same credentials — device no longer exists
        $response2 = $this->postJson('/api/register', [
            'name'                  => 'Second User',
            'email'                 => 'second@example.com',
            'password'              => 'Password@123',
            'password_confirmation' => 'Password@123',
            'is_age_verified'       => true,
            'device_id'             => $deviceId,
            'token'                 => $token,
            'guest_fingerprint'     => $fingerprint,
        ]);
        $response2->assertStatus(201);
        // Sync should be false — device was already deleted
        $this->assertFalse($response2->json('data.guest_synced'));
    }

    /* ------------------------------------------------------------------
     * Missing headers — all edge cases
     * ----------------------------------------------------------------*/

    /** @test */
    public function missing_device_id_header_returns_422(): void
    {
        $response = $this->call('GET', '/api/ear-training/levels', [], [], [], [
            'HTTP_X_GUEST_TOKEN'       => 'tok',
            'HTTP_X_GUEST_FINGERPRINT' => 'fp',
            'HTTP_ACCEPT'              => 'application/json',
        ]);

        $response->assertStatus(422);
        $errors = $response->json('errors.headers.0');
        $this->assertStringContainsString('X-Guest-Device-Id', $errors);
    }

    /** @test */
    public function missing_token_header_returns_422(): void
    {
        $response = $this->call('GET', '/api/ear-training/levels', [], [], [], [
            'HTTP_X_GUEST_DEVICE_ID'   => 'dev',
            'HTTP_X_GUEST_FINGERPRINT' => 'fp',
            'HTTP_ACCEPT'              => 'application/json',
        ]);

        $response->assertStatus(422);
        $errors = $response->json('errors.headers.0');
        $this->assertStringContainsString('X-Guest-Token', $errors);
    }

    /** @test */
    public function missing_fingerprint_header_returns_422(): void
    {
        $response = $this->call('GET', '/api/ear-training/levels', [], [], [], [
            'HTTP_X_GUEST_DEVICE_ID' => 'dev',
            'HTTP_X_GUEST_TOKEN'     => 'tok',
            'HTTP_ACCEPT'            => 'application/json',
        ]);

        $response->assertStatus(422);
        $errors = $response->json('errors.headers.0');
        $this->assertStringContainsString('X-Guest-Fingerprint', $errors);
    }

    /** @test */
    public function empty_headers_returns_422(): void
    {
        $response = $this->withHeaders([
            'X-Guest-Device-Id'   => '',
            'X-Guest-Token'       => '',
            'X-Guest-Fingerprint' => '',
        ])->getJson('/api/ear-training/levels');

        $response->assertStatus(422);
    }

    /** @test */
    public function mismatched_fingerprint_returns_422(): void
    {
        $deviceId = 'fp_mismatch_dev';
        $token    = 'fp_mismatch_tok';
        $correctFingerprint = $this->fp($deviceId, $token);

        GuestDevice::create([
            'device_id'         => $deviceId,
            'token'             => $token,
            'guest_fingerprint' => $correctFingerprint,
        ]);

        // Send a WRONG fingerprint in the header
        $response = $this->withHeaders([
            'X-Guest-Device-Id'   => $deviceId,
            'X-Guest-Token'       => $token,
            'X-Guest-Fingerprint' => 'tampered_fingerprint',
        ])->getJson('/api/ear-training/levels');

        $response->assertStatus(422);
        $this->assertStringContainsString('fingerprint mismatch', $response->json('message'));
    }

    /** @test */
    public function non_existent_device_returns_401(): void
    {
        $response = $this->withHeaders([
            'X-Guest-Device-Id'   => 'no_such_device',
            'X-Guest-Token'       => 'no_such_token',
            'X-Guest-Fingerprint' => 'no_such_fp',
        ])->getJson('/api/ear-training/levels');

        $response->assertStatus(401);
        $this->assertStringContainsString('Invalid guest credentials', $response->json('message'));
    }

    /* ------------------------------------------------------------------
     * Rate limiting on identify endpoint
     * ----------------------------------------------------------------*/

    /** @test */
    public function identify_endpoint_is_rate_limited_after_5_requests(): void
    {
        // 5 requests within the limit (throttle:5,1)
        for ($i = 0; $i < 5; $i++) {
            $response = $this->postJson('/api/guest/identify', [
                'device_id' => "rate_test_dev_{$i}",
                'token'     => "rate_test_tok_{$i}",
            ]);
            // First request creates (201), subsequent requests with new devices also create (201)
            $response->assertStatus(201);
        }

        // 6th request should exceed the limit → 429 Too Many Requests
        $response = $this->postJson('/api/guest/identify', [
            'device_id' => 'rate_limit_exceeded_dev',
            'token'     => 'rate_limit_exceeded_tok',
        ]);
        $response->assertStatus(429);
    }

    /** @test */
    public function identify_rate_limit_resets_after_minute(): void
    {
        // Use all 5 allowed requests
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/guest/identify', [
                'device_id' => "rate_reset_dev_{$i}",
                'token'     => "rate_reset_tok_{$i}",
            ])->assertStatus(201);
        }

        // 6th should be blocked
        $this->postJson('/api/guest/identify', [
            'device_id' => 'rate_reset_blocked_dev',
            'token'     => 'rate_reset_blocked_tok',
        ])->assertStatus(429);

        // Simulate time passing beyond the 1-minute window
        $this->travel(80)->seconds(function () {
            // After the window expires, requests should succeed again
            $response = $this->postJson('/api/guest/identify', [
                'device_id' => 'rate_reset_dev_after',
                'token'     => 'rate_reset_tok_after',
            ]);
            $response->assertStatus(201);
        });
    }
}

