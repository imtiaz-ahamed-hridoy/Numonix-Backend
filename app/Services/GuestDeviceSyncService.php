<?php

namespace App\Services;

use App\Models\EarTrainingQuizAttempt;
use App\Models\GuestDevice;
use App\Models\LearningUserProgress;
use App\Models\LearningChecklistProgress;
use App\Models\QuizAttempt;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Handles the full lifecycle of guest device data:
 * 1. Syncs all server-side guest data (progress, attempts, preferences) into the user account
 * 2. Reassigns fingerprint-based attempts to the user
 * 3. Cleans up guest device and associated data
 *
 * This runs ONCE during registration when the user provides device_id + token.
 */
class GuestDeviceSyncService
{
    /**
     * Sync all guest device data to the user and clean up.
     *
     * @param  User         $user       The newly registered user
     * @param  GuestDevice  $device     The guest device record
     * @param  array|null   $guestData  Optional guest data from Flutter (learning_progress, etc.)
     * @return void
     */
    public function sync(User $user, GuestDevice $device): void
    {
        DB::transaction(function () use ($user, $device) {
            // Step 1: Reassign server-side tracking (quizzes, ear training, learning progress)
            $this->reassignEarTrainingAttempts($user, $device);
            $this->reassignQuizAttempts($user, $device);
            $this->reassignLearningProgress($user, $device);
            $this->reassignChecklistProgress($user, $device);

            // Step 3: Mark device as migrated
            $device->migrateToUser($user);

            // Step 4: Clean up guest device and associated data
            $device->cleanupGuestData();
        });

        Log::info('Guest device data synced for user', [
            'user_id'   => $user->id,
            'device_id' => substr($device->device_id, 0, 12) . '...',
        ]);
    }

    /* ------------------------------------------------------------------
     * Reassign server-side tracking
     * ----------------------------------------------------------------*/

    private function reassignEarTrainingAttempts(User $user, GuestDevice $device): void
    {
        $updated = EarTrainingQuizAttempt::where(function ($query) use ($device) {
                $query->where('guest_device_id', $device->id);
                if ($device->guest_fingerprint) {
                    $query->orWhere('guest_fingerprint', $device->guest_fingerprint);
                }
            })
            ->whereNull('user_id')
            ->update(['user_id' => $user->id]);

        if ($updated > 0) {
            Log::info('Ear training attempts reassigned by device sync', [
                'user_id' => $user->id,
                'count'   => $updated,
            ]);
        }
    }

    private function reassignQuizAttempts(User $user, GuestDevice $device): void
    {
        $updated = QuizAttempt::where(function ($query) use ($device) {
                $query->where('guest_device_id', $device->id);
                if ($device->guest_fingerprint) {
                    $query->orWhere('guest_fingerprint', $device->guest_fingerprint);
                }
            })
            ->whereNull('user_id')
            ->update(['user_id' => $user->id]);

        if ($updated > 0) {
            Log::info('Quiz attempts reassigned by device sync', [
                'user_id' => $user->id,
                'count'   => $updated,
            ]);
        }
    }

    private function reassignLearningProgress(User $user, GuestDevice $device): void
    {
        $updated = LearningUserProgress::where('guest_device_id', $device->id)
            ->whereNull('user_id')
            ->update(['user_id' => $user->id]);

        if ($updated > 0) {
            Log::info('Learning progress reassigned by device sync', [
                'user_id' => $user->id,
                'count'   => $updated,
            ]);
        }
    }

    private function reassignChecklistProgress(User $user, GuestDevice $device): void
    {
        $updated = LearningChecklistProgress::where('guest_device_id', $device->id)
            ->whereNull('user_id')
            ->update(['user_id' => $user->id]);

        if ($updated > 0) {
            Log::info('Learning checklist progress reassigned by device sync', [
                'user_id' => $user->id,
                'count'   => $updated,
            ]);
        }
    }
}
