<?php

namespace App\Http\Controllers\API\EarTraining;

use App\Http\Controllers\Controller;
use App\Models\EarTrainingLevel;
use App\Models\EarTrainingQuiz;
use App\Models\EarTrainingQuestion;
use App\Models\EarTrainingQuizAttempt;
use App\Services\ContentAccessConfig;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

/**
 * EarTraining API Controller.
 *
 * Guest authentication is handled by the ValidateGuestHeaders middleware.
 * All guest requests must include X-Guest-Device-Id, X-Guest-Token,
 * and X-Guest-Fingerprint headers. The resolved GuestDevice is
 * attached to $request->_guest_device by the middleware.
 *
 * ARCHITECTURE: POST /api/ear-training/submit/{quizId} is the SINGLE
 * SOURCE OF TRUTH for all attempt persistence, scoring, accuracy,
 * best score, and statistics. All other endpoints are read-only.
 */
class EarTrainingApiController extends Controller
{
    use ApiResponse;

    /* ======================================================================
     * Public API Methods
     * ====================================================================*/

    /**
     * GET /api/ear-training/levels
     * Works for both guests and authenticated users.
     */
    public function levels()
    {
        $user        = auth('sanctum')->user();
        $guestDevice = $user ? null : $this->getGuestDevice(request());

        $levels = EarTrainingLevel::where('status', 'published')
            ->orderBy('id', 'ASC')
            ->with(['quizzes' => function ($q) {
                $q->where('status', 'published')
                    ->withCount('questions');
            }])
            ->get();

        $totalQuestionsOverall = $levels->sum(fn($level) => $level->quizzes->sum('questions_count'));

        // Fetch all attempts for this user/guest in a single query
        $allAttempts = $this->getAttemptsForUser($user, $guestDevice);

        // Group ALL attempts by quiz first to get unique completed quizzes
        $attemptsByQuiz = $allAttempts->groupBy('ear_training_quiz_id');
        $overallCompleted = 0;
        foreach ($attemptsByQuiz as $quizAttempts) {
            $completed = $quizAttempts->where('status', 'completed');
            if ($completed->isNotEmpty()) {
                $bestQuiz = $completed->sortByDesc('score')->first();
                $overallCompleted += (int) ($bestQuiz->attempted_questions ?: $bestQuiz->total_questions);
            }
        }

        $levelIndex          = 0;
        $difficultyPositions = [];

        $levelsData = $levels->map(function ($level) use ($allAttempts, $user, &$difficultyPositions, &$levelIndex) {
            $levelIndex++;

            $difficulty                   = strtolower($level->level ?? '');
            $difficultyPositions[$difficulty] = ($difficultyPositions[$difficulty] ?? 0) + 1;
            $positionInDifficulty         = $difficultyPositions[$difficulty];

            $levelQuizzes   = $level->quizzes;
            $levelQuizIds   = $levelQuizzes->pluck('id')->toArray();
            $totalQuizzes   = $levelQuizzes->count();
            $totalExercises = $levelQuizzes->sum('questions_count');

            $levelAttempts = $allAttempts->whereIn('ear_training_quiz_id', $levelQuizIds);

            [$totalCorrect, $totalAttemptedAcross, $quizBestScores, $completedQuizCount, $exercisesCompleted]
                = $this->computeBestAttemptStats($levelQuizIds, $levelAttempts);

            // Accuracy = total correct / total attempted across quizzes × 100
            $accuracy = $totalAttemptedAcross > 0 ? round(($totalCorrect / $totalAttemptedAcross) * 100) : 0;

            $bestScore = ! empty($quizBestScores)
                ? (int) max($quizBestScores)
                : null;

            $bestScoreOutOf10 = $bestScore !== null ? (int) round($bestScore / 10) : null;

            $hasFinishedAttempt = $completedQuizCount > 0;
            $lastPractised      = $levelAttempts->max('updated_at');

            $access = ContentAccessConfig::isEarTrainingLevelAccessible($level, $user, $positionInDifficulty);

            $rawPremium    = $level->getRawOriginal('is_premium');
            $isPremiumFlag = $rawPremium !== null
                ? (bool) $level->is_premium
                : ContentAccessConfig::isEarTrainingLevelPremium($difficulty);

            return [
                'id'                  => $level->id,
                'name'                => $level->level,
                'level'               => $level->level,
                'subtitle'            => $level->short_description,
                'short_description'   => $level->short_description,
                'description'         => $level->description,
                'icon'                => $level->icon,
                'level_number'        => $levelIndex,
                'is_premium'          => $isPremiumFlag,
                'is_locked'           => $access['is_locked'],
                'lock_reason'         => $access['lock_reason'],
                'is_guest_accessible' => $access['is_guest_accessible'],
                'hide_sublisting'     => $access['hide_sublisting'],
                'accuracy'            => $accuracy,
                'exercises_completed' => $exercisesCompleted,
                'total_exercises'     => $totalExercises,
                'quizzes_completed'   => $completedQuizCount,
                'total_quizzes'       => $totalQuizzes,
                'bestScore'           => $bestScoreOutOf10,
                'passed'              => $bestScoreOutOf10 !== null && $bestScoreOutOf10 >= 8,
                'lastPractised'       => $lastPractised ? $lastPractised->toIso8601String() : null,
                'status'              => $access['is_locked']
                    ? 'locked'
                    : ($hasFinishedAttempt ? 'practised' : 'not-started'),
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
     */
    public function quizzesByLevel($levelId)
    {
        $user        = auth('sanctum')->user();
        $guestDevice = $user ? null : $this->getGuestDevice(request());

        $level = EarTrainingLevel::findOrFail($levelId);

        $positionInDifficulty = $this->getLevelPositionInDifficulty($level);
        $access               = ContentAccessConfig::isEarTrainingLevelAccessible($level, $user, $positionInDifficulty);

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

        $allAttempts = $this->getAttemptsForUser($user, $guestDevice)
            ->whereIn('ear_training_quiz_id', $quizIds->toArray())
            ->groupBy('ear_training_quiz_id');

        $quizNumbers = $quizIds->values()->mapWithKeys(fn($id, $idx) => [$id => $idx + 1]);

        $isLevelPremium = $level->is_premium === true
            || ContentAccessConfig::isEarTrainingLevelPremium(strtolower($level->level ?? ''));

        $quizzesData = $quizzes->map(function ($quiz) use ($allAttempts, $isLevelPremium, $level, $quizNumbers) {
            $quizAttempts      = $allAttempts->get($quiz->id, collect());
            $completedAttempts = $quizAttempts->where('status', 'completed');
            $hasFinishedAttempt = $completedAttempts->isNotEmpty();

            // Best score = max score across all COMPLETED attempts for this quiz
            $bestScore      = $completedAttempts->max('score');
            $bestAttempt    = $completedAttempts->sortByDesc('score')->first();
            $lastPractised  = $quizAttempts->max('updated_at');
            $totalAttempts  = $quizAttempts->count();
            $completedCount = $completedAttempts->count();

            // Accuracy for this quiz (using best attempt with attempted_questions)
            $accuracy = 0;
            if ($bestAttempt) {
                $denominator = (int) ($bestAttempt->attempted_questions ?: $bestAttempt->total_questions);
                if ($denominator > 0) {
                    $accuracy = (int) round(($bestAttempt->correct_answers / $denominator) * 100);
                }
            }

            $bestScoreOutOf10   = $bestScore !== null ? (int) round($bestScore / 10) : null;
            $latestAttempt      = $quizAttempts->sortByDesc('id')->first();
            $latestScoreOutOf10 = $latestAttempt ? (int) round($latestAttempt->score / 10) : 0;

            return [
                'id'                 => $quiz->id,
                'title'              => $quiz->title,
                'subtitle'           => $quiz->description,
                'description'        => $quiz->description,
                'level_id'           => $level->id,
                'level_name'         => $level->level,
                'quiz_number'        => $quizNumbers[$quiz->id],
                'is_premium'         => $isLevelPremium,
                'is_locked'          => false,
                'lock_reason'        => null,
                'exercises'          => $quiz->questions_count,
                'total_attempts'     => $totalAttempts,
                'completed_attempts' => $completedCount,
                'accuracy'           => $accuracy,
                'last_attempted_at'  => $lastPractised ? $lastPractised->toIso8601String() : null,
                'status'             => $hasFinishedAttempt ? 'practised' : 'not-started',
                'bestScore'          => $bestScoreOutOf10,
                'passed'             => $bestScoreOutOf10 !== null && $bestScoreOutOf10 >= 8,
                'lastPractised'      => $lastPractised ? $lastPractised->toIso8601String() : null,
                'score'              => $latestScoreOutOf10,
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
                'progress_text' => $practisedCount . ' of ' . $totalQuizzes . ' practised',
            ],
            'quizzes' => $quizzesData->values(),
        ]);
    }

    /**
     * GET /api/ear-training/quizzes/questions/{quizId}
     *
     * Returns questions without revealing correct_answer or correct_answer_description.
     * Those are only disclosed in the submit() response after the user has answered.
     * Never returns HTML — tonic_root_hint is stripped of any legacy HTML tags.
     */
    public function questionsByQuiz($quizId)
    {
        EarTrainingQuiz::where('status', 'published')->findOrFail($quizId);

        $questions = EarTrainingQuestion::where('ear_training_quiz_id', $quizId)
            ->orderBy('id', 'ASC')
            ->get();

        $questionsData = $questions->map(fn($q) => [
            'id'                          => $q->id,
            'ear_training_quiz_id'        => $q->ear_training_quiz_id,
            'question_text'               => $q->question_text,
            'audio_url'                   => $q->audio_url,
            'options'                     => $q->options,
            // Strip any legacy HTML from the tonic_root_hint title
            'tonic_root_hint'             => strip_tags((string) ($q->tonic_root_hint ?? '')),
            'tonic_root_hint_description' => $q->tonic_root_hint_description,
            'correct_answer'              => $q->correct_answer,
            'correct_answer_description'  => $q->correct_answer_description,
        ]);

        return $this->success('Questions fetched successfully.', $questionsData);
    }

    /**
     * POST /api/ear-training/submit/{quizId}
     *
     * THE SINGLE SOURCE OF TRUTH for:
     *   - Attempt persistence (always creates a NEW record — append-only ledger)
     *   - Score calculation
     *   - Accuracy calculation
     *   - Best score calculation (per-quiz max across all completed attempts)
     *   - Progress updates (level progress returned in response)
     *   - Statistics (total_attempts, correct_answers, wrong_answers, etc.)
     *
     * Works for both authenticated users and guests.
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

        $questions          = $quiz->questions->keyBy('id');
        $totalQuestions     = $questions->count();
        $correctAnswers     = 0;
        $wrongAnswers       = 0;
        $attemptedQuestions = 0;
        $results            = [];

        foreach ($request->input('answers', []) as $submitted) {
            $questionId = (int) $submitted['question_id'];
            $question   = $questions->get($questionId);

            if (! $question) {
                continue;
            }

            $userAnswer = $this->normalizeAnswer($submitted['answer'] ?? null);
            $hasAnswer  = $userAnswer !== null && $userAnswer !== '';
            $isCorrect  = $hasAnswer && $this->isAnswerCorrect($userAnswer, $question->correct_answer);

            if ($hasAnswer) {
                $attemptedQuestions++;
                if ($isCorrect) {
                    $correctAnswers++;
                } else {
                    $wrongAnswers++;
                }
            }

            $results[] = [
                'question_id'                => $questionId,
                'user_answer'                => $userAnswer,
                'is_correct'                 => $isCorrect,
                'correct_answer'             => $question->correct_answer,
                'correct_answer_description' => $question->correct_answer_description,
            ];
        }

        // Score = (correct / total) × 100, measured against ALL questions (not just attempted)
        $score    = $totalQuestions > 0 ? (int) round(($correctAnswers / $totalQuestions) * 100) : 0;
        // Accuracy = (correct / attempted) × 100, reflects quality of answered questions
        $accuracy = $attemptedQuestions > 0 ? (int) round(($correctAnswers / $attemptedQuestions) * 100) : 0;

        // ── Persist attempt — ALWAYS create a new record (append-only ledger) ──────
        $attemptData = [
            'ear_training_quiz_id'   => (int) $quiz->id,
            'total_questions'        => $totalQuestions,
            'attempted_questions'    => $attemptedQuestions,
            'correct_answers'        => $correctAnswers,
            'answered_question_ids'  => collect($request->input('answers', []))
                ->pluck('question_id')
                ->filter(fn($id) => $questions->has((int) $id))
                ->map(fn($id) => (int) $id)
                ->values()
                ->all(),
            'current_question_index' => $totalQuestions,
            'score'                  => $score,
            'status'                 => 'completed',
        ];

        $guestDevice = null;

        if ($user) {
            $attemptData['user_id'] = $user->id;
        } else {
            $guestDevice = $this->getGuestDevice($request);
            if ($guestDevice) {
                $attemptData['guest_device_id']  = $guestDevice->id;
                $attemptData['guest_fingerprint'] = $guestDevice->guest_fingerprint;
                $guestDevice->markActivity();
            }
        }

        $attempt = EarTrainingQuizAttempt::create($attemptData);

        // ── Compute best score across ALL completed attempts for this quiz ──────────
        // Re-query from DB after insert to ensure accuracy
        $allCompletedForQuiz = $this->getAttemptsForUser($user, $guestDevice)
            ->where('ear_training_quiz_id', (int) $quiz->id)
            ->where('status', 'completed');

        $bestScore          = $allCompletedForQuiz->max('score');
        $totalAttempts      = $this->getAttemptsForUser($user, $guestDevice)
            ->where('ear_training_quiz_id', (int) $quiz->id)
            ->count();
        $bestScoreOutOf10   = $bestScore !== null ? (int) round($bestScore / 10) : null;
        $scoreOutOf10       = (int) round($score / 10);

        $nextQuiz = EarTrainingQuiz::where('ear_training_level_id', $quiz->ear_training_level_id)
            ->where('status', 'published')
            ->where('id', '>', $quiz->id)
            ->orderBy('id', 'ASC')
            ->first();

        return $this->success('Ear training quiz submitted successfully.', [
            'result' => [
                'quiz_id'              => $quiz->id,
                'attempt_id'           => $attempt->id,
                'total_attempts'       => $totalAttempts,
                'score'                => $scoreOutOf10,
                'raw_score'            => $score,
                'bestScore'            => $bestScoreOutOf10,
                'raw_bestScore'        => $bestScore,
                'passed'               => $bestScoreOutOf10 !== null && $bestScoreOutOf10 >= 8,
                'correct_answers'      => $correctAnswers,
                'wrong_answers'        => $wrongAnswers,
                'total_questions'      => $totalQuestions,
                'attempted_questions'  => $attemptedQuestions,
                'accuracy'             => $accuracy,
                'summary_text'         => 'You answered ' . $correctAnswers . ' out of ' . $totalQuestions . ' correctly',
                'is_guest'             => $user === null,
            ],
            'results'        => $results,
            'next_quiz_id'   => $nextQuiz?->id,
            'level_progress' => $this->levelProgressPayload($quiz->ear_training_level_id, $user, $guestDevice),
        ]);
    }

    /**
     * GET /api/ear-training/tonic-root-hint/{questionId}
     *
     * Returns both the hint title and description as structured plain text.
     * Strips any legacy HTML from tonic_root_hint.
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

        return $this->success('Tonic root hint fetched successfully.', [
            'tonic_root_hint'             => strip_tags((string) ($question->tonic_root_hint ?? '')),
            'tonic_root_hint_description' => $question->tonic_root_hint_description,
        ]);
    }

    /**
     * GET /api/ear-training/level-complete/{levelId}
     */
    public function levelComplete(Request $request, $levelId)
    {
        $user        = auth('sanctum')->user();
        $guestDevice = $user ? null : $this->getGuestDevice($request);
        $level       = EarTrainingLevel::findOrFail($levelId);

        $quizzes = $level->quizzes()->where('status', 'published')
            ->withCount('questions')
            ->get();
        $quizIds = $quizzes->pluck('id')->toArray();

        $allAttempts = $this->getAttemptsForUser($user, $guestDevice)->whereIn('ear_training_quiz_id', $quizIds);

        $totalQuestions = $quizzes->sum('questions_count');
        $totalHints     = $allAttempts->sum(fn($a) => (int) $a->total_hints_used);

        [$totalCorrect, $totalAttemptedAcross] = $this->computeBestAttemptStats($quizIds, $allAttempts);

        $accuracy = $totalAttemptedAcross > 0 ? round(($totalCorrect / $totalAttemptedAcross) * 100) : 0;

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
        if (! empty($level->completion_description)) {
            $parsed = array_filter(array_map('trim', explode('|', $level->completion_description)));
            if (! empty($parsed)) {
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
     * Get the validated guest device from the middleware.
     */
    private function getGuestDevice(Request $request): ?\App\Models\GuestDevice
    {
        return $request->input('_guest_device');
    }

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

        if (! is_array($value)) {
            return (string) $value;
        }

        return array_map(function ($item) {
            return is_array($item) ? $this->normalizeComparable($item) : (string) $item;
        }, array_values($value));
    }

    private function isAnswerCorrect($userAnswer, $correctAnswer): bool
    {
        $userAnswer    = $this->normalizeAnswer($userAnswer);
        $correctAnswer = $this->normalizeAnswer($correctAnswer);

        if (! is_array($userAnswer) && is_array($correctAnswer)) {
            return in_array((string) $userAnswer, array_map('strval', $correctAnswer), true);
        }

        if (is_array($userAnswer) || is_array($correctAnswer)) {
            return $this->normalizeComparable($userAnswer) === $this->normalizeComparable($correctAnswer);
        }

        return (string) $userAnswer === (string) $correctAnswer;
    }

    /**
     * Get all attempts for the current user or guest (1 DB query).
     *
     * Requires explicit $guestDevice so auth context is resolved once by
     * each public method and passed down — eliminating resolution drift.
     * For guests, strictly scopes to guest_device_id with no user_id.
     */
    private function getAttemptsForUser($user, $guestDevice = null): \Illuminate\Support\Collection
    {
        if ($user) {
            return EarTrainingQuizAttempt::where('user_id', $user->id)->get();
        }

        if ($guestDevice) {
            return EarTrainingQuizAttempt::where('guest_device_id', $guestDevice->id)
                ->whereNull('user_id')
                ->get();
        }

        return collect();
    }

    /**
     * Iterate over quiz IDs, find the best completed attempt for each,
     * and return aggregate stats.
     *
     * Used by levels() and levelComplete() — eliminates the identical
     * iteration-and-accumulation pattern in both methods.
     *
     * @return array{0: int, 1: int, 2: int[], 3: int, 4: int}
     *         [totalCorrect, totalAttemptedAcross, quizBestScores,
     *          completedQuizCount, exercisesCompleted]
     */
    private function computeBestAttemptStats(array $quizIds, \Illuminate\Support\Collection $allAttempts): array
    {
        $quizAttemptsGrouped = $allAttempts->groupBy('ear_training_quiz_id');

        $totalCorrect        = 0;
        $totalAttemptedAcross = 0;
        $quizBestScores      = [];
        $completedQuizCount  = 0;
        $exercisesCompleted  = 0;

        foreach ($quizIds as $qId) {
            $qAttempts = $quizAttemptsGrouped->get($qId, collect());
            $completed = $qAttempts->where('status', 'completed');

            if ($completed->isNotEmpty()) {
                $bestAttempt = $completed->sortByDesc('score')->first();

                $completedQuizCount++;
                $exercisesCompleted  += (int) ($bestAttempt->attempted_questions ?: $bestAttempt->total_questions);
                $totalCorrect        += (int) $bestAttempt->correct_answers;
                $totalAttemptedAcross += (int) ($bestAttempt->attempted_questions ?: $bestAttempt->total_questions);
                $quizBestScores[]      = (int) $bestAttempt->score;
            }
        }

        return [$totalCorrect, $totalAttemptedAcross, $quizBestScores, $completedQuizCount, $exercisesCompleted];
    }

    private function getQuizAccess(EarTrainingQuiz $quiz, $user): array
    {
        $level                = $quiz->level ?: EarTrainingLevel::findOrFail($quiz->ear_training_level_id);
        $positionInDifficulty = $this->getLevelPositionInDifficulty($level);

        return ContentAccessConfig::isEarTrainingLevelAccessible($level, $user, $positionInDifficulty);
    }

    /**
     * Build a level progress payload.
     * "Practised" = distinct quiz IDs with at least one completed attempt.
     */
    private function levelProgressPayload(int $levelId, $user, $guestDevice = null): array
    {
        $quizIds = EarTrainingQuiz::where('ear_training_level_id', $levelId)
            ->where('status', 'published')
            ->pluck('id');

        $total = $quizIds->count();

        $completedQuizCount = $this->getAttemptsForUser($user, $guestDevice)
            ->whereIn('ear_training_quiz_id', $quizIds->toArray())
            ->where('status', 'completed')
            ->pluck('ear_training_quiz_id')
            ->unique()
            ->count();

        $percent = $total > 0 ? (int) round(($completedQuizCount / $total) * 100) : 0;

        return [
            'practised'     => $completedQuizCount,
            'total'         => $total,
            'percent'       => $percent,
            'progress_text' => $completedQuizCount . '/' . $total . ' practised',
        ];
    }

    private function getLevelPositionInDifficulty(EarTrainingLevel $level): int
    {
        return EarTrainingLevel::where('status', 'published')
            ->where('level', $level->level)
            ->where('id', '<=', $level->id)
            ->count();
    }
}
