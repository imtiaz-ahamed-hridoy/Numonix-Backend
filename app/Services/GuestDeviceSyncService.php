<?php

namespace App\Services;

use App\Models\EarTrainingQuizAttempt;
use App\Models\GuestDevice;
use App\Models\LearningUserProgress;
use App\Models\QuizAttempt;
use App\Models\User;
use App\Models\UserPreference;
use App\Models\UserCookieSetting;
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
    public function sync(User $user, GuestDevice $device, ?array $guestData = null): void
    {
        DB::transaction(function () use ($user, $device, $guestData) {
            // Step 1: Sync any explicit guest_data payload from Flutter
            if ($guestData) {
                $this->migrateLearningProgress($user, $guestData['learning_progress'] ?? []);
                $this->migrateQuizAttempts($user, $guestData['quiz_attempts'] ?? []);
                $this->migrateEarTrainingProgress($user, $guestData['ear_training_progress'] ?? []);
                $this->migratePreferences($user, $guestData['preferences'] ?? []);
            }

            // Step 2: Reassign server-side attempts by guest_fingerprint
            if ($device->guest_fingerprint) {
                $this->reassignEarTrainingAttempts($user, $device);
                $this->reassignQuizAttempts($user, $device);
            }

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
     * Guest data migration (from Flutter payload)
     * ----------------------------------------------------------------*/

    private function migrateLearningProgress(User $user, array $items): void
    {
        foreach ($items as $item) {
            if (empty($item['learning_id'])) continue;

            LearningUserProgress::updateOrCreate(
                ['user_id' => $user->id, 'learning_id' => (int) $item['learning_id']],
                ['is_completed' => (bool) ($item['is_completed'] ?? false)]
            );
        }
    }

    private function migrateQuizAttempts(User $user, array $items): void
    {
        foreach ($items as $item) {
            if (empty($item['quiz_id'])) continue;

            $exists = QuizAttempt::where('quiz_id', $item['quiz_id'])
                ->where('user_id', $user->id)->exists();

            if ($exists) continue;

            QuizAttempt::create([
                'quiz_id'             => (int) $item['quiz_id'],
                'user_id'             => $user->id,
                'total_questions'     => (int) ($item['total_questions'] ?? 0),
                'attempted_questions' => (int) ($item['attempted_questions'] ?? 0),
                'correct_answers'     => (int) ($item['correct_answers'] ?? 0),
                'score'               => (int) ($item['score'] ?? 0),
                'answers_data'        => $item['answers_data'] ?? [],
            ]);
        }
    }

    private function migrateEarTrainingProgress(User $user, array $items): void
    {
        foreach ($items as $item) {
            if (empty($item['ear_training_quiz_id'])) continue;

            $exists = EarTrainingQuizAttempt::where('ear_training_quiz_id', $item['ear_training_quiz_id'])
                ->where('user_id', $user->id)->exists();

            if ($exists) continue;

            EarTrainingQuizAttempt::create([
                'user_id'                => $user->id,
                'ear_training_quiz_id'   => (int) $item['ear_training_quiz_id'],
                'total_questions'        => (int) ($item['total_questions'] ?? 0),
                'correct_answers'        => (int) ($item['correct_answers'] ?? 0),
                'score'                  => (int) ($item['score'] ?? 0),
                'status'                 => $item['status'] ?? 'in_progress',
                'answered_question_ids'  => $item['answered_question_ids'] ?? [],
                'hint_used_question_ids' => $item['hint_used_question_ids'] ?? [],
                'total_hints_used'       => (int) ($item['total_hints_used'] ?? 0),
            ]);
        }
    }

    private function migratePreferences(User $user, array $prefs): void
    {
        foreach ($prefs as $key => $value) {
            if (empty($key) || !is_string($key)) continue;

            UserPreference::updateOrCreate(
                ['user_id' => $user->id, 'key' => $key],
                ['value' => is_array($value) ? json_encode($value) : (string) $value]
            );
        }
    }

    /* ------------------------------------------------------------------
     * Reassign server-side attempts (by guest_fingerprint)
     * ----------------------------------------------------------------*/

    private function reassignEarTrainingAttempts(User $user, GuestDevice $device): void
    {
        $updated = EarTrainingQuizAttempt::where('guest_fingerprint', $device->guest_fingerprint)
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
        $updated = QuizAttempt::where('guest_fingerprint', $device->guest_fingerprint)
            ->whereNull('user_id')
            ->update(['user_id' => $user->id]);

        if ($updated > 0) {
            Log::info('Quiz attempts reassigned by device sync', [
                'user_id' => $user->id,
                'count'   => $updated,
            ]);
        }
    }
}
