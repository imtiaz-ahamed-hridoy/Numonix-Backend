<?php

namespace Tests\Unit\Services;

use App\Exceptions\GuestDeviceSyncException;
use App\Models\GuestDevice;
use App\Models\User;
use App\Repositories\Interfaces\UserRepositoryInterface;
use App\Services\Auth\EmailVerificationService;
use App\Services\Auth\RegistrationService;
use App\Services\GuestDeviceSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Mockery;
use Tests\TestCase;

/**
 * Unit tests for RegistrationService.
 *
 * Services are tested with mocked dependencies so the tests are fast and
 * deterministic. RefreshDatabase is still used to ensure the DB starts clean
 * for the integration-style assertions.
 */
class RegistrationServiceTest extends TestCase
{
    use RefreshDatabase;

    private RegistrationService $service;
    private UserRepositoryInterface $userRepo;
    private EmailVerificationService $emailService;
    private GuestDeviceSyncService $syncService;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();

        $this->userRepo     = Mockery::mock(UserRepositoryInterface::class);
        $this->emailService = Mockery::mock(EmailVerificationService::class);
        $this->syncService  = Mockery::mock(GuestDeviceSyncService::class);

        $this->service = new RegistrationService(
            $this->userRepo,
            $this->emailService,
            $this->syncService
        );
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    /* ------------------------------------------------------------------
     * Helpers
     * ----------------------------------------------------------------*/

    private function fakeUser(int $id = 1, string $email = 'test@example.com'): User
    {
        $user       = Mockery::mock(User::class)->makePartial();
        $user->id    = $id;
        $user->email = $email;
        return $user;
    }

    /* ------------------------------------------------------------------
     * Registration without guest device
     * ----------------------------------------------------------------*/

    /** @test */
    public function it_creates_user_and_sends_otp_without_guest_device(): void
    {
        $user = $this->fakeUser();

        $this->userRepo
            ->shouldReceive('create')
            ->once()
            ->andReturn($user);

        $this->emailService
            ->shouldReceive('sendVerificationOtp')
            ->once()
            ->with($user->email)
            ->andReturn(['status' => true, 'otp' => '1234', 'code' => 200]);

        $this->syncService->shouldNotReceive('sync');

        $result = $this->service->registerUser([
            'name'     => 'Test User',
            'email'    => 'test@example.com',
            'password' => 'Password@123',
        ]);

        $this->assertSame($user, $result['user']);
        $this->assertSame('1234', $result['otp']);
        $this->assertFalse($result['guest_synced']);
    }

    /* ------------------------------------------------------------------
     * Registration WITH guest device
     * ----------------------------------------------------------------*/

    /** @test */
    public function it_syncs_guest_device_when_device_id_and_token_match(): void
    {
        $user   = User::factory()->create();
        $device = GuestDevice::create([
            'device_id'         => 'dev_abc',
            'token'             => 'tok_xyz',
            'guest_fingerprint' => 'fp_abc',
        ]);

        $this->userRepo
            ->shouldReceive('create')
            ->once()
            ->andReturn($user);

        $this->emailService
            ->shouldReceive('sendVerificationOtp')
            ->once()
            ->andReturn(['status' => true, 'otp' => '5678', 'code' => 200]);

        $this->syncService
            ->shouldReceive('sync')
            ->once()
            ->with($user, Mockery::type(GuestDevice::class));

        $result = $this->service->registerUser([
            'name'      => 'Test User',
            'email'     => $user->email,
            'password'  => 'Password@123',
            'device_id' => 'dev_abc',
            'token'     => 'tok_xyz',
            'guest_fingerprint' => 'fp_abc',
        ]);

        $this->assertTrue($result['guest_synced']);
    }

    /** @test */
    public function it_does_not_sync_when_device_id_does_not_match(): void
    {
        $user = $this->fakeUser();

        $this->userRepo->shouldReceive('create')->once()->andReturn($user);
        $this->emailService->shouldReceive('sendVerificationOtp')->once()
            ->andReturn(['status' => true, 'otp' => '0000', 'code' => 200]);

        $this->syncService->shouldNotReceive('sync');

        $result = $this->service->registerUser([
            'name'      => 'Test User',
            'email'     => 'none@example.com',
            'password'  => 'Password@123',
            'device_id' => 'non_existent_device',
            'token'     => 'non_existent_token',
            'guest_fingerprint' => 'does_not_match',
        ]);

        $this->assertFalse($result['guest_synced']);
    }

    /** @test */
    public function it_does_not_sync_an_already_migrated_device(): void
    {
        $existingUser = User::factory()->create();
        $user         = User::factory()->create();

        // Device already migrated (user_id is set)
        GuestDevice::create([
            'device_id'         => 'dev_migrated',
            'token'             => 'tok_migrated',
            'guest_fingerprint' => 'fp_migrated',
            'user_id'           => $existingUser->id,
        ]);

        $this->userRepo->shouldReceive('create')->once()->andReturn($user);
        $this->emailService->shouldReceive('sendVerificationOtp')->once()
            ->andReturn(['status' => true, 'otp' => '1111', 'code' => 200]);

        $this->syncService->shouldNotReceive('sync');

        $result = $this->service->registerUser([
            'name'      => 'New User',
            'email'     => $user->email,
            'password'  => 'Password@123',
            'device_id' => 'dev_migrated',
            'token'     => 'tok_migrated',
            'guest_fingerprint' => 'fp_migrated',
        ]);

        $this->assertFalse($result['guest_synced']);
    }

    /* ------------------------------------------------------------------
     * Resilience: sync failure must not abort registration
     * ----------------------------------------------------------------*/

    /** @test */
    public function it_succeeds_when_sync_throws_guest_device_sync_exception(): void
    {
        $user   = User::factory()->create();
        $device = GuestDevice::create([
            'device_id'         => 'dev_fail',
            'token'             => 'tok_fail',
            'guest_fingerprint' => 'fp_fail',
        ]);

        $this->userRepo->shouldReceive('create')->once()->andReturn($user);
        $this->emailService->shouldReceive('sendVerificationOtp')->once()
            ->andReturn(['status' => true, 'otp' => '2222', 'code' => 200]);

        $this->syncService
            ->shouldReceive('sync')
            ->once()
            ->andThrow(new GuestDeviceSyncException('DB error during sync'));

        Log::shouldReceive('error')->atLeast()->once();

        $result = $this->service->registerUser([
            'name'      => 'Fail Sync User',
            'email'     => $user->email,
            'password'  => 'Password@123',
            'device_id' => 'dev_fail',
            'token'     => 'tok_fail',
            'guest_fingerprint' => 'fp_fail',
        ]);

        // Registration succeeded
        $this->assertSame($user, $result['user']);
        // Sync did not succeed
        $this->assertFalse($result['guest_synced']);
    }

    /** @test */
    public function it_succeeds_when_sync_throws_an_unexpected_throwable(): void
    {
        $user   = User::factory()->create();
        $device = GuestDevice::create([
            'device_id'         => 'dev_unexpected',
            'token'             => 'tok_unexpected',
            'guest_fingerprint' => 'fp_unexpected',
        ]);

        $this->userRepo->shouldReceive('create')->once()->andReturn($user);
        $this->emailService->shouldReceive('sendVerificationOtp')->once()
            ->andReturn(['status' => true, 'otp' => '3333', 'code' => 200]);

        $this->syncService
            ->shouldReceive('sync')
            ->once()
            ->andThrow(new \RuntimeException('Totally unexpected error'));

        Log::shouldReceive('error')->atLeast()->once();

        $result = $this->service->registerUser([
            'name'      => 'Unexpected User',
            'email'     => $user->email,
            'password'  => 'Password@123',
            'device_id' => 'dev_unexpected',
            'token'     => 'tok_unexpected',
            'guest_fingerprint' => 'fp_unexpected',
        ]);

        $this->assertFalse($result['guest_synced']);
        $this->assertSame($user, $result['user']);
    }

    /* ------------------------------------------------------------------
     * device_id / token are stripped from user data
     * ----------------------------------------------------------------*/

    /** @test */
    public function it_strips_device_id_and_token_from_user_data_before_creating(): void
    {
        $user = $this->fakeUser();

        $this->userRepo
            ->shouldReceive('create')
            ->once()
            ->with(Mockery::not(Mockery::hasKey('device_id')))
            ->andReturn($user);

        $this->emailService->shouldReceive('sendVerificationOtp')->once()
            ->andReturn(['status' => true, 'otp' => '9999', 'code' => 200]);

        $result = $this->service->registerUser([
            'name'      => 'Strip Test',
            'email'     => 'strip@example.com',
            'password'  => 'Password@123',
            'device_id' => 'should_be_stripped',
            'token'     => 'should_be_stripped_too',
            'guest_fingerprint' => 'should_be_stripped_too',
        ]);

        $this->assertFalse($result['guest_synced']);
    }
}
