<?php

namespace App\Services\Auth;

use App\Events\UserRegistered;
use App\Repositories\Interfaces\UserRepositoryInterface;
use App\Traits\ApiResponse;
use Illuminate\Support\Facades\DB;
use Throwable;

class RegistrationService
{
    use ApiResponse;

    protected UserRepositoryInterface $userRepository;

    public function __construct(UserRepositoryInterface $userRepository)
    {
        $this->userRepository = $userRepository;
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

            // Dispatch event
            event(new UserRegistered($user));

            // Generate token
            $token = $user->createToken('AuthToken')->plainTextToken;

            // Commit transaction
            DB::commit();

            return [
                'user' => $user,
                'token' => $token,
            ];
        } catch (Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
