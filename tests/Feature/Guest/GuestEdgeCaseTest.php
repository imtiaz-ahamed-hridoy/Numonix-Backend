<?php

namespace Tests\Feature\Guest;

use App\Models\EarTrainingLevel;
use App\Models\EarTrainingQuiz;
use App\Models\EarTrainingQuizAttempt;
use App\Models\GuestDevice;
use App\Models\User;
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
 */
class GuestEdgeCaseTest extends TestCase
{
    use RefreshDatabase;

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
    public function identifying_with_same_device_and_new_token_updates_token(): void
    {
        $this->postJson('/api/guest/identify', [
            'device_id' => 'device_token_update',
            'token'     => 'original_token',
        ])->assertStatus(201);

        // Same device, new token
        $response = $this->postJson('/api/guest/identify', [
            'device_id' => 'device_token_update',
            'token'     => 'updated_token',
        ]);
        $response->assertStatus(200);
        $this->assertEquals('updated_token', $response->json('data.token'));
        $this->assertFalse($response->json('data.is_new'));
    }

    /* ------------------------------------------------------------------
     * Token conflict — same token, different device_id
     * ----------------------------------------------------------------*/

    /** @test */
    public function same_token_with_different_device_id_reassigns_device(): void
    {
        // First device gets the token
        $this->postJson('/api/guest/identify', [
            'device_id' => 'device_a',
            'token'     => 'shared_token',
        ])->assertStatus(201);

        // Second device with same token — reassigns to new device_id
        $response = $this->postJson('/api/guest/identify', [
            'device_id' => 'device_b',
            'token'     => 'shared_token',
        ]);
        $response->assertStatus(200);
        $this->assertEquals('device_b', $response->json('data.device_id'));
        $this->assertFalse($response->json('data.is_new'));

        // The original device record should now point to new device_id
        $this->assertDatabaseHas('guest_devices', [
            'device_id' => 'device_b',
            'token'     => 'shared_token',
        ]);
    }

    /* ------------------------------------------------------------------
     * Migrated device — middleware returns 409
     * ----------------------------------------------------------------*/

    /** @test */
    public function migrated_device_gets_409_from_middleware(): void
    {
        // Create device
        $device = GuestDevice::create([
            'device_id'         => 'migrated_dev',
            'token'             => 'migrated_token',
            'guest_fingerprint' => 'migrated_fp',
        ]);

        // Simulate migration (user_id is set)
        $user = User::factory()->create();
        $device->migrateToUser($user);

        // Any guest API call with these headers should get 409
        $response = $this->withHeaders([
            'X-Guest-Device-Id'   => 'migrated_dev',
            'X-Guest-Token'       => 'migrated_token',
            'X-Guest-Fingerprint' => 'migrated_fp',
        ])->getJson('/api/ear-training/levels');

        $response->assertStatus(409);
        $this->assertStringContainsString('already been registered', $response->json('message'));
    }

    /** @test */
    public function migrated_device_gets_409_from_middleware_on_tracking_endpoint(): void
    {
        $device = GuestDevice::create([
            'device_id'         => 'migrated_tracking',
            'token'             => 'migrated_tok',
            'guest_fingerprint' => 'migrated_fp2',
        ]);
        $device->migrateToUser(User::factory()->create());

        $response = $this->withHeaders([
            'X-Guest-Device-Id'   => 'migrated_tracking',
            'X-Guest-Token'       => 'migrated_tok',
            'X-Guest-Fingerprint' => 'migrated_fp2',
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
        $existingUser = User::factory()->create();
        GuestDevice::create([
            'device_id'         => 'already_migrated',
            'token'             => 'already_migrated_tok',
            'guest_fingerprint' => 'already_migrated_fp',
            'user_id'           => $existingUser->id,
        ]);

        $response = $this->postJson('/api/register', [
            'name'                  => 'New User',
            'email'                 => 'newuser@example.com',
            'password'              => 'Password@123',
            'password_confirmation' => 'Password@123',
            'is_age_verified'       => true,
            'device_id'             => 'already_migrated',
            'token'                 => 'already_migrated_tok',
            'guest_fingerprint'     => 'already_migrated_fp',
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
        $device = GuestDevice::create([
            'device_id'         => 'dup_reg_device',
            'token'             => 'dup_reg_token',
            'guest_fingerprint' => 'dup_reg_fp',
        ]);

        // First registration — syncs and deletes device
        $response1 = $this->postJson('/api/register', [
            'name'                  => 'First User',
            'email'                 => 'first@example.com',
            'password'              => 'Password@123',
            'password_confirmation' => 'Password@123',
            'is_age_verified'       => true,
            'device_id'             => 'dup_reg_device',
            'token'                 => 'dup_reg_token',
            'guest_fingerprint'     => 'dup_reg_fp',
        ]);
        $response1->assertStatus(201);
        $this->assertTrue($response1->json('data.guest_synced'));

        // Device should be deleted
        $this->assertDatabaseMissing('guest_devices', ['device_id' => 'dup_reg_device']);

        // Second registration with same credentials — device no longer exists
        $response2 = $this->postJson('/api/register', [
            'name'                  => 'Second User',
            'email'                 => 'second@example.com',
            'password'              => 'Password@123',
            'password_confirmation' => 'Password@123',
            'is_age_verified'       => true,
            'device_id'             => 'dup_reg_device',
            'token'                 => 'dup_reg_token',
            'guest_fingerprint'     => 'dup_reg_fp',
        ]);
        $response2->assertStatus(201);
        // Sync should be false — device was already deleted
        $this->assertFalse($response2->json('data.guest_synced'));
    }

    /* ------------------------------------------------------------------
     * Miissing headers — all edge cases
     * ----------------------------------------------------------------*/

    /** @test */
    public function missing_any_one_header_returns_422(): void
    {
        // Missing X-Guest-Device-Id
        $r1 = $this->withHeaders([
            'X-Guest-Token'       => 'tok',
            'X-Guest-Fingerprint' => 'fp',
        ])->getJson('/api/ear-training/levels');
        $r1->assertStatus(422);

        // Missing X-Guest-Token
        $r2 = $this->withHeaders([
            'X-Guest-Device-Id'   => 'dev',
            'X-Guest-Fingerprint' => 'fp',
        ])->getJson('/api/ear-training/levels');
        $r2->assertStatus(422);

        // Missing X-Guest-Fingerprint
        $r3 = $this->withHeaders([
            'X-Guest-Device-Id' => 'dev',
            'X-Guest-Token'     => 'tok',
        ])->getJson('/api/ear-training/levels');
        $r3->assertStatus(422);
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
        GuestDevice::create([
            'device_id'         => 'fp_mismatch_dev',
            'token'             => 'fp_mismatch_tok',
            'guest_fingerprint' => 'correct_fp',
        ]);

        $response = $this->withHeaders([
            'X-Guest-Device-Id'   => 'fp_mismatch_dev',
            'X-Guest-Token'       => 'fp_mismatch_tok',
            'X-Guest-Fingerprint' => 'wrong_fp',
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
}
