<?php

namespace App\Http\Controllers\API\EarTraining;

use App\Http\Controllers\Controller;
use App\Models\EarTrainingLevel;
use App\Models\EarTrainingQuiz;
use App\Models\EarTrainingQuestion;
use App\Models\EarTrainingQuizAttempt;
use App\Models\GuestDevice;
use App\Services\ContentAccessConfig;
use App\Traits\ApiResponse;
use App\Traits\GeneratesGuestFingerprint;
use Illuminate\Http\Request;

class EarTrainingApiController extends Controller
{
    use ApiResponse;
    use GeneratesGuestFingerprint;

    /**
     * GET /api/ear-training/levels
     * Works for both guests and authenticated users.
     *
     * State logic (per level) — per PDF spec:
     *   - "not-started"  → no quiz in the level has ever been attempted
     *   - "practised"    → at least one quiz has been attempted (never reverts)
     *   - "locked"       → access gate applied
     *
     * Score is returned on a 0-10 scale (bestScore) with a passed flag
     * when bestScore >= 8.
     *
     * No "completed", "continue", or "in_progress" states are used.
     * Levels are always replayable.
     */
    public function levels()
    {
        $user = auth('sanctum')->user();

        // Eager-load quizzes (with question counts) in 2 queries — no N+1
        $levels = EarTrainingLevel::where('status', 'published')
            ->orderBy('id', 'ASC')
            ->with(['quizzes' => function ($q) {
                $q->where('status', 'published')
                  ->withCount('questions');
            }])
            ->get();

        // Count total questions across all levels (for overall_progress.total)
        $totalQuestionsOverall = $levels->sum(function ($level) {
            return $level->quizzes->sum('questions_count');
        });

        // Batch-load all attempts for this user/device in 1 query
        $userAttempts = $this->getAttemptsForUser($user);

        // overall_progress: count answered questions, including in-progress attempts.
        $overallCompleted = $userAttempts->sum(fn ($attempt) => $this->completedQuestionCount($attempt));

        // Track position per difficulty tier for free-tier gating
        $difficultyPositions = [];

        $levelsData = $levels->map(function ($level) use ($userAttempts, $user, &$difficultyPositions) {
            $difficulty = strtolower($level->level ?? '');
            $difficultyPositions[$difficulty] = ($difficultyPositions[$difficulty] ?? 0) + 1;
            $positionInDifficulty = $difficultyPositions[$difficulty];

            $levelQuizzes  = $level->quizzes;
            $levelQuizIds  = $levelQuizzes->pluck('id')->toArray();
            $totalQuizzes  = $levelQuizzes->count();

            // Total questions inside this level
            $totalExercises = $levelQuizzes->sum('questions_count');

            // Attempts for this level's quizzes
            $levelAttempts = $userAttempts->whereIn('ear_training_quiz_id', $levelQuizIds);
            $completedAttempts = $levelAttempts->where('status', 'completed');
            $completedQuizzes  = $completedAttempts->count();

            // Exercises completed = answered questions, including in-progress attempts.
            $exercisesCompleted = $levelAttempts->sum(fn ($attempt) => $this->completedQuestionCount($attempt));

            // Accuracy calculation
            $correctAnswers = $levelAttempts->sum(fn ($a) => (int) $a->correct_answers);
            $accuracy = $exercisesCompleted > 0
                ? round(($correctAnswers / $exercisesCompleted) * 100)
                : 0;

            // Best score and last practised for this level
            $bestScore     = $levelAttempts->max('score');
            $lastPractised = $levelAttempts->max('updated_at');

            // Level number (1-based position among all published levels)
            $levelNumber = EarTrainingLevel::where('status', 'published')
                ->where('id', '<=', $level->id)
                ->count();

            // State logic per PDF spec:
            //   - No attempts ever → "not-started"
            //   - At least one attempt exists → "practised" (never reverts)
            //   - Access gate → "locked"
            $hasAttempts = $levelAttempts->count() > 0 || $exercisesCompleted > 0;

            // Content gating
            $access = ContentAccessConfig::isEarTrainingLevelAccessible($level, $user, $positionInDifficulty);

            // Convert best_score from 0-100 to 0-10 per PDF spec
            $bestScoreOutOf10 = $bestScore !== null ? (int) round($bestScore / 10) : null;

            return [
                'id'                  => $level->id,
                'name'                => $level->level,
                'level'               => $level->level,
                'subtitle'            => $level->short_description,
                'short_description'   => $level->short_description,
                'description'         => $level->description,
                'icon'                => $level->icon,
                'level_number'        => $levelNumber,
                // Use raw original to distinguish null (use tier toggle) from
                // explicit false (individual override). The boolean cast in the
                // model converts null to false, so we must check the raw value.
                'is_premium'          => $level->getRawOriginal('is_premium') !== null
                    ? (bool) $level->is_premium
                    : ContentAccessConfig::isEarTrainingLevelPremium($difficulty),
                'is_locked'           => $access['is_locked'],
                'lock_reason'         => $access['lock_reason'],
                'is_guest_accessible' => $access['is_guest_accessible'],
                'hide_sublisting'     => $access['hide_sublisting'],
                'accuracy'            => $accuracy,
                'exercises_completed' => $exercisesCompleted,
                'total_exercises'     => $totalExercises,
                'quizzes_completed'   => $completedQuizzes,
                'total_quizzes'       => $totalQuizzes,
                'bestScore'           => $bestScoreOutOf10,
                'passed'              => $bestScoreOutOf10 !== null && $bestScoreOutOf10 >= 8,
                'lastPractised'       => $lastPractised ? $lastPractised->toIso8601String() : null,
                'status'              => $access['is_locked'] ? 'locked' : ($hasAttempts ? 'practised' : 'not-started'),
            ];

        });

        $overallPercent = $totalQuestionsOverall > 0
            ? (int) round(($overallCompleted / $totalQuestionsOverall) * 100)
            : 0;

        return $this->success('Ear training levels fetched successfully.', [
            'overall_progress' => [
                'answered' => $overallCompleted,
                'total'    => $totalQuestionsOverall,
                'percent'  => $overallPercent,
            ],
            'levels' => $levelsData,
        ]);
    }

    /**
     * GET /api/ear-training/levels/quizzes/{levelId}
     * Works for both guests and authenticated users.
     *
     * State logic (per quiz) — per PDF spec:
     *   - "not-started"  → no attempt exists
     *   - "practised"    → at least one attempt exists (never reverts)
     *   - "locked"       → premium gate (at the level level)
     *
     * Score is returned on a 0-10 scale with a passed flag
     * when best_score >= 8.
     */
    public function quizzesByLevel($levelId)
    {
        $user = auth('sanctum')->user();

        $level = EarTrainingLevel::findOrFail($levelId);

        // Check level access
        $positionInDifficulty = $this->getLevelPositionInDifficulty($level);
        $access = ContentAccessConfig::isEarTrainingLevelAccessible($level, $user, $positionInDifficulty);

        if ($access['is_locked']) {
            return $this->error('This level requires a subscription to access.', 403, [
                'lock_reason' => $access['lock_reason'],
            ]);
        }

        $quizzes = EarTrainingQuiz::where('ear_training_level_id', $levelId)
            ->where('status', 'published')
            ->withCount('questions')
            ->orderBy('id', 'ASC')
            ->get();

        $quizIds = $quizzes->pluck('id');

        // Load ALL attempts grouped by quiz_id (multiple retries per quiz)
        $allAttempts = $this->getAttemptsForUser($user)
            ->whereIn('ear_training_quiz_id', $quizIds)
            ->groupBy('ear_training_quiz_id');

        // Pre-compute quiz numbers (1-based position within the level, ordered by id)
        $quizNumbers = $quizIds->values()->mapWithKeys(fn ($id, $idx) => [$id => $idx + 1]);

        // After the level gate passed (ContentAccessConfig), all quizzes are accessible.
        // The is_premium flag is derived from ContentAccessConfig so it reflects
        // the dashboard toggle and individual overrides correctly.
        $isLevelPremium = $level->is_premium === true
            || ContentAccessConfig::isEarTrainingLevelPremium(strtolower($level->level ?? ''));

        $quizzesData = $quizzes->map(function ($quiz) use ($allAttempts, $isLevelPremium, $level, $quizNumbers) {
            $quizAttempts   = $allAttempts->get($quiz->id, collect());
            $totalQuestions = $quiz->questions_count;
            $latestAttempt  = $quizAttempts->sortByDesc('id')->first();

            // State logic per PDF spec:
            //   - No attempt → "not-started"
            //   - At least one attempt exists → "practised" (never reverts)
            $hasAttempt = $latestAttempt !== null;

            // Compute best score, last practised, answered questions, practised count
            $bestScore       = $quizAttempts->max('score');
            $lastPractised   = $quizAttempts->max('updated_at');
            $practisedCount  = $quizAttempts->count();
            $answeredQIds    = $latestAttempt ? ($latestAttempt->answered_question_ids ?? []) : [];
            $answeredQCount  = count($answeredQIds);

            // Convert scores from 0-100 to 0-10 per PDF spec
            $bestScoreOutOf10 = $bestScore !== null ? (int) round($bestScore / 10) : null;
            $latestScoreOutOf10 = $latestAttempt ? (int) round($latestAttempt->score / 10) : 0;

            return [
                'id'                => $quiz->id,
                'title'             => $quiz->title,
                'subtitle'          => $quiz->description,
                'description'       => $quiz->description,
                'level_id'          => $level->id,
                'level_name'        => $level->level,
                'quiz_number'       => $quizNumbers[$quiz->id],
                'is_premium'        => $isLevelPremium,
                'is_locked'         => false,
                'lock_reason'       => null,
                'exercises'         => $totalQuestions,
                'answered_questions'=> $answeredQCount,
                'attempts'          => $practisedCount,
                'status'            => $hasAttempt ? 'practised' : 'not-started',
                'bestScore'         => $bestScoreOutOf10,
                'passed'            => $bestScoreOutOf10 !== null && $bestScoreOutOf10 >= 8,
                'lastPractised'     => $lastPractised ? $lastPractised->toIso8601String() : null,
                'score'             => $latestScoreOutOf10,
            ];
        });

        $practisedCount = $quizzesData->where('status', 'practised')->count();
        $totalQuizzes   = $quizzesData->count();
        $levelPercent   = $totalQuizzes > 0 ? (int) round(($practisedCount / $totalQuizzes) * 100) : 0;

        return $this->success('Level quizzes fetched successfully.', [
            'level_progress' => [
                'practised'     => $practisedCount,
                'total'         => $totalQuizzes,
                'percent'       => $levelPercent,
                'progress_text' => $practisedCount . '/' . $totalQuizzes . ' practised',
            ],
            'quizzes' => $quizzesData->values(),
        ]);
    }

    /**
     * GET /api/ear-training/quizzes/questions/{quizId}
     * Guest-accessible (stateless question listing).
     */
    public function questionsByQuiz($quizId)
    {
        $questions = EarTrainingQuestion::where('ear_training_quiz_id', $quizId)
            ->get()
            ->makeHidden(['created_at', 'updated_at']);

        return $this->success('Questions fetched successfully.', $questions);
    }

    /**
     * POST /api/ear-training/submit/{quizId}
     * Bulk-submit all answers for a quiz and persist progress.
     * Works for both guests and authenticated users.
     *
     * Request body:
     *   {
     *     "answers": [
     *       { "question_id": 1, "answer": "T → S → T" },
     *       { "question_id": 2, "answer": "Subdominant" }
     *     ]
     *   }
     */
    public function submit(Request $request, $quizId)
    {
        $request->validate([
            'answers'               => ['required', 'array', 'min:1'],
            'answers.*.question_id' => ['required', 'integer'],
            'answers.*.answer'      => ['nullable'],
        ]);

        $user = auth('sanctum')->user();

        $quiz = EarTrainingQuiz::with(['level', 'questions'])
            ->where('status', 'published')
            ->findOrFail($quizId);

        $access = $this->getQuizAccess($quiz, $user);
        if ($access['is_locked']) {
            return $this->error('This level requires a subscription to access.', 403, [
                'lock_reason' => $access['lock_reason'],
            ]);
        }

        $questions      = $quiz->questions->keyBy('id');
        $totalQuestions = $questions->count();
        $correctAnswers = 0;
        $attemptedQuestions = 0;
        $results        = [];

        foreach ($request->input('answers', []) as $submitted) {
            $questionId = (int) $submitted['question_id'];
            $question   = $questions->get($questionId);

            if (!$question) {
                continue;
            }

            $userAnswer = $this->normalizeAnswer($submitted['answer'] ?? null);
            $hasAnswer  = $userAnswer !== null && $userAnswer !== '';
            $isCorrect  = $hasAnswer && $this->isAnswerCorrect($userAnswer, $question->correct_answer);

            if ($hasAnswer) {
                $attemptedQuestions++;
            }
            if ($isCorrect) {
                $correctAnswers++;
            }

            $results[] = [
                'question_id'    => $questionId,
                'user_answer'    => $userAnswer,
                'is_correct'     => $isCorrect,
                'correct_answer' => $question->correct_answer,
            ];
        }

        $score = $totalQuestions > 0
            ? (int) round(($correctAnswers / $totalQuestions) * 100)
            : 0;

        // Persist / update attempt
        $attempt = $this->firstOrCreateAttempt($user, $request, (int) $quiz->id);
        $attempt->fill([
            'total_questions'       => $totalQuestions,
            'correct_answers'       => $correctAnswers,
            'answered_question_ids' => $questions->pluck('id')->map(fn ($id) => (int) $id)->values()->all(),
            'current_question_index'=> $totalQuestions,
            'score'                 => $score,
            'status'                => 'completed',
        ]);
        $attempt->save();

        // Find next quiz in the same level
        $nextQuiz = EarTrainingQuiz::where('ear_training_level_id', $quiz->ear_training_level_id)
            ->where('status', 'published')
            ->where('id', '>', $quiz->id)
            ->orderBy('id', 'ASC')
            ->first();

        return $this->success('Ear training quiz submitted successfully.', [
            'result' => [
                'quiz_id'             => $quiz->id,
                'attempt_id'          => $attempt->id,
                'score'               => $score,
                'correct_answers'     => $correctAnswers,
                'total_questions'     => $totalQuestions,
                'attempted_questions' => $attemptedQuestions,
                'summary_text'        => 'You answered ' . $correctAnswers . ' out of ' . $totalQuestions . ' correctly',
                'is_guest'            => $user === null,
            ],
            'results'        => $results,
            'next_quiz_id'   => $nextQuiz?->id,
            'level_progress' => $this->levelProgressPayload($quiz->ear_training_level_id, $user),
        ]);
    }

    /**
     * POST /api/ear-training/next-question
     * Works for both guests and authenticated users.
     *
     * Saves per-question progress so /ear-training/levels and
     * /ear-training/levels/quizzes/{levelId} reflect live state.
     *
     * Returns overall_progress and level_progress so Flutter can
     * update its UI without a separate request.
     */
    public function nextQuestion(Request $request)
    {
        $validated = $request->validate([
            'quiz_id'     => 'required|exists:ear_training_quizzes,id',
            'question_id' => 'required|exists:ear_training_questions,id',
            'answer'      => 'nullable',
        ]);

        $user       = auth('sanctum')->user();
        $quizId     = (int) $validated['quiz_id'];
        $questionId = (int) $validated['question_id'];
        $userAnswer = $validated['answer'];

        $question = EarTrainingQuestion::findOrFail($questionId);
        $quiz     = $question->quiz;

        if ((int) $question->ear_training_quiz_id !== $quizId) {
            return $this->error('Question does not belong to this quiz.', 422);
        }

        $access = $this->getQuizAccess($quiz, $user);
        if ($access['is_locked']) {
            return $this->error('This level requires a subscription to access.', 403, [
                'lock_reason' => $access['lock_reason'],
            ]);
        }

        $attempt = $this->firstOrCreateAttempt($user, $request, $quizId);

        // Sync total_questions on every call (guard against stale data)
        $attempt->total_questions = $quiz->questions()->count();

        $isCorrect = false;
        if ($userAnswer !== null) {
            $isCorrect   = $this->isAnswerCorrect($userAnswer, $question->correct_answer);
            $answeredIds = array_map('intval', $attempt->answered_question_ids ?? []);

            // Only score/record if this question hasn't been answered yet
            if (!in_array($questionId, $answeredIds, true)) {
                if ($isCorrect) {
                    $attempt->increment('correct_answers');
                    // Re-read after increment so score calc is correct
                    $attempt->refresh();
                }
                $answeredIds[] = $questionId;
                $attempt->answered_question_ids = $answeredIds;
            }

            // Recalculate score
            if ($attempt->total_questions > 0) {
                $attempt->score = round(($attempt->correct_answers / $attempt->total_questions) * 100);
            }
        }

        // Find next question before deciding if quiz is complete
        $nextQuestion = EarTrainingQuestion::where('ear_training_quiz_id', $quizId)
            ->where('id', '>', $questionId)
            ->orderBy('id', 'ASC')
            ->first();

        if (!$nextQuestion) {
            // ── Quiz finished — mark completed ──────────────────────────
            // Ensure current question ID is recorded
            $answeredIds = array_map('intval', $attempt->answered_question_ids ?? []);
            if (!in_array($questionId, $answeredIds, true)) {
                $answeredIds[] = $questionId;
                $attempt->answered_question_ids = $answeredIds;
            }
            $attempt->status                 = 'completed';
            $attempt->current_question_index = $attempt->total_questions;
            $attempt->save();

            // Next quiz in the same level
            $nextQuiz = EarTrainingQuiz::where('ear_training_level_id', $quiz->ear_training_level_id)
                ->where('id', '>', $quizId)
                ->orderBy('id', 'ASC')
                ->first();

            $levelProgress   = $this->levelProgressPayload($quiz->ear_training_level_id, $user);
            $overallProgress = $this->overallProgressPayload($user);

            return $this->success('Quiz completed.', [
                'quiz_completed'   => true,
                'score'            => $attempt->score,
                'correct_answers'  => $attempt->correct_answers,
                'total_questions'  => $attempt->total_questions,
                'hints_used'       => $attempt->total_hints_used,
                'next_quiz_id'     => $nextQuiz ? $nextQuiz->id : null,
                'level_progress'   => $levelProgress,
                'overall_progress' => $overallProgress,
            ]);
        }

        // ── More questions remain ────────────────────────────────────────
        $attempt->current_question_index++;
        $attempt->save();

        $levelProgress   = $this->levelProgressPayload($quiz->ear_training_level_id, $user);
        $overallProgress = $this->overallProgressPayload($user);

        return $this->success('Next question fetched.', [
            'quiz_completed'   => false,
            'next_question'    => $nextQuestion->makeHidden(['correct_answer', 'tonic_root_hint', 'created_at', 'updated_at']),
            'current_score'    => $attempt->score,
            'is_answer_correct'=> $userAnswer !== null ? $isCorrect : null,
            'level_progress'   => $levelProgress,
            'overall_progress' => $overallProgress,
        ]);
    }

    /**
     * POST /api/ear-training/previous-question
     * Stateless — just returns the previous question object.
     */
    public function previousQuestion(Request $request)
    {
        $validated = $request->validate([
            'quiz_id'     => 'required|exists:ear_training_quizzes,id',
            'question_id' => 'required|exists:ear_training_questions,id',
        ]);

        $quizId     = $validated['quiz_id'];
        $questionId = $validated['question_id'];

        $previousQuestion = EarTrainingQuestion::where('ear_training_quiz_id', $quizId)
            ->where('id', '<', $questionId)
            ->orderBy('id', 'DESC')
            ->first();

        if (!$previousQuestion) {
            return $this->error('No previous question found in this quiz.', 404);
        }

        return $this->success('Previous question fetched.', [
            'previous_question' => $previousQuestion->makeHidden(['correct_answer', 'tonic_root_hint', 'created_at', 'updated_at']),
        ]);
    }

    /**
     * GET /api/ear-training/tonic-root-hint/{questionId}
     * Works for both guests and authenticated users.
     */
    public function tonicRootHint(Request $request, $questionId)
    {
        $question = EarTrainingQuestion::findOrFail($questionId);
        $user     = auth('sanctum')->user();

        $access = $this->getQuizAccess($question->quiz, $user);
        if ($access['is_locked']) {
            return $this->error('This level requires a subscription to access.', 403, [
                'lock_reason' => $access['lock_reason'],
            ]);
        }

        $attempt = $this->firstOrCreateAttempt($user, $request, $question->ear_training_quiz_id);

        $hintIds = $attempt->hint_used_question_ids ?? [];
        if (!in_array((int) $questionId, array_map('intval', $hintIds), true)) {
            $hintIds[] = (int) $questionId;
            $attempt->hint_used_question_ids = $hintIds;
            $attempt->increment('total_hints_used');
        }

        return $this->success('Tonic root hint fetched successfully.', [
            'tonic_root_hint' => $question->tonic_root_hint,
        ]);
    }

    /**
     * GET /api/ear-training/level-complete/{levelId}
     * Works for both guests and authenticated users.
     */
    public function levelComplete(Request $request, $levelId)
    {
        $user  = auth('sanctum')->user();
        $level = EarTrainingLevel::findOrFail($levelId);

        $quizzes = $level->quizzes()->where('status', 'published')
            ->withCount('questions')
            ->get();
        $quizIds = $quizzes->pluck('id')->toArray();

        $attempts = $this->getAttemptsForUser($user)
            ->whereIn('ear_training_quiz_id', $quizIds);

        $totalQuestions = $quizzes->sum('questions_count');
        $totalCorrect   = 0;
        $totalAnswered  = 0;
        $totalHints     = 0;

        foreach ($attempts as $attempt) {
            $totalCorrect  += $attempt->correct_answers ?? 0;
            $totalAnswered += count($attempt->answered_question_ids ?? []);
            $totalHints    += $attempt->total_hints_used ?? 0;
        }

        $accuracy = $totalAnswered > 0 ? round(($totalCorrect / $totalAnswered) * 100) : 0;

        $nextLevel = EarTrainingLevel::where('status', 'published')
            ->where('id', '>', $level->id)
            ->orderBy('id', 'ASC')
            ->first();

        $levelLabel = ucfirst($level->level);

        $defaultDescription = [
            "You have worked through every exercise at this stage. Your ear is building its vocabulary of functional motion -- T, S, and D are becoming sounds you recognise, not just labels you read.",
            "This kind of hearing deepens with repetition. Come back and run these exercises again -- each pass strengthens the instinct.",
        ];

        $description = $defaultDescription;
        if (!empty($level->completion_description)) {
            $parsed = array_filter(array_map('trim', explode('|', $level->completion_description)));
            if (!empty($parsed)) {
                $description = array_values($parsed);
            }
        }

        $title = $level->completion_title ?: 'Level complete';
        $quote = $level->motivational_quote ?: 'Accuracy measures answers. Awareness measures growth. Both matter -- one you can track, the other you will feel.';

        return $this->success('Level complete data fetched successfully.', [
            'title'       => $title,
            'level'       => [
                'id'    => $level->id,
                'name'  => $levelLabel,
                'label' => $levelLabel . ' Level',
            ],
            'description' => $description,
            'stats'       => [
                [
                    'key'   => 'accuracy',
                    'value' => $accuracy . '%',
                    'label' => 'ACCURACY',
                ],
                [
                    'key'   => 'correct',
                    'value' => $totalCorrect . '/' . $totalQuestions,
                    'label' => 'CORRECT',
                ],
                [
                    'key'   => 'hints',
                    'value' => (string) $totalHints,
                    'label' => 'HINTS',
                ],
            ],
            'actions'     => [
                [
                    'key'          => 'repeat_level',
                    'label'        => 'Repeat Level',
                    'icon'         => 'refresh',
                    'style'        => 'outline',
                    'api_endpoint' => '/ear-training/levels/quizzes/' . $level->id,
                    'method'       => 'GET',
                ],
                [
                    'key'           => 'next_level',
                    'label'         => 'Next Level →',
                    'icon'          => 'arrow_forward',
                    'style'         => 'primary',
                    'api_endpoint'  => $nextLevel ? '/ear-training/levels/quizzes/' . $nextLevel->id : null,
                    'method'        => 'GET',
                    'is_available'  => $nextLevel !== null,
                    'next_level_id' => $nextLevel?->id,
                ],
            ],
            'motivational_quote' => [
                'text' => $quote,
            ],
        ]);
    }

    /* ======================================================================
     * Private Helpers
     * ====================================================================*/

    /**
     * Resolve a GuestDevice from request headers if present.
     * Flutter sends X-Guest-Device-Id and X-Guest-Token after /api/guest/identify.
     */
    private function resolveGuestDeviceFromRequest(Request $request): ?GuestDevice
    {
        $deviceId = $request->header('X-Guest-Device-Id');
        $token    = $request->header('X-Guest-Token');

        if (!$deviceId || !$token) {
            return null;
        }

        return GuestDevice::where('device_id', $deviceId)
            ->where('token', $token)
            ->unmigrated()
            ->first();
    }

    /**
     * Normalize user/stored answer to a comparable value.
     * Decodes JSON strings so "0" and 0 compare correctly.
     */
    private function normalizeAnswer($answer)
    {
        if ($answer === null) {
            return null;
        }

        if (is_string($answer)) {
            $decoded = json_decode($answer, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                return $decoded;
            }
        }

        return $answer;
    }

    private function normalizeComparable($value)
    {
        $value = $this->normalizeAnswer($value);

        if (!is_array($value)) {
            return (string) $value;
        }

        return array_map(function ($item) {
            return is_array($item) ? $this->normalizeComparable($item) : (string) $item;
        }, array_values($value));
    }

    private function completedQuestionCount(EarTrainingQuizAttempt $attempt): int
    {
        if ($attempt->status === 'completed') {
            return (int) $attempt->total_questions;
        }

        return count($attempt->answered_question_ids ?? []);
    }

    /**
     * Compare user answer against the stored correct answer.
     * Handles both scalar answers and multi-select arrays.
     */
    private function isAnswerCorrect($userAnswer, $correctAnswer): bool
    {
        $userAnswer    = $this->normalizeAnswer($userAnswer);
        $correctAnswer = $this->normalizeAnswer($correctAnswer);

        if (!is_array($userAnswer) && is_array($correctAnswer)) {
            return in_array((string) $userAnswer, array_map('strval', $correctAnswer), true);
        }

        if (is_array($userAnswer) || is_array($correctAnswer)) {
            return $this->normalizeComparable($userAnswer) === $this->normalizeComparable($correctAnswer);
        }

        return (string) $userAnswer === (string) $correctAnswer;
    }

    /**
     * Get all attempts for the current user or guest device (1 query).
     *
     * Lookup order for guests:
     *   1. By guest_device_id if X-Guest-Device-Id + X-Guest-Token headers are present.
     *   2. By guest_fingerprint as fallback (older clients / no device headers).
     *
     * @return \Illuminate\Support\Collection<int, \App\Models\EarTrainingQuizAttempt>
     */
    private function getAttemptsForUser($user): \Illuminate\Support\Collection
    {
        if ($user) {
            return EarTrainingQuizAttempt::where('user_id', $user->id)->get();
        }

        // Prefer device-based lookup (stable across IP/UA changes)
        $guestDevice = $this->resolveGuestDeviceFromRequest(request());
        if ($guestDevice) {
            return EarTrainingQuizAttempt::where('guest_device_id', $guestDevice->id)->get();
        }

        // Fallback: fingerprint-based (guests without device headers)
        $fp = $this->getGuestFingerprint(request());
        if ($fp) {
            return EarTrainingQuizAttempt::where('guest_fingerprint', $fp)->get();
        }

        return collect();
    }

    /**
     * Find or create an attempt for the current user or guest device.
     *
     * Match key priority for guests:
     *   1. guest_device_id (stable) — used as the sole match key when device
     *      headers are present. The fingerprint is stored as extra metadata.
     *   2. guest_fingerprint only — fallback when no device headers sent.
     *
     * This prevents duplicate attempts when the guest's fingerprint changes
     * (e.g., after a VPN change or IP rotation) but the device_id stays the same.
     */
    private function firstOrCreateAttempt($user, Request $request, int $quizId): EarTrainingQuizAttempt
    {
        $attrs = ['ear_training_quiz_id' => $quizId];

        if ($user) {
            $attrs['user_id'] = $user->id;
        } else {
            $guestDevice = $this->resolveGuestDeviceFromRequest($request);

            if ($guestDevice) {
                // Device is known: use device_id as the sole match key.
                // Store fingerprint as supplementary metadata only.
                $attrs['guest_device_id'] = $guestDevice->id;
                $guestDevice->markActivity();

                // Upsert: if an existing fingerprint-only attempt exists for
                // this quiz+device, adopt it before firstOrCreate runs.
                $existing = EarTrainingQuizAttempt::where('ear_training_quiz_id', $quizId)
                    ->where('guest_device_id', $guestDevice->id)
                    ->whereNull('user_id')
                    ->first();

                if ($existing) {
                    return $existing;
                }

                // Set fingerprint on new records for analytics only (not as a match key)
                return EarTrainingQuizAttempt::firstOrCreate(
                    $attrs,
                    ['guest_fingerprint' => $this->getGuestFingerprint($request)]
                );
            } else {
                // No device headers: fall back to fingerprint-only tracking
                $fp = $this->getGuestFingerprint($request);
                $attrs['guest_fingerprint'] = $fp;
            }
        }

        return EarTrainingQuizAttempt::firstOrCreate($attrs);
    }

    /**
     * Get access rules for a quiz via its parent level.
     */
    private function getQuizAccess(EarTrainingQuiz $quiz, $user): array
    {
        $level = $quiz->level ?: EarTrainingLevel::findOrFail($quiz->ear_training_level_id);
        $positionInDifficulty = $this->getLevelPositionInDifficulty($level);

        return ContentAccessConfig::isEarTrainingLevelAccessible($level, $user, $positionInDifficulty);
    }

    /**
     * Level-scoped progress payload: how many quizzes completed vs total.
     */
    private function levelProgressPayload(int $levelId, $user): array
    {
        $quizIds = EarTrainingQuiz::where('ear_training_level_id', $levelId)
            ->where('status', 'published')
            ->pluck('id');

        $total = $quizIds->count();

        $completed = $this->getAttemptsForUser($user)
            ->whereIn('ear_training_quiz_id', $quizIds->toArray())
            ->where('status', 'completed')
            ->count();

        $percent = $total > 0 ? (int) round(($completed / $total) * 100) : 0;

        return [
            'practised'     => $completed,
            'total'         => $total,
            'percent'       => $percent,
            'progress_text' => $completed . '/' . $total . ' practised',
        ];
    }

    /**
     * Overall progress payload: total questions answered across all completed attempts.
     */
    private function overallProgressPayload($user): array
    {
        $attempts = $this->getAttemptsForUser($user);

        $completed = $attempts->sum(fn ($attempt) => $this->completedQuestionCount($attempt));

        // Total questions across all published levels
        $total = EarTrainingLevel::where('status', 'published')
            ->with(['quizzes' => fn ($q) => $q->where('status', 'published')->withCount('questions')])
            ->get()
            ->sum(fn ($l) => $l->quizzes->sum('questions_count'));

        $percent = $total > 0 ? (int) round(($completed / $total) * 100) : 0;

        return [
            'completed' => $completed,
            'total'     => $total,
            'percent'   => $percent,
        ];
    }

    /**
     * Get the 1-based position of a level within its difficulty tier.
     */
    private function getLevelPositionInDifficulty(EarTrainingLevel $level): int
    {
        return EarTrainingLevel::where('status', 'published')
            ->where('level', $level->level)
            ->where('id', '<=', $level->id)
            ->count();
    }
}
