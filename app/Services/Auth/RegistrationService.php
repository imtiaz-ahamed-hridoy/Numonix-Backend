<?php

namespace App\Services\Auth;

use App\Repositories\Interfaces\UserRepositoryInterface;
use App\Services\Auth\EmailVerificationService;
use App\Services\GuestDataMigrationService;
use App\Traits\ApiResponse;
use Illuminate\Support\Facades\DB;
use Throwable;

class RegistrationService
{
    use ApiResponse;

    protected UserRepositoryInterface $userRepository;

    protected EmailVerificationService $emailVerificationService;

    protected GuestDataMigrationService $guestMigrationService;

    public function __construct(
        UserRepositoryInterface $userRepository,
        EmailVerificationService $emailVerificationService,
        GuestDataMigrationService $guestMigrationService
    ) {
        $this->userRepository = $userRepository;
        $this->emailVerificationService = $emailVerificationService;
        $this->guestMigrationService = $guestMigrationService;
    }

    /**
     * Register a new user
     *
     * @throws Throwable
     */
    public function registerUser(array $userData): array
    {
        DB::beginTransaction();

        try {
            // Extract guest data before user creation (not a DB field)
            $guestData = $userData['guest_data'] ?? null;
            unset($userData['guest_data']);

            // Create user
            $user = $this->userRepository->create($userData);

            // Generate OTP and send email
            $otpResult = $this->emailVerificationService->sendVerificationOtp($user->email);

            // Migrate guest data if provided (one-way, runs only on registration)
            if (!empty($guestData) && is_array($guestData)) {
                $this->guestMigrationService->migrate($user, $guestData);
            }

            // Commit transaction
            DB::commit();

            return [
                'user' => $user,
                'otp'  => $otpResult['otp'] ?? null,
            ];
        } catch (Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
