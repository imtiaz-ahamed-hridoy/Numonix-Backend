<?php

namespace App\Services;

use App\Models\EarTrainingQuizAttempt;
use App\Models\LearningUserProgress;
use App\Models\QuizAttempt;
use App\Models\User;
use App\Models\UserPreference;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * @deprecated Superseded by GuestDeviceSyncService.
 *
 * Guest data is now tracked server-side by device_id + token
 * (via /api/guest/identify). When registering, the device_id + token
 * match a GuestDevice record, and GuestDeviceSyncService handles
 * the full sync + cleanup.
 *
 * This legacy service remains for backward compatibility with older
 * Flutter clients that still send guest_data payloads.
 * Will be removed in a future release.
 */
class GuestDataMigrationService
{
    /**
     * Migrate guest data into the given user's account.
     *
     * Expected $guestData structure (all keys optional):
     * {
     *   "learning_progress": [
     *     { "learning_id": 1, "is_completed": true },
     *     ...
     *   ],
     *   "quiz_attempts": [
     *     {
     *       "quiz_id": 1,
     *       "total_questions": 5,
     *       "attempted_questions": 5,
     *       "correct_answers": 4,
     *       "score": 80,
     *       "answers_data": [...]
     *     },
     *     ...
     *   ],
     *   "ear_training_progress": [
     *     {
     *       "ear_training_quiz_id": 1,
     *       "total_questions": 10,
     *       "correct_answers": 8,
     *       "score": 80,
     *       "status": "completed",
     *       "answered_question_ids": [1,2,3],
     *       "hint_used_question_ids": [],
     *       "total_hints_used": 0
     *     },
     *     ...
     *   ],
     *   "preferences": {
     *     "bpm": "120",
     *     "hierarchical_view": "tree",
     *     ...
     *   }
     * }
     *
     * If $fingerprint is provided, any server-side EarTrainingQuizAttempt and
     * QuizAttempt records created by this guest device (via quiz submit, retry,
     * nextQuestion, tonicRootHint) that still have user_id = null will be
     * reassigned to the new user.
     */
    public function migrate(User $user, array $guestData, ?string $fingerprint = null): void
    {
        DB::transaction(function () use ($user, $guestData, $fingerprint) {
            $this->migrateLearningProgress($user, $guestData['learning_progress'] ?? []);
            $this->migrateQuizAttempts($user, $guestData['quiz_attempts'] ?? []);
            $this->migrateEarTrainingProgress($user, $guestData['ear_training_progress'] ?? []);
            $this->migratePreferences($user, $guestData['preferences'] ?? []);

            // Second pass: reassign any server-side attempts that were created
            // by this guest device via quiz submit, nextQuestion, tonicRootHint
            // but are not yet linked to a user account.
            if ($fingerprint !== null) {
                $this->reassignAttemptsByFingerprint($user, $fingerprint);
                $this->reassignQuizAttemptsByFingerprint($user, $fingerprint);
            }
        });

        Log::info('Guest data migrated for user', ['user_id' => $user->id]);
    }

    /* ------------------------------------------------------------------
     * Learning progress
     * ----------------------------------------------------------------*/
    private function migrateLearningProgress(User $user, array $items): void
    {
        foreach ($items as $item) {
            if (empty($item['learning_id'])) {
                continue;
            }

            LearningUserProgress::updateOrCreate(
                [
                    'user_id'     => $user->id,
                    'learning_id' => (int) $item['learning_id'],
                ],
                [
                    'is_completed' => (bool) ($item['is_completed'] ?? false),
                ]
            );
        }
    }

    /* ------------------------------------------------------------------
     * Quiz attempts (lesson quizzes)
     * ----------------------------------------------------------------*/
    private function migrateQuizAttempts(User $user, array $items): void
    {
        foreach ($items as $item) {
            if (empty($item['quiz_id'])) {
                continue;
            }

            // Only insert if the user doesn't already have an attempt for this quiz
            $exists = QuizAttempt::where('quiz_id', $item['quiz_id'])
                ->where('user_id', $user->id)
                ->exists();

            if ($exists) {
                continue;
            }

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

    /* ------------------------------------------------------------------
     * Ear Training progress
     * ----------------------------------------------------------------*/
    private function migrateEarTrainingProgress(User $user, array $items): void
    {
        foreach ($items as $item) {
            if (empty($item['ear_training_quiz_id'])) {
                continue;
            }

            $exists = EarTrainingQuizAttempt::where('ear_training_quiz_id', $item['ear_training_quiz_id'])
                ->where('user_id', $user->id)
                ->exists();

            if ($exists) {
                continue;
            }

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

    /* ------------------------------------------------------------------
     * Preferences (key-value pairs)
     * ----------------------------------------------------------------*/
    private function migratePreferences(User $user, array $prefs): void
    {
        foreach ($prefs as $key => $value) {
            if (empty($key) || !is_string($key)) {
                continue;
            }

            UserPreference::updateOrCreate(
                [
                    'user_id' => $user->id,
                    'key'     => $key,
                ],
                [
                    'value' => is_array($value) ? json_encode($value) : (string) $value,
                ]
            );
        }
    }

    /* ------------------------------------------------------------------
     * Reassign server-side EarTraining attempts by guest fingerprint
     * ----------------------------------------------------------------*/
    private function reassignAttemptsByFingerprint(User $user, string $fingerprint): void
    {
        $updated = EarTrainingQuizAttempt::where('guest_fingerprint', $fingerprint)
            ->whereNull('user_id')
            ->update(['user_id' => $user->id]);

        if ($updated > 0) {
            Log::info('Ear training attempts reassigned by fingerprint', [
                'user_id'    => $user->id,
                'fingerprint' => substr($fingerprint, 0, 12) . '...',
                'count'      => $updated,
            ]);
        }
    }

    /* ------------------------------------------------------------------
     * Reassign server-side Quiz attempts by guest fingerprint
     * ----------------------------------------------------------------*/
    private function reassignQuizAttemptsByFingerprint(User $user, string $fingerprint): void
    {
        $updated = QuizAttempt::where('guest_fingerprint', $fingerprint)
            ->whereNull('user_id')
            ->update(['user_id' => $user->id]);

        if ($updated > 0) {
            Log::info('Quiz attempts reassigned by fingerprint', [
                'user_id'    => $user->id,
                'fingerprint' => substr($fingerprint, 0, 12) . '...',
                'count'      => $updated,
            ]);
        }
    }
}
