<?php

namespace Tests\Feature\Guest;

use App\Models\GuestDevice;
use App\Services\GuestFingerprintService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuestDeviceIdentifyTest extends TestCase
{
    use RefreshDatabase;

    private GuestFingerprintService $fingerprintService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fingerprintService = app(GuestFingerprintService::class);
    }

    private function fp(string $deviceId, string $token): string
    {
        return $this->fingerprintService->compute($deviceId, $token);
    }

    private function assertSuccessResponse($response, int $statusCode): void
    {
        $response->assertStatus($statusCode);
        $response->assertJsonStructure([
            'data' => [
                'guest_device_id',
                'device_id',
                'token',
                'guest_fingerprint',
                'is_new',
            ],
            'message',
            'status',
        ]);
    }

    private function assertErrorResponse($response, int $statusCode): void
    {
        $response->assertStatus($statusCode);
        $response->assertJsonStructure([
            'message',
            'errors',
            'status',
        ]);
    }

    /** @test */
    public function missing_device_id_returns_422(): void
    {
        $response = $this->postJson('/api/guest/identify', [
            'token' => 'some_token',
        ]);

        $this->assertErrorResponse($response, 422);
        $response->assertJsonValidationErrors(['device_id']);
    }

    /** @test */
    public function missing_token_returns_422(): void
    {
        $response = $this->postJson('/api/guest/identify', [
            'device_id' => 'some_device',
        ]);

        $this->assertErrorResponse($response, 422);
        $response->assertJsonValidationErrors(['token']);
    }

    /** @test */
    public function missing_both_fields_returns_422(): void
    {
        $response = $this->postJson('/api/guest/identify', []);

        $this->assertErrorResponse($response, 422);
        $response->assertJsonValidationErrors(['device_id', 'token']);
    }

    /** @test */
    public function empty_device_id_returns_422(): void
    {
        $response = $this->postJson('/api/guest/identify', [
            'device_id' => '',
            'token'     => 'valid_token',
        ]);

        $this->assertErrorResponse($response, 422);
    }

    /** @test */
    public function empty_token_returns_422(): void
    {
        $response = $this->postJson('/api/guest/identify', [
            'device_id' => 'valid_device',
            'token'     => '',
        ]);

        $this->assertErrorResponse($response, 422);
    }

    /** @test */
    public function device_id_exceeding_max_length_returns_422(): void
    {
        $response = $this->postJson('/api/guest/identify', [
            'device_id' => str_repeat('a', 256),
            'token'     => 'valid_token',
        ]);

        $this->assertErrorResponse($response, 422);
    }

    /** @test */
    public function token_exceeding_max_length_returns_422(): void
    {
        $response = $this->postJson('/api/guest/identify', [
            'device_id' => 'valid_device',
            'token'     => str_repeat('b', 256),
        ]);

        $this->assertErrorResponse($response, 422);
    }

    /** @test */
    public function non_string_values_returns_422(): void
    {
        $response = $this->postJson('/api/guest/identify', [
            'device_id' => 12345,
            'token'     => true,
        ]);

        $this->assertErrorResponse($response, 422);
    }

    /** @test */
    public function first_identify_creates_device_and_returns_201(): void
    {
        $deviceId = 'unique_device';
        $token    = 'unique_token';
        $expectedFingerprint = $this->fp($deviceId, $token);

        $response = $this->postJson('/api/guest/identify', [
            'device_id' => $deviceId,
            'token'     => $token,
        ]);

        $this->assertSuccessResponse($response, 201);

        $data = $response->json('data');
        $this->assertTrue($data['is_new']);
        $this->assertEquals($deviceId, $data['device_id']);
        $this->assertEquals($token, $data['token']);
        $this->assertEquals($expectedFingerprint, $data['guest_fingerprint']);

        $this->assertDatabaseHas('guest_devices', [
            'device_id'         => $deviceId,
            'token'             => $token,
            'guest_fingerprint' => $expectedFingerprint,
        ]);
    }

    /** @test */
    public function multiple_creates_get_unique_ids_and_fingerprints(): void
    {
        $r1 = $this->postJson('/api/guest/identify', [
            'device_id' => 'device_alpha',
            'token'     => 'token_alpha',
        ]);
        $r1->assertStatus(201);
        $id1   = $r1->json('data.guest_device_id');
        $fp1   = $r1->json('data.guest_fingerprint');

        $r2 = $this->postJson('/api/guest/identify', [
            'device_id' => 'device_beta',
            'token'     => 'token_beta',
        ]);
        $r2->assertStatus(201);
        $id2   = $r2->json('data.guest_device_id');
        $fp2   = $r2->json('data.guest_fingerprint');

        $this->assertNotEquals($id1, $id2);
        $this->assertNotEquals($fp1, $fp2);
    }

    /** @test */
    public function created_device_has_non_null_guest_fingerprint(): void
    {
        $this->postJson('/api/guest/identify', [
            'device_id' => 'fp_not_null',
            'token'     => 'fp_not_null_tok',
        ])->assertStatus(201);

        $device = GuestDevice::where('device_id', 'fp_not_null')->first();
        $this->assertNotNull($device->guest_fingerprint);
        $this->assertEquals(64, strlen($device->guest_fingerprint));
    }

    /** @test */
    public function created_device_has_last_activity_set(): void
    {
        $this->postJson('/api/guest/identify', [
            'device_id' => 'activity_check',
            'token'     => 'activity_check_tok',
        ])->assertStatus(201);

        $device = GuestDevice::where('device_id', 'activity_check')->first();
        $this->assertNotNull($device->last_activity_at);
    }

    /** @test */
    public function same_credentials_returns_existing_record(): void
    {
        $response1 = $this->postJson('/api/guest/identify', [
            'device_id' => 'existing_device',
            'token'     => 'existing_token',
        ]);
        $response1->assertStatus(201);

        $originalDeviceId = $response1->json('data.guest_device_id');
        $originalFp       = $response1->json('data.guest_fingerprint');

        $response2 = $this->postJson('/api/guest/identify', [
            'device_id' => 'existing_device',
            'token'     => 'existing_token',
        ]);
        $this->assertSuccessResponse($response2, 200);

        $data = $response2->json('data');
        $this->assertFalse($data['is_new']);
        $this->assertEquals($originalDeviceId, $data['guest_device_id']);
        $this->assertEquals('existing_device', $data['device_id']);
        $this->assertEquals('existing_token', $data['token']);
        $this->assertEquals($originalFp, $data['guest_fingerprint']);

        $this->assertEquals(1, GuestDevice::where('device_id', 'existing_device')->count());
    }

    /** @test */
    public function multiple_identifies_do_not_create_duplicates(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $response = $this->postJson('/api/guest/identify', [
                'device_id' => 'no_dupes',
                'token'     => 'no_dupes_tok',
            ]);

            if ($i === 0) {
                $response->assertStatus(201);
                $originalId = $response->json('data.guest_device_id');
            } else {
                $response->assertStatus(200);
                $this->assertEquals($originalId, $response->json('data.guest_device_id'));
            }
        }

        $this->assertEquals(1, GuestDevice::where('device_id', 'no_dupes')->count());
    }

    /** @test */
    public function reidentify_updates_last_activity(): void
    {
        $this->postJson('/api/guest/identify', [
            'device_id' => 'activity_update',
            'token'     => 'activity_update_tok',
        ])->assertStatus(201);

        $device = GuestDevice::where('device_id', 'activity_update')->first();
        $firstActivity = $device->last_activity_at;

        Carbon::setTestNow(now()->addMinute());

        $this->postJson('/api/guest/identify', [
            'device_id' => 'activity_update',
            'token'     => 'activity_update_tok',
        ])->assertStatus(200);

        $device->refresh();

        $this->assertTrue(
            $device->last_activity_at->gt($firstActivity),
            'last_activity_at should be updated on re-identify'
        );

        Carbon::setTestNow();
    }

    /** @test */
    public function same_device_different_token_returns_403(): void
    {
        $this->postJson('/api/guest/identify', [
            'device_id' => 'device_403',
            'token'     => 'original_token',
        ])->assertStatus(201);

        $response = $this->postJson('/api/guest/identify', [
            'device_id' => 'device_403',
            'token'     => 'different_token',
        ]);

        $this->assertErrorResponse($response, 403);
        $this->assertStringContainsString('identity mismatch', strtolower($response->json('message')));
    }

    /** @test */
    public function identity_mismatch_does_not_modify_original_record(): void
    {
        $this->postJson('/api/guest/identify', [
            'device_id' => 'preserve_original',
            'token'     => 'original_token',
        ])->assertStatus(201);

        $originalFp = $this->fp('preserve_original', 'original_token');

        $this->postJson('/api/guest/identify', [
            'device_id' => 'preserve_original',
            'token'     => 'tampered_token',
        ])->assertStatus(403);

        $this->assertDatabaseHas('guest_devices', [
            'device_id'         => 'preserve_original',
            'token'             => 'original_token',
            'guest_fingerprint' => $originalFp,
        ]);

        $this->assertEquals(1, GuestDevice::where('device_id', 'preserve_original')->count());
    }

    /** @test */
    public function same_token_different_device_id_returns_409(): void
    {
        $this->postJson('/api/guest/identify', [
            'device_id' => 'device_a',
            'token'     => 'shared_token',
        ])->assertStatus(201);

        $response = $this->postJson('/api/guest/identify', [
            'device_id' => 'device_b',
            'token'     => 'shared_token',
        ]);

        $this->assertErrorResponse($response, 409);
        $this->assertStringContainsString('token is already registered', strtolower($response->json('message')));
    }

    /** @test */
    public function token_conflict_does_not_create_new_record(): void
    {
        $this->postJson('/api/guest/identify', [
            'device_id' => 'original_dev',
            'token'     => 'the_token',
        ])->assertStatus(201);

        $this->postJson('/api/guest/identify', [
            'device_id' => 'intruder_dev',
            'token'     => 'the_token',
        ])->assertStatus(409);

        $this->assertEquals(1, GuestDevice::where('token', 'the_token')->count());
    }

    /** @test */
    public function fingerprint_always_matches_hmac_computation(): void
    {
        $deviceId = 'hmac_verify';
        $token    = 'hmac_verify_tok';

        $response = $this->postJson('/api/guest/identify', [
            'device_id' => $deviceId,
            'token'     => $token,
        ]);
        $response->assertStatus(201);

        $expected = $this->fp($deviceId, $token);
        $this->assertEquals($expected, $response->json('data.guest_fingerprint'));

        $response2 = $this->postJson('/api/guest/identify', [
            'device_id' => $deviceId,
            'token'     => $token,
        ]);
        $response2->assertStatus(200);
        $this->assertEquals($expected, $response2->json('data.guest_fingerprint'));
    }

    /** @test */
    public function response_includes_all_required_fields(): void
    {
        $response = $this->postJson('/api/guest/identify', [
            'device_id' => 'field_check',
            'token'     => 'field_check_tok',
        ]);
        $response->assertStatus(201);

        $data = $response->json('data');
        $this->assertArrayHasKey('guest_device_id', $data);
        $this->assertArrayHasKey('device_id', $data);
        $this->assertArrayHasKey('token', $data);
        $this->assertArrayHasKey('guest_fingerprint', $data);
        $this->assertArrayHasKey('is_new', $data);
        $this->assertIsInt($data['guest_device_id']);
        $this->assertIsString($data['device_id']);
        $this->assertIsString($data['token']);
        $this->assertIsString($data['guest_fingerprint']);
        $this->assertIsBool($data['is_new']);
    }

    /** @test */
    public function error_response_includes_errors_array(): void
    {
        $response = $this->postJson('/api/guest/identify', [
            'device_id' => '',
            'token'     => '',
        ]);

        $this->assertErrorResponse($response, 422);
        $this->assertIsArray($response->json('errors'));
    }

    /** @test */
    public function concurrent_identical_requests_do_not_duplicate(): void
    {
        $deviceId = 'concurrent_test';
        $token    = 'concurrent_test_tok';
        $fingerprint = $this->fp($deviceId, $token);

        GuestDevice::create([
            'device_id'         => $deviceId,
            'token'             => $token,
            'guest_fingerprint' => $fingerprint,
            'last_activity_at'  => now(),
        ]);

        $response = $this->postJson('/api/guest/identify', [
            'device_id' => $deviceId,
            'token'     => $token,
        ]);

        $this->assertSuccessResponse($response, 200);
        $this->assertFalse($response->json('data.is_new'));

        $this->assertEquals(1, GuestDevice::where('device_id', $deviceId)->count());
    }

    /** @test */
    public function database_enforces_unique_device_id(): void
    {
        $this->postJson('/api/guest/identify', [
            'device_id' => 'unique_device_db',
            'token'     => 'token_a',
        ])->assertStatus(201);

        $this->expectException(\Illuminate\Database\QueryException::class);
        GuestDevice::create([
            'device_id'         => 'unique_device_db',
            'token'             => 'token_b',
            'guest_fingerprint' => 'some_fingerprint',
        ]);
    }

    /** @test */
    public function database_enforces_unique_token(): void
    {
        $this->postJson('/api/guest/identify', [
            'device_id' => 'unique_token_dev_a',
            'token'     => 'unique_token_shared',
        ])->assertStatus(201);

        $this->expectException(\Illuminate\Database\QueryException::class);
        GuestDevice::create([
            'device_id'         => 'unique_token_dev_b',
            'token'             => 'unique_token_shared',
            'guest_fingerprint' => 'some_fingerprint',
        ]);
    }

    /** @test */
    public function database_enforces_unique_guest_fingerprint(): void
    {
        $fingerprint = $this->fp('fp_unique_dev', 'fp_unique_tok');

        $this->postJson('/api/guest/identify', [
            'device_id' => 'fp_unique_dev',
            'token'     => 'fp_unique_tok',
        ])->assertStatus(201);

        $this->expectException(\Illuminate\Database\QueryException::class);
        GuestDevice::create([
            'device_id'         => 'fp_unique_dev_2',
            'token'             => 'fp_unique_tok_2',
            'guest_fingerprint' => $fingerprint,
        ]);
    }

    /** @test */
    public function fingerprint_round_trip_identify_then_use_as_header(): void
    {
        // 1. Identify a new device
        $deviceId = 'roundtrip_device';
        $token    = 'roundtrip_token';

        $identifyResponse = $this->postJson('/api/guest/identify', [
            'device_id' => $deviceId,
            'token'     => $token,
        ]);
        $identifyResponse->assertStatus(201);

        $data = $identifyResponse->json('data');
        $returnedDeviceId   = $data['device_id'];
        $returnedToken      = $data['token'];
        $returnedFingerprint = $data['guest_fingerprint'];

        // 2. Use EXACTLY those returned values as headers to call another endpoint
        // The fingerprint MUST be accepted without modification
        $endpointResponse = $this->withHeaders([
            'X-Guest-Device-Id' => $returnedDeviceId,
            'X-Guest-Token'     => $returnedToken,
            'X-Guest-Fingerprint' => $returnedFingerprint,
        ])->getJson('/api/ear-training/levels');

        // 3. Verify the request is accepted (not 401/422/500)
        $endpointResponse->assertStatus(200);
        $this->assertNotEquals(422, $endpointResponse->getStatusCode(),
            'Fingerprint from /guest/identify should be accepted by other endpoints');
        $this->assertNotEquals(401, $endpointResponse->getStatusCode(),
            'Fingerprint from /guest/identify should authenticate successfully');
        $this->assertNotEquals(500, $endpointResponse->getStatusCode(),
            'Fingerprint from /guest/identify should not cause server error');
    }

    /** @test */
    public function fingerprint_round_trip_with_existing_device(): void
    {
        // 1. Identify device first time
        $deviceId = 'existing_roundtrip';
        $token    = 'existing_roundtrip_tok';

        $firstResponse = $this->postJson('/api/guest/identify', [
            'device_id' => $deviceId,
            'token'     => $token,
        ]);
        $firstResponse->assertStatus(201);
        $fingerprint = $firstResponse->json('data.guest_fingerprint');

        // 2. Identify again (returns existing)
        $secondResponse = $this->postJson('/api/guest/identify', [
            'device_id' => $deviceId,
            'token'     => $token,
        ]);
        $secondResponse->assertStatus(200);

        // 3. Verify fingerprint is identical across both calls
        $this->assertEquals(
            $fingerprint,
            $secondResponse->json('data.guest_fingerprint'),
            'Fingerprint must be identical across identify calls'
        );

        // 4. Use both responses' fingerprints as headers — both must work
        foreach ([$firstResponse, $secondResponse] as $i => $resp) {
            $fp = $resp->json('data.guest_fingerprint');
            $endpointResponse = $this->withHeaders([
                'X-Guest-Device-Id' => $deviceId,
                'X-Guest-Token'     => $token,
                'X-Guest-Fingerprint' => $fp,
            ])->getJson('/api/ear-training/levels');

            $endpointResponse->assertStatus(200);
            $this->assertNotEquals(422, $endpointResponse->getStatusCode(),
                "Attempt {$i}: fingerprint from identify call {$i} should be accepted");
        }

        // 5. Verify there is exactly 1 device record (no duplicates)
        $this->assertEquals(1, GuestDevice::where('device_id', $deviceId)->count());
    }

    /** @test */
    public function fingerprint_case_is_normalized_by_middleware(): void
    {
        // The middleware lowercases both the client fingerprint and the
        // server-computed fingerprint before comparison, so case differences
        // should be accepted.
        $deviceId = 'case_norm_test';
        $token    = 'case_norm_test_tok';

        $response = $this->postJson('/api/guest/identify', [
            'device_id' => $deviceId,
            'token'     => $token,
        ]);
        $response->assertStatus(201);
        $fingerprint = $response->json('data.guest_fingerprint');

        // Send with UPPERCASE fingerprint — middleware normalizes with strtolower
        $upperResponse = $this->withHeaders([
            'X-Guest-Device-Id' => $deviceId,
            'X-Guest-Token'     => $token,
            'X-Guest-Fingerprint' => strtoupper($fingerprint),
        ])->getJson('/api/ear-training/levels');

        // Should be accepted because middleware lowercases before comparison
        $upperResponse->assertStatus(200);
    }

    /** @test */
    public function fingerprint_with_extra_whitespace_is_normalized(): void
    {
        $deviceId = 'whitespace_norm_test';
        $token    = 'whitespace_norm_test_tok';

        $response = $this->postJson('/api/guest/identify', [
            'device_id' => $deviceId,
            'token'     => $token,
        ]);
        $response->assertStatus(201);
        $fingerprint = $response->json('data.guest_fingerprint');

        // Send with leading/trailing whitespace — middleware normalizes with trim()
        $wsResponse = $this->withHeaders([
            'X-Guest-Device-Id' => $deviceId,
            'X-Guest-Token'     => $token,
            'X-Guest-Fingerprint' => '  ' . $fingerprint . '  ',
        ])->getJson('/api/ear-training/levels');

        // Should be accepted because middleware trims before comparison
        $wsResponse->assertStatus(200);
    }

    /** @test */
    public function tampered_fingerprint_is_rejected(): void
    {
        $deviceId = 'tampered_fp_test';
        $token    = 'tampered_fp_test_tok';

        $identifyResponse = $this->postJson('/api/guest/identify', [
            'device_id' => $deviceId,
            'token'     => $token,
        ]);
        $identifyResponse->assertStatus(201);

        // Send with a slightly different fingerprint (append 'x' to the end)
        $realFingerprint = $identifyResponse->json('data.guest_fingerprint');
        $tamperedFingerprint = $realFingerprint . 'x';

        $tamperedResponse = $this->withHeaders([
            'X-Guest-Device-Id' => $deviceId,
            'X-Guest-Token'     => $token,
            'X-Guest-Fingerprint' => $tamperedFingerprint,
        ])->getJson('/api/ear-training/levels');

        $tamperedResponse->assertStatus(422);
    }

    /** @test */
    public function missing_one_header_after_identify_returns_422(): void
    {
        $deviceId = 'missing_header_test';
        $token    = 'missing_header_test_tok';

        $this->postJson('/api/guest/identify', [
            'device_id' => $deviceId,
            'token'     => $token,
        ])->assertStatus(201);

        // Try without X-Guest-Fingerprint header
        $response = $this->withHeaders([
            'X-Guest-Device-Id' => $deviceId,
            'X-Guest-Token'     => $token,
        ])->getJson('/api/ear-training/levels');

        $response->assertStatus(422);
    }

    /** @test */
    public function missing_stored_fingerprint_returns_409(): void
    {
        $deviceId = 'null_fp_device';
        $token    = 'null_fp_token';

        // 1. Create a legitimate device using the endpoint
        $identifyResponse = $this->postJson('/api/guest/identify', [
            'device_id' => $deviceId,
            'token'     => $token,
        ]);
        $identifyResponse->assertStatus(201);
        $realFingerprint = $identifyResponse->json('data.guest_fingerprint');

        // 2. Tamper with the database directly to set fingerprint to NULL
        // This simulates a legacy device created before the fingerprint column was NOT NULL
        $device = GuestDevice::where('device_id', $deviceId)->firstOrFail();
        
        // We have to use DB::table to bypass Eloquent mutators or potential validation rules
        \Illuminate\Support\Facades\DB::table('guest_devices')
            ->where('id', $device->id)
            ->update(['guest_fingerprint' => null]);

        // 3. Attempt a request with the CORRECT client-side headers
        $response = $this->withHeaders([
            'X-Guest-Device-Id' => $deviceId,
            'X-Guest-Token'     => $token,
            'X-Guest-Fingerprint' => $realFingerprint, // Client sends the correct one
        ])->getJson('/api/ear-training/levels');

        // 4. Verify it is rejected with 409 (integrity check failure), NOT 422
        $response->assertStatus(409);
        $response->assertJsonFragment([
            'message' => 'Device identity integrity check failed. Please re-identify the device via POST /api/guest/identify.'
        ]);
    }
}
