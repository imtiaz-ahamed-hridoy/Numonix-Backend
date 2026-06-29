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
 * Handles the full lifecycle of guest device data on registration:
 *
 *  1. Sync: reassign all server-side guest data (ear training attempts,
 *  1. Sync: reassign all server-side guest data (ear training attempts,
 *     quiz attempts, learning progress, checklist progress) to the new user.
 *     Matches primarily by guest_device_id, falling back to guest_fingerprint
 *     if needed to prevent data mismatch or loss.
 *
 *  2. Mark: set user_id on the GuestDevice so it is no longer "unmigrated".
 *
 *  3. Clean up: delete the guest device activity log entries; the GuestDevice
 *     record itself is kept for audit (with user_id populated).
 *
 * This runs ONCE during registration when the user provides device_id + token.
 */
class GuestDeviceSyncService
{
    /**
     * Sync all guest device data to the user and clean up.
     *
     * @param  User        $user    The newly registered user
     * @param  GuestDevice $device  The matched guest device record
     * @return void
     */
    public function sync(User $user, GuestDevice $device): void
    {
        DB::transaction(function () use ($user, $device) {
            // Step 1: Reassign server-side tracking data
            $this->reassignEarTrainingAttempts($user, $device);
            $this->reassignQuizAttempts($user, $device);
            $this->reassignLearningProgress($user, $device);
            $this->reassignChecklistProgress($user, $device);

            // Step 2: Mark device as migrated (sets user_id on the device record)
            $device->migrateToUser($user);

            // Step 3: Clean up guest device activity data
            $device->cleanupGuestData();
        });

        Log::info('Guest device data synced to user', [
            'user_id'          => $user->id,
            'guest_device_id'  => $device->id,
            'device_id_prefix' => substr($device->device_id, 0, 12) . '...',
        ]);
    }

    /* ------------------------------------------------------------------
     * Reassign server-side tracking (device_id + fingerprint fallback)
     * ----------------------------------------------------------------*/

    /**
     * Reassign ear training attempts from guest device to user.
     * Matches by guest_device_id, fallback to guest_fingerprint.
     */
    private function reassignEarTrainingAttempts(User $user, GuestDevice $device): void
    {
        $updated = EarTrainingQuizAttempt::whereNull('user_id')
            ->where(function ($query) use ($device) {
                $query->where('guest_device_id', $device->id);
                if ($device->guest_fingerprint) {
                    $query->orWhere('guest_fingerprint', $device->guest_fingerprint);
                }
            })
            ->update(['user_id' => $user->id]);

        if ($updated > 0) {
            Log::info('Ear training attempts reassigned', [
                'user_id'         => $user->id,
                'guest_device_id' => $device->id,
                'count'           => $updated,
            ]);
        }
    }

    /**
     * Reassign quiz attempts from guest device to user.
     * Matches by guest_device_id, fallback to guest_fingerprint.
     */
    private function reassignQuizAttempts(User $user, GuestDevice $device): void
    {
        $updated = QuizAttempt::whereNull('user_id')
            ->where(function ($query) use ($device) {
                $query->where('guest_device_id', $device->id);
                if ($device->guest_fingerprint) {
                    $query->orWhere('guest_fingerprint', $device->guest_fingerprint);
                }
            })
            ->update(['user_id' => $user->id]);

        if ($updated > 0) {
            Log::info('Quiz attempts reassigned', [
                'user_id'         => $user->id,
                'guest_device_id' => $device->id,
                'count'           => $updated,
            ]);
        }
    }

    /**
     * Reassign learning progress from guest device to user.
     */
    private function reassignLearningProgress(User $user, GuestDevice $device): void
    {
        $updated = LearningUserProgress::whereNull('user_id')
            ->where(function ($query) use ($device) {
                $query->where('guest_device_id', $device->id);
                if ($device->guest_fingerprint) {
                    $query->orWhere('guest_fingerprint', $device->guest_fingerprint);
                }
            })
            ->update(['user_id' => $user->id]);

        if ($updated > 0) {
            Log::info('Learning progress reassigned', [
                'user_id'         => $user->id,
                'guest_device_id' => $device->id,
                'count'           => $updated,
            ]);
        }
    }

    /**
     * Reassign learning checklist progress from guest device to user.
     */
    private function reassignChecklistProgress(User $user, GuestDevice $device): void
    {
        $updated = LearningChecklistProgress::whereNull('user_id')
            ->where(function ($query) use ($device) {
                $query->where('guest_device_id', $device->id);
                if ($device->guest_fingerprint) {
                    $query->orWhere('guest_fingerprint', $device->guest_fingerprint);
                }
            })
            ->update(['user_id' => $user->id]);

        if ($updated > 0) {
            Log::info('Checklist progress reassigned', [
                'user_id'         => $user->id,
                'guest_device_id' => $device->id,
                'count'           => $updated,
            ]);
        }
    }
}
