<?php

namespace Tests\Feature;

use App\Models\GuestDevice;
use App\Models\User;
use App\Services\GuestFingerprintService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserProgressFreshInstallTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_progress_returns_422_when_no_guest_headers(): void
    {
        // Fresh install, no auth, no guest headers — middleware should return 422
        $response = $this->getJson('/api/user/progress');

        $this->assertEquals(422, $response->getStatusCode(),
            'Should return 422 (missing headers), not 500.');
    }

    public function test_user_progress_returns_200_with_valid_guest(): void
    {
        // Fresh install with a valid, identified guest device
        $fingerprintService = app(GuestFingerprintService::class);

        $device = GuestDevice::create([
            'device_id' => 'fresh-test-device',
            'token' => 'fresh-test-token',
            'guest_fingerprint' => $fingerprintService->compute('fresh-test-device', 'fresh-test-token'),
        ]);

        $response = $this->getJson('/api/user/progress', [
            'X-Guest-Device-Id' => 'fresh-test-device',
            'X-Guest-Token' => 'fresh-test-token',
            'X-Guest-Fingerprint' => $device->guest_fingerprint,
        ]);

        // Should never return 500 — even with an empty database
        $this->assertNotEquals(500, $response->getStatusCode(),
            'HTTP 500 on fresh installation! Endpoint must not crash.');
        
        // Should return a valid progress structure (even if all zeros)
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'message',
            'data' => [
                'summary' => ['total_percentage', 'learnings', 'ear_training'],
                'items' => ['categories'],
            ],
        ]);
    }

    public function test_user_progress_returns_200_when_authenticated_with_no_data(): void
    {
        // An authenticated Tier 1 user with no data at all
        $user = User::factory()->create([
            'subscription_tier' => 'tier_1',
        ]);

        $response = $this->actingAs($user)->getJson('/api/user/progress');

        $this->assertNotEquals(500, $response->getStatusCode(),
            'HTTP 500 for authenticated user on fresh install!');
        
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'message',
            'data' => [
                'summary' => ['total_percentage', 'learnings', 'ear_training'],
                'items' => ['categories'],
            ],
        ]);
    }
}
