<?php

namespace Tests\Feature\Guest;

use App\Models\EarTrainingLevel;
use App\Models\EarTrainingQuiz;
use App\Models\EarTrainingQuizAttempt;
use App\Models\GuestDevice;
use App\Models\Learning;
use App\Models\LearningChecklistProgress;
use App\Models\LearningPage;
use App\Models\LearningPageElement;
use App\Models\LearningUserProgress;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use App\Services\GuestFingerprintService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Feature tests for RegistrationController guest_fingerprint validation.
 *
 * These tests verify that the fingerprint validation in RegistrationService
 * correctly enforces the security invariant:
 *   "Server is source of truth — recompute fingerprint and compare using hash_equals()
 *    before syncing any guest data to the newly created user."
 *
 * Test coverage:
 *   - Valid fingerprint syncs guest data (body + headers)
 *   - Wrong fingerprint skips sync (body + headers)
 *   - Missing/null/empty fingerprint skips sync
 *   - Partial credentials skip sync
 *   - Logging on mismatch
 *   - Full guest data sync (quiz attempts, ear training, learning progress, checklist)
 *   - Guest device cleanup after sync
 *   - Already-migrated device rejection
 */
class RegistrationFingerprintValidationTest extends TestCase
{
    use RefreshDatabase;

    private GuestFingerprintService $fingerprintService;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->fingerprintService = app(GuestFingerprintService::class);
    }

    /* ------------------------------------------------------------------
     * Helpers
     * ----------------------------------------------------------------*/

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'name'                  => 'Fingerprint Test User',
            'email'                 => 'fp_' . uniqid() . '@example.com',
            'password'              => 'Password@123',
            'password_confirmation' => 'Password@123',
            'is_age_verified'       => true,
        ], $overrides);
    }

    /**
     * Create a GuestDevice with a correct HMAC-SHA256 fingerprint.
     */
    private function createGuestDevice(array $overrides = []): GuestDevice
    {
        $deviceId = 'fpreg_device_' . uniqid();
        $token    = 'fpreg_token_' . uniqid();

        $defaults = [
            'device_id'         => $deviceId,
            'token'             => $token,
            'guest_fingerprint' => $this->fingerprintService->compute($deviceId, $token),
        ];

        return GuestDevice::create(array_merge($defaults, $overrides));
    }

    /**
     * Create a tampered (wrong) fingerprint that won't match server computation.
     */
    private function tamperedFingerprint(): string
    {
        return 'tampered_fingerprint_' . uniqid();
    }

    /**
     * Create a full set of guest data linked to a device.
     * Returns the device for convenience.
     */
    private function createFullGuestData(GuestDevice $device): GuestDevice
    {
        // 1. Ear training attempt
        $level = EarTrainingLevel::create(['level' => 'Beginner', 'is_premium' => false]);
        $etQuiz = EarTrainingQuiz::create([
            'ear_training_level_id' => $level->id,
            'title'                => 'FP Validation Quiz',
            'status'               => 'published',
        ]);
        EarTrainingQuizAttempt::create([
            'guest_device_id'      => $device->id,
            'ear_training_quiz_id' => $etQuiz->id,
            'total_questions'      => 10,
            'correct_answers'      => 8,
            'score'                => 80,
            'status'               => 'completed',
        ]);

        // 2. Learning quiz attempt
        $learning = Learning::create([
            'title'       => 'FP Validation Learning',
            'slug'        => 'fp-validation-' . uniqid(),
            'category'    => 'lesson',
            'is_published' => true,
            'status'      => 'active',
        ]);
        $quiz = Quiz::create([
            'learning_id' => $learning->id,
            'status'      => 'published',
        ]);
        QuizAttempt::create([
            'guest_device_id'     => $device->id,
            'quiz_id'             => $quiz->id,
            'total_questions'     => 5,
            'attempted_questions' => 5,
            'correct_answers'     => 4,
            'score'               => 80.00,
        ]);

        // 3. Learning user progress
        LearningUserProgress::create([
            'guest_device_id' => $device->id,
            'learning_id'     => $learning->id,
            'is_completed'    => false,
            'last_viewed_page' => 1,
        ]);

        // 4. Checklist progress (requires learning_page → learning_page_element FK chain)
        $page = LearningPage::create([
            'learning_id' => $learning->id,
            'page_number' => 1,
            'title'       => 'Test Page',
        ]);
        $element = LearningPageElement::create([
            'learning_page_id' => $page->id,
            'type'             => 'checklist',
            'data'             => json_encode(['items' => ['Item 1', 'Item 2']]),
        ]);
        LearningChecklistProgress::create([
            'guest_device_id'  => $device->id,
            'learning_id'      => $learning->id,
            'element_id'       => $element->id,
            'checked_items'    => json_encode(['Item 1']),
        ]);

        return $device;
    }

    /* ==================================================================
     * TESTS: Fingerprint in Request Body
     * ==================================================================*/

    /** @test */
    public function it_syncs_guest_data_when_valid_fingerprint_in_body(): void
    {
        $device = $this->createGuestDevice();
        $this->createFullGuestData($device);

        $response = $this->postJson('/api/register', $this->validPayload([
            'device_id'         => $device->device_id,
            'token'             => $device->token,
            'guest_fingerprint' => $device->guest_fingerprint,
        ]));

        $response->assertStatus(201)
            ->assertJsonPath('data.guest_synced', true);

        $user = User::where('email', $response->json('data.user.email'))->first();
        $this->assertNotNull($user);

        // All guest data must be reassigned to the user
        $this->assertDatabaseHas('ear_training_quiz_attempts', [
            'user_id' => $user->id,
        ]);
        $this->assertDatabaseHas('quiz_attempts', [
            'user_id' => $user->id,
        ]);
        $this->assertDatabaseHas('learning_user_progress', [
            'user_id' => $user->id,
        ]);
        $this->assertDatabaseHas('learning_checklist_progress', [
            'user_id' => $user->id,
        ]);

        // Guest device must be deleted after sync
        $this->assertDatabaseMissing('guest_devices', ['id' => $device->id]);
    }

    /** @test */
    public function it_skips_sync_when_fingerprint_is_wrong_in_body(): void
    {
        $device = $this->createGuestDevice();
        $this->createFullGuestData($device);

        Log::shouldReceive('warning')
            ->once()
            ->withArgs(function ($message) {
                return str_contains($message, 'fingerprint mismatch');
            });

        $response = $this->postJson('/api/register', $this->validPayload([
            'device_id'         => $device->device_id,
            'token'             => $device->token,
            'guest_fingerprint' => $this->tamperedFingerprint(),
        ]));

        $response->assertStatus(201)
            ->assertJsonPath('data.guest_synced', false);

        // Guest data must NOT be synced (still null user_id)
        $this->assertDatabaseHas('ear_training_quiz_attempts', [
            'user_id' => null,
        ]);
        $this->assertDatabaseHas('quiz_attempts', [
            'user_id' => null,
        ]);
        $this->assertDatabaseHas('learning_user_progress', [
            'user_id' => null,
        ]);
        $this->assertDatabaseHas('learning_checklist_progress', [
            'user_id' => null,
        ]);

        // Guest device must still exist (not deleted)
        $this->assertDatabaseHas('guest_devices', ['id' => $device->id]);
    }

    /** @test */
    public function it_skips_sync_when_fingerprint_is_missing_in_body(): void
    {
        $device = $this->createGuestDevice();
        $this->createFullGuestData($device);

        // Provide device_id and token but NO guest_fingerprint
        $response = $this->postJson('/api/register', $this->validPayload([
            'device_id' => $device->device_id,
            'token'     => $device->token,
            // guest_fingerprint intentionally omitted
        ]));

        $response->assertStatus(201)
            ->assertJsonPath('data.guest_synced', false);

        // No sync should happen
        $this->assertDatabaseHas('ear_training_quiz_attempts', [
            'user_id' => null,
        ]);
        $this->assertDatabaseHas('guest_devices', ['id' => $device->id]);
    }

    /** @test */
    public function it_skips_sync_when_device_id_is_missing_in_body(): void
    {
        $device = $this->createGuestDevice();
        $this->createFullGuestData($device);

        // Provide token and fingerprint but NO device_id
        $response = $this->postJson('/api/register', $this->validPayload([
            'token'             => $device->token,
            'guest_fingerprint' => $device->guest_fingerprint,
        ]));

        $response->assertStatus(201)
            ->assertJsonPath('data.guest_synced', false);

        $this->assertDatabaseHas('guest_devices', ['id' => $device->id]);
    }

    /** @test */
    public function it_skips_sync_when_token_is_missing_in_body(): void
    {
        $device = $this->createGuestDevice();
        $this->createFullGuestData($device);

        // Provide device_id and fingerprint but NO token
        $response = $this->postJson('/api/register', $this->validPayload([
            'device_id'         => $device->device_id,
            'guest_fingerprint' => $device->guest_fingerprint,
        ]));

        $response->assertStatus(201)
            ->assertJsonPath('data.guest_synced', false);

        $this->assertDatabaseHas('guest_devices', ['id' => $device->id]);
    }

    /** @test */
    public function it_skips_sync_when_fingerprint_is_null_in_body(): void
    {
        $device = $this->createGuestDevice();
        $this->createFullGuestData($device);

        // Send all three but with null fingerprint
        $response = $this->postJson('/api/register', $this->validPayload([
            'device_id'         => $device->device_id,
            'token'             => $device->token,
            'guest_fingerprint' => null,
        ]));

        $response->assertStatus(201)
            ->assertJsonPath('data.guest_synced', false);

        $this->assertDatabaseHas('guest_devices', ['id' => $device->id]);
    }

    /* ==================================================================
     * TESTS: Fingerprint in Headers (fallback from RegisterController)
     * ==================================================================*/

    /** @test */
    public function it_syncs_guest_data_when_valid_fingerprint_in_headers(): void
    {
        $device = $this->createGuestDevice();
        $this->createFullGuestData($device);

        // Send guest credentials via headers ONLY (no body fields)
        $response = $this->withHeaders([
            'X-Guest-Device-Id'   => $device->device_id,
            'X-Guest-Token'       => $device->token,
            'X-Guest-Fingerprint' => $device->guest_fingerprint,
        ])->postJson('/api/register', $this->validPayload());

        $response->assertStatus(201)
            ->assertJsonPath('data.guest_synced', true);

        $user = User::where('email', $response->json('data.user.email'))->first();
        $this->assertNotNull($user);

        // Guest data must be synced
        $this->assertDatabaseHas('ear_training_quiz_attempts', [
            'user_id' => $user->id,
        ]);
        $this->assertDatabaseMissing('guest_devices', ['id' => $device->id]);
    }

    /** @test */
    public function it_skips_sync_when_fingerprint_is_wrong_in_headers(): void
    {
        $device = $this->createGuestDevice();
        $this->createFullGuestData($device);

        Log::shouldReceive('warning')
            ->once()
            ->withArgs(function ($message) {
                return str_contains($message, 'fingerprint mismatch');
            });

        // Send wrong fingerprint via headers
        $response = $this->withHeaders([
            'X-Guest-Device-Id'   => $device->device_id,
            'X-Guest-Token'       => $device->token,
            'X-Guest-Fingerprint' => $this->tamperedFingerprint(),
        ])->postJson('/api/register', $this->validPayload());

        $response->assertStatus(201)
            ->assertJsonPath('data.guest_synced', false);

        $this->assertDatabaseHas('guest_devices', ['id' => $device->id]);
    }

    /** @test */
    public function it_skips_sync_when_headers_partial_no_device_id(): void
    {
        $device = $this->createGuestDevice();
        $this->createFullGuestData($device);

        // Send only token + fingerprint via headers, no device_id
        $response = $this->withHeaders([
            'X-Guest-Token'       => $device->token,
            'X-Guest-Fingerprint' => $device->guest_fingerprint,
        ])->postJson('/api/register', $this->validPayload());

        $response->assertStatus(201)
            ->assertJsonPath('data.guest_synced', false);

        $this->assertDatabaseHas('guest_devices', ['id' => $device->id]);
    }

    /** @test */
    public function it_skips_sync_when_headers_partial_no_token(): void
    {
        $device = $this->createGuestDevice();
        $this->createFullGuestData($device);

        // Send only device_id + fingerprint via headers, no token
        $response = $this->withHeaders([
            'X-Guest-Device-Id'   => $device->device_id,
            'X-Guest-Fingerprint' => $device->guest_fingerprint,
        ])->postJson('/api/register', $this->validPayload());

        $response->assertStatus(201)
            ->assertJsonPath('data.guest_synced', false);

        $this->assertDatabaseHas('guest_devices', ['id' => $device->id]);
    }

    /** @test */
    public function it_skips_sync_when_headers_partial_no_fingerprint(): void
    {
        $device = $this->createGuestDevice();
        $this->createFullGuestData($device);

        // Send only device_id + token via headers, no fingerprint
        $response = $this->withHeaders([
            'X-Guest-Device-Id' => $device->device_id,
            'X-Guest-Token'     => $device->token,
        ])->postJson('/api/register', $this->validPayload());

        $response->assertStatus(201)
            ->assertJsonPath('data.guest_synced', false);

        $this->assertDatabaseHas('guest_devices', ['id' => $device->id]);
    }

    /* ==================================================================
     * TESTS: Body takes priority over headers
     * ==================================================================*/

    /** @test */
    public function it_uses_body_fingerprint_over_headers_when_both_provided(): void
    {
        $device = $this->createGuestDevice();
        $this->createFullGuestData($device);

        // Body has correct fingerprint, headers have WRONG fingerprint
        // Body should take priority (RegisterController checks body first)
        $response = $this->withHeaders([
            'X-Guest-Device-Id'   => $device->device_id,
            'X-Guest-Token'       => $device->token,
            'X-Guest-Fingerprint' => $this->tamperedFingerprint(),
        ])->postJson('/api/register', $this->validPayload([
            'device_id'         => $device->device_id,
            'token'             => $device->token,
            'guest_fingerprint' => $device->guest_fingerprint,
        ]));

        $response->assertStatus(201)
            ->assertJsonPath('data.guest_synced', true);

        $user = User::where('email', $response->json('data.user.email'))->first();
        $this->assertNotNull($user);

        // Guest data must be synced (body fingerprint was used)
        $this->assertDatabaseHas('ear_training_quiz_attempts', [
            'user_id' => $user->id,
        ]);
        $this->assertDatabaseMissing('guest_devices', ['id' => $device->id]);
    }

    /* ==================================================================
     * TESTS: Already-migrated device
     * ==================================================================*/

    /** @test */
    public function it_skips_sync_when_device_is_already_migrated(): void
    {
        $existingUser = User::factory()->create();

        // Device already migrated (user_id is set)
        $device = $this->createGuestDevice(['user_id' => $existingUser->id]);
        $this->createFullGuestData($device);

        $response = $this->postJson('/api/register', $this->validPayload([
            'device_id'         => $device->device_id,
            'token'             => $device->token,
            'guest_fingerprint' => $device->guest_fingerprint,
        ]));

        $response->assertStatus(201)
            ->assertJsonPath('data.guest_synced', false);

        // Guest data must still be linked to guest_device_id (not reassigned)
        $this->assertDatabaseHas('ear_training_quiz_attempts', [
            'user_id' => null,
        ]);
    }

    /* ==================================================================
     * TESTS: Non-existent device
     * ==================================================================*/

    /** @test */
    public function it_skips_sync_when_device_does_not_exist(): void
    {
        // Fingerprint matches server computation but device doesn't exist
        $deviceId = 'nonexistent_device_' . uniqid();
        $token    = 'nonexistent_token_' . uniqid();
        $fingerprint = $this->fingerprintService->compute($deviceId, $token);

        Log::shouldReceive('warning')
            ->once()
            ->withArgs(function ($message) {
                return str_contains($message, 'Device not found or already migrated');
            });

        $response = $this->postJson('/api/register', $this->validPayload([
            'device_id'         => $deviceId,
            'token'             => $token,
            'guest_fingerprint' => $fingerprint,
        ]));

        $response->assertStatus(201)
            ->assertJsonPath('data.guest_synced', false);
    }

    /* ==================================================================
     * TESTS: Fingerprint validation does not break auth-only registration
     * ==================================================================*/

    /** @test */
    public function it_registers_without_guest_credentials_and_returns_guest_synced_false(): void
    {
        $response = $this->postJson('/api/register', $this->validPayload());

        $response->assertStatus(201)
            ->assertJsonPath('data.guest_synced', false)
            ->assertJsonStructure([
                'data' => ['user', 'guest_synced'],
            ]);

        $this->assertDatabaseHas('users', ['email' => $response->json('data.user.email')]);
    }

    /** @test */
    public function it_returns_201_and_guest_synced_false_for_empty_fingerprint_string(): void
    {
        $device = $this->createGuestDevice();
        $this->createFullGuestData($device);

        $response = $this->postJson('/api/register', $this->validPayload([
            'device_id'         => $device->device_id,
            'token'             => $device->token,
            'guest_fingerprint' => '',
        ]));

        $response->assertStatus(201)
            ->assertJsonPath('data.guest_synced', false);

        $this->assertDatabaseHas('guest_devices', ['id' => $device->id]);
    }

    /* ==================================================================
     * TESTS: Integrity — device_id + token must match stored values
     * ==================================================================*/

    /** @test */
    public function it_skips_sync_when_device_id_does_not_match_stored_value(): void
    {
        $device = $this->createGuestDevice();
        $this->createFullGuestData($device);

        $differentDeviceId = 'different_device_' . uniqid();
        // Compute a valid fingerprint for the non-matching combination
        $computedFp = $this->fingerprintService->compute($differentDeviceId, $device->token);

        Log::shouldReceive('warning')
            ->once()
            ->withArgs(function ($message) {
                return str_contains($message, 'Device not found or already migrated');
            });

        $response = $this->postJson('/api/register', $this->validPayload([
            'device_id'         => $differentDeviceId,  // Different from stored
            'token'             => $device->token,
            'guest_fingerprint' => $computedFp,  // Valid for THIS combination
        ]));

        $response->assertStatus(201)
            ->assertJsonPath('data.guest_synced', false);
    }

    /* ==================================================================
     * TESTS: Logging detail
     * ==================================================================*/

    /** @test */
    public function it_logs_warning_with_device_id_when_fingerprint_mismatch(): void
    {
        $device = $this->createGuestDevice();

        Log::shouldReceive('warning')
            ->once()
            ->withArgs(function ($message, $context = []) use ($device) {
                return str_contains($message, 'fingerprint mismatch')
                    && isset($context['device_id'])
                    && $context['device_id'] === $device->device_id;
            });

        $this->postJson('/api/register', $this->validPayload([
            'device_id'         => $device->device_id,
            'token'             => $device->token,
            'guest_fingerprint' => $this->tamperedFingerprint(),
        ]));
    }
}
