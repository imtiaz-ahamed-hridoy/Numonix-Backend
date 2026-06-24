<?php

namespace App\Services\Auth;

use App\Models\GuestDevice;
use App\Repositories\Interfaces\UserRepositoryInterface;
use App\Services\Auth\EmailVerificationService;
use App\Services\GuestDeviceSyncService;
use App\Traits\ApiResponse;
use Illuminate\Support\Facades\DB;
use Throwable;

class RegistrationService
{
    use ApiResponse;

    protected UserRepositoryInterface $userRepository;

    protected EmailVerificationService $emailVerificationService;

    protected GuestDeviceSyncService $guestDeviceSyncService;

    public function __construct(
        UserRepositoryInterface $userRepository,
        EmailVerificationService $emailVerificationService,
        GuestDeviceSyncService $guestDeviceSyncService
    ) {
        $this->userRepository = $userRepository;
        $this->emailVerificationService = $emailVerificationService;
        $this->guestDeviceSyncService = $guestDeviceSyncService;
    }

    /**
     * Register a new user.
     *
     * Guest data is tracked server-side by device_id + token
     * (from /api/guest/identify). When the user registers with
     * matching device_id + token, the system will:
     *  1. Find the GuestDevice record matching device_id + token
     *  2. Sync all guest data (progress, attempts, preferences) to the user
     *  3. Clean up the guest device and associated data
     *
     * @throws Throwable
     */
    public function registerUser(array $userData): array
    {
        DB::beginTransaction();

        try {
            // Deprecated: guest_data payload (no longer the primary mechanism).
            // Guest data is now tracked server-side via device_id + token.
            $guestData = $userData['guest_data'] ?? null;
            unset($userData['guest_data']);

            // Extract device identity from request
            $deviceId = $userData['device_id'] ?? null;
            $token    = $userData['token'] ?? null;
            unset($userData['device_id'], $userData['token']);

            // Create user
            $user = $this->userRepository->create($userData);

            // Generate OTP and send email
            $otpResult = $this->emailVerificationService->sendVerificationOtp($user->email);

            // Sync guest device data if device_id + token provided
            // This is the primary mechanism — all guest activity is tracked
            // server-side against the GuestDevice record.
            if ($deviceId && $token) {
                $device = GuestDevice::where('device_id', $deviceId)
                    ->where('token', $token)
                    ->first();

                if ($device) {
                    // Sync guest data using the device-based system
                    $this->guestDeviceSyncService->sync($user, $device, $guestData);
                }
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
