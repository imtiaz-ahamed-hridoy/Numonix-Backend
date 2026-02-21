<?php

namespace App\Services\Auth;

use App\Events\UserRegistered;
use App\Repositories\Interfaces\UserRepositoryInterface;
use App\Services\Auth\EmailVerificationService;
use App\Traits\ApiResponse;
use Illuminate\Support\Facades\DB;
use Throwable;

class RegistrationService
{
    use ApiResponse;

    protected UserRepositoryInterface $userRepository;

    protected EmailVerificationService $emailVerificationService;

    public function __construct(
        UserRepositoryInterface $userRepository,
        EmailVerificationService $emailVerificationService
    ) {
        $this->userRepository = $userRepository;
        $this->emailVerificationService = $emailVerificationService;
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
            // Create user
            $user = $this->userRepository->create($userData);

            // Generate OTP and send email
            $otpResult = $this->emailVerificationService->sendVerificationOtp($user->email);

            // Commit transaction
            DB::commit();

            return [
                'user' => $user,
                'otp'   => $otpResult['otp'] ?? null,
            ];
        } catch (Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
