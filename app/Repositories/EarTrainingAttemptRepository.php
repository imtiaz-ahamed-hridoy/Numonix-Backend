<?php

namespace App\Repositories;

use App\Models\EarTrainingQuizAttempt;
use App\Repositories\Interfaces\EarTrainingAttemptRepositoryInterface;
use Illuminate\Support\Collection;

/**
 * Repository implementation for ear training quiz attempt data access.
 */
class EarTrainingAttemptRepository implements EarTrainingAttemptRepositoryInterface
{
    public function create(array $data): EarTrainingQuizAttempt
    {
        return EarTrainingQuizAttempt::create($data);
    }

    public function getAttemptsForUser(int $userId): Collection
    {
        return EarTrainingQuizAttempt::where('user_id', $userId)->get();
    }

    public function getAttemptsForGuest(int $guestDeviceId): Collection
    {
        return EarTrainingQuizAttempt::where('guest_device_id', $guestDeviceId)
            ->whereNull('user_id')
            ->get();
    }

    public function reassignByGuestDeviceId(int $guestDeviceId, int $userId): int
    {
        return EarTrainingQuizAttempt::where('guest_device_id', $guestDeviceId)
            ->whereNull('user_id')
            ->update(['user_id' => $userId]);
    }
}

