<?php

namespace App\Http\Controllers\API\EarTraining;

use App\Http\Controllers\Controller;
use App\Models\EarTrainingLevel;
use App\Models\EarTrainingQuiz;
use App\Models\EarTrainingQuestion;
use App\Models\EarTrainingQuizAttempt;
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
     */
    public function levels()
    {
        $user = auth('sanctum')->user();

        // Eager-load quizzes and question counts in 2 queries (eliminates N+1)
        $levels = EarTrainingLevel::where('status', 'published')
            ->with(['quizzes' => function ($q) {
                $q->where('status', 'published')
                  ->withCount('questions');
            }])
            ->get();

        // Count total questions from pre-loaded data (zero extra queries)
        $totalQuestionsOverall = $levels->sum(function ($level) {
            return $level->quizzes->sum('questions_count');
        });

        // Batch-load all user/device attempts in 1 query
        $userAttempts = $this->getAttemptsForUser($user);

        $overallCompleted = $userAttempts->sum(function ($attempt) {
            return count($attempt->answered_question_ids ?? []);
        });

        // Track position per difficulty tier for free-tier gating
        $difficultyPositions = [];

        $levelsData = $levels->map(function ($level) use ($userAttempts, $user, &$difficultyPositions) {
            $difficulty = strtolower($level->level ?? '');
            $difficultyPositions[$difficulty] = ($difficultyPositions[$difficulty] ?? 0) + 1;
            $positionInDifficulty = $difficultyPositions[$difficulty];

            // Use pre-loaded quizzes (zero extra queries)
            $levelQuizzes = $level->quizzes;
            $levelQuizIds = $levelQuizzes->pluck('id')->toArray();

            // Total exercises from pre-loaded questions_count
            $totalExercises = $levelQuizzes->sum('questions_count');

            $exercisesCompleted = 0;
            $correctAnswers = 0;
            $totalAnswered = 0;

            $levelAttempts = $userAttempts->whereIn('ear_training_quiz_id', $levelQuizIds);

            foreach ($levelAttempts as $attempt) {
                $exercisesCompleted += count($attempt->answered_question_ids ?? []);
                $correctAnswers += $attempt->correct_answers;
                $totalAnswered += count($attempt->answered_question_ids ?? []);
            }

            $accuracy = $totalAnswered > 0 ? round(($correctAnswers / $totalAnswered) * 100) : 0;

            $state = 'not started';
            if ($exercisesCompleted > 0 && $exercisesCompleted < $totalExercises) {
                $state = 'continue';
            } elseif ($exercisesCompleted > 0 && $exercisesCompleted >= $totalExercises) {
                $state = 'completed';
            }

            // Content gating via ContentAccessConfig
            $access = ContentAccessConfig::isEarTrainingLevelAccessible($level, $user, $positionInDifficulty);

            return [
                'id'                  => $level->id,
                'level'               => $level->level,
                'short_description'   => $level->short_description,
                'description'         => $level->description,
                'is_premium'          => $level->is_premium ?? ContentAccessConfig::isEarTrainingLevelPremium($difficulty),
                'is_locked'           => $access['is_locked'],
                'lock_reason'         => $access['lock_reason'],
                'is_guest_accessible' => $access['is_guest_accessible'],
                'hide_sublisting'     => $access['hide_sublisting'],
                'accuracy'            => $accuracy,
                'exercises_completed' => $exercisesCompleted,
                'total_exercises'     => $totalExercises,
                'state'               => $access['is_locked'] ? 'locked' : $state,
            ];
        });

        return $this->success('Ear training levels fetched successfully.', [
            'overall_progress' => [
                'completed' => $overallCompleted,
                'total' => $totalQuestionsOverall
            ],
            'levels' => $levelsData
        ]);
    }

    /**
     * GET /api/ear-training/levels/quizzes/{levelId}
     * Works for both guests and authenticated users.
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
            ->orderBy('order', 'ASC')
            ->get();

        $attempts = $this->getAttemptsForUser($user)
            ->whereIn('ear_training_quiz_id', $quizzes->pluck('id'))
            ->keyBy('ear_training_quiz_id');

        $isSubscribed = $user ? $user->hasActiveSubscription() : false;
        $isLevelPremium = (bool) $level->is_premium;

        $quizzesData = $quizzes->map(function ($quiz) use ($attempts, $isSubscribed, $isLevelPremium) {
            $attempt = $attempts->get($quiz->id);
            $totalQuestions = $quiz->questions_count;

            $state = 'not started';
            $score = 0;

            $isPremium = $isLevelPremium;

            $isLocked = false;
            $lockReason = null;

            if ($isPremium && !$isSubscribed) {
                $isLocked = true;
                $lockReason = 'subscription_required';
                $state = 'locked';
            }

            if (!$isLocked && $attempt) {
                if ($attempt->status === 'completed') {
                    $state = 'completed';
                    $score = $attempt->score;
                } else {
                    $state = 'in progress';
                    $score = $attempt->score;
                }
            }

            return [
                'id'              => $quiz->id,
                'title'           => $quiz->title,
                'description'     => $quiz->description,
                'order'           => $quiz->order,
                'is_premium'      => $isPremium,
                'is_locked'       => $isLocked,
                'lock_reason'     => $lockReason,
                'total_questions' => $totalQuestions,
                'state'           => $state,
                'score'           => $score,
            ];
        });

        $completedCount = $quizzesData->where('state', 'completed')->count();
        $totalQuizzes = $quizzesData->count();

        return response()->json([
            'success' => true,
            'level_progress' => [
                'completed' => $completedCount,
                'total' => $totalQuizzes,
                'progress_text' => $completedCount . '/' . $totalQuizzes . ' completed',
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
     * POST /api/ear-training/check-answer
     * Stateless answer check — works for guests too.
     *
     * Accepts three formats:
     *
     * 1. Legacy single (JSON body):
     *       { "question_id": 1, "answer": 2 }
     *
     * 2. Batch JSON:
     *       { "answers": [{ "question_id": 1, "answer": 2 }, ...] }
     *
     * 3. Indexed form-data / URL-encoded:
     *       question_id[0]=1&answer[0]=2&question_id[1]=3&answer[1]=0
     *       (Laravel automatically parses these into arrays)
     */
    public function checkAnswer(Request $request)
    {
        // ── Track input format to choose response style ──────────────
        $isLegacySingle = false;

        // ── Detect format ────────────────────────────────────────────
        $answers = $request->input('answers');
        $questionIdInput = $request->input('question_id');

        // Format 3: Indexed form-data arrays
        //   question_id[0]=1   → $request->input('question_id') = ['1', '2']
        //   answer[0]=2        → $request->input('answer')      = ['2', '0']
        if ($answers === null && is_array($questionIdInput)) {
            $userAnswers = $request->input('answer');

            if (!is_array($userAnswers)) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'When question_id is an array, answer must also be an array.',
                ], 422);
            }

            $answers = [];
            foreach ($questionIdInput as $index => $qId) {
                $answers[] = [
                    'question_id' => $qId,
                    'answer'      => $userAnswers[$index] ?? null,
                ];
            }
        }

        // Format 1: Legacy single
        if ($answers === null) {
            $isLegacySingle = true;

            $validated = $request->validate([
                'question_id' => 'required|exists:ear_training_questions,id',
                'answer'      => 'required',
            ]);

            $answers = [
                ['question_id' => $validated['question_id'], 'answer' => $validated['answer']],
            ];
        } else {
            // Format 2: Batch JSON (or converted from Format 3)
            if ($request->has('answers')) {
                $request->validate([
                    'answers'              => 'required|array|min:1',
                    'answers.*.question_id' => 'required',
                    'answers.*.answer'     => 'required',
                ]);
            }
        }

        // ── Fetch all questions in ONE query ─────────────────────────
        $questionIds = array_column($answers, 'question_id');
        $questions = EarTrainingQuestion::whereIn('id', $questionIds)->get()->keyBy('id');

        // ── Check each answer ────────────────────────────────────────
        $results = [];
        $hasErrors = false;
        $totalCorrect = 0;

        foreach ($answers as $item) {
            $qId        = $item['question_id'];
            $userAnswer = $item['answer'];
            $question   = $questions->get($qId);

            if (!$question) {
                $hasErrors = true;
                $results[] = [
                    'question_id'    => (int) $qId,
                    'is_correct'     => false,
                    'correct_answer' => null,
                    'error'          => 'Question not found',
                ];
                continue;
            }

            $correctAnswer = $question->correct_answer;
            $isCorrect     = $this->isAnswerCorrect($userAnswer, $correctAnswer);

            if ($isCorrect) {
                $totalCorrect++;
            }

            $results[] = [
                'question_id'    => (int) $qId,
                'is_correct'     => $isCorrect,
                'correct_answer' => $correctAnswer,
            ];
        }

        $total    = count($results);
        $incorrect = $total - $totalCorrect;

        // ── Legacy single response (only when input was Format 1 and no errors) ──
        if ($isLegacySingle && !$hasErrors) {
            $single = $results[0];

            if ($single['is_correct']) {
                return response()->json([
                    'status'     => 'success',
                    'message'    => 'Your answer is correct.',
                    'is_correct' => true,
                ], 200);
            }

            return response()->json([
                'status'         => 'error',
                'message'        => 'Your answer is incorrect.',
                'is_correct'     => false,
                'correct_answer' => $single['correct_answer'],
            ], 200);
        }

        // ── Always return the full batch response for batch/indexed formats ──
        $allCorrect = $totalCorrect === $total && !$hasErrors;

        return response()->json([
            'status'  => $allCorrect ? 'success' : 'partial',
            'message' => $hasErrors
                ? $totalCorrect . ' of ' . $total . ' answers correct (' . $incorrect . ' errors)'
                : ($allCorrect
                    ? 'All answers are correct!'
                    : $totalCorrect . ' of ' . $total . ' answers correct.'),
            'results' => $results,
            'summary' => [
                'total'     => $total,
                'correct'   => $totalCorrect,
                'incorrect' => $incorrect,
            ],
        ], 200);
    }

    /**
     * Compare a user answer against the stored correct answer.
     * Handles both scalar answers (index of options array) and
     * multi-select answers (array of indexes).
     */
    private function isAnswerCorrect($userAnswer, $correctAnswer): bool
    {
        if (is_array($correctAnswer)) {
            return in_array($userAnswer, $correctAnswer, true);
        }

        return (string) $userAnswer === (string) $correctAnswer;
    }

    /**
     * POST /api/ear-training/next-question
     * Works for both guests and authenticated users.
     */
    public function nextQuestion(Request $request)
    {
        $validated = $request->validate([
            'quiz_id' => 'required|exists:ear_training_quizzes,id',
            'question_id' => 'required|exists:ear_training_questions,id',
            'answer' => 'nullable',
        ]);

        $user = auth('sanctum')->user();
        $quizId = $validated['quiz_id'];
        $questionId = $validated['question_id'];
        $userAnswer = $validated['answer'];

        $question = EarTrainingQuestion::findOrFail($questionId);
        $quiz = $question->quiz;

        $attempt = $this->firstOrCreateAttempt($user, $request, $quizId);

        // Ensure total_questions is updated to the current quiz's count
        $attempt->total_questions = $quiz->questions()->count();

        $isCorrect = false;
        if ($userAnswer !== null) {
            $isCorrect = (string)$userAnswer === (string)$question->correct_answer;

            // Check if this question was already answered to avoid double-scoring
            $answeredIds = $attempt->answered_question_ids ?? [];
            if (!in_array($questionId, $answeredIds)) {
                if ($isCorrect) {
                    $attempt->increment('correct_answers');
                }

                $answeredIds[] = (int)$questionId;
                $attempt->answered_question_ids = $answeredIds;
            }

            // Re-calculate score
            if ($attempt->total_questions > 0) {
                $attempt->score = round(($attempt->correct_answers / $attempt->total_questions) * 100);
            }
        }

        // Find next question
        $nextQuestion = EarTrainingQuestion::where('ear_training_quiz_id', $quizId)
            ->where('id', '>', $questionId)
            ->orderBy('id', 'ASC')
            ->first();

        if (!$nextQuestion) {
            $attempt->status = 'completed';
            $attempt->save();

            // Find next quiz in level
            $nextQuiz = EarTrainingQuiz::where('ear_training_level_id', $quiz->ear_training_level_id)
                ->where('id', '>', $quizId)
                ->orderBy('id', 'ASC')
                ->first();

            return $this->success('Quiz completed.', [
                'quiz_completed' => true,
                'score' => $attempt->score,
                'correct_answers' => $attempt->correct_answers,
                'total_questions' => $attempt->total_questions,
                'hints_used' => $attempt->total_hints_used,
                'next_quiz_id' => $nextQuiz ? $nextQuiz->id : null,
            ]);
        }

        // Update progress index to reflect the next question
        $attempt->current_question_index++;
        $attempt->save();

        return $this->success('Next question fetched.', [
            'quiz_completed' => false,
            'next_question' => $nextQuestion->makeHidden(['correct_answer', 'tonic_root_hint', 'created_at', 'updated_at']),
            'current_score' => $attempt->score,
            'is_answer_correct' => $userAnswer !== null ? $isCorrect : null,
        ]);
    }

    /**
     * POST /api/ear-training/previous-question
     * Requires authentication.
     */
    public function previousQuestion(Request $request)
    {
        $validated = $request->validate([
            'quiz_id' => 'required|exists:ear_training_quizzes,id',
            'question_id' => 'required|exists:ear_training_questions,id',
        ]);

        $quizId = $validated['quiz_id'];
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
        $user = auth('sanctum')->user();

        $attempt = $this->firstOrCreateAttempt($user, $request, $question->ear_training_quiz_id);

        $hintIds = $attempt->hint_used_question_ids ?? [];
        if (!in_array($questionId, $hintIds)) {
            $hintIds[] = (int)$questionId;
            $attempt->hint_used_question_ids = $hintIds;
            $attempt->increment('total_hints_used');
        }

        return $this->success('Tonic root hint fetched successfully.', [
            'tonic_root_hint' => $question->tonic_root_hint
        ]);
    }

    /**
     * GET /api/ear-training/level-complete/{levelId}
     * Works for both guests and authenticated users.
     */
    public function levelComplete(Request $request, $levelId)
    {
        $user = auth('sanctum')->user();
        $level = EarTrainingLevel::findOrFail($levelId);

        $quizzes = $level->quizzes()->where('status', 'published')
            ->withCount('questions')
            ->get();
        $quizIds = $quizzes->pluck('id')->toArray();

        $attempts = $this->getAttemptsForUser($user)
            ->whereIn('ear_training_quiz_id', $quizIds);

        $totalQuestions = $quizzes->sum('questions_count');
        $totalCorrect = 0;
        $totalAnswered = 0;
        $totalHints = 0;

        foreach ($attempts as $attempt) {
            $totalCorrect += $attempt->correct_answers ?? 0;
            $totalAnswered += count($attempt->answered_question_ids ?? []);
            $totalHints += $attempt->total_hints_used ?? 0;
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
                    'key'          => 'next_level',
                    'label'        => 'Next Level →',
                    'icon'         => 'arrow_forward',
                    'style'        => 'primary',
                    'api_endpoint' => $nextLevel ? '/ear-training/levels/quizzes/' . $nextLevel->id : null,
                    'method'       => 'GET',
                    'is_available' => $nextLevel !== null,
                    'next_level_id' => $nextLevel?->id,
                ],
            ],
            'motivational_quote' => [
                'text' => $quote,
            ],
        ]);
    }

    /* ------------------------------------------------------------------
     * Helpers
     * ----------------------------------------------------------------*/

    /**
     * Get all attempts for the current user or guest device.
     *
     * @return \Illuminate\Support\Collection<int, \App\Models\EarTrainingQuizAttempt>
     */
    private function getAttemptsForUser($user): \Illuminate\Support\Collection
    {
        if ($user) {
            return EarTrainingQuizAttempt::where('user_id', $user->id)->get();
        }

        $fp = $this->getGuestFingerprint(request());
        if ($fp) {
            return EarTrainingQuizAttempt::where('guest_fingerprint', $fp)->get();
        }

        return collect();
    }

    /**
     * Find or create an attempt for the current user or guest device.
     */
    private function firstOrCreateAttempt($user, Request $request, int $quizId): EarTrainingQuizAttempt
    {
        $attrs = ['ear_training_quiz_id' => $quizId];

        if ($user) {
            $attrs['user_id'] = $user->id;
        } else {
            $attrs['guest_fingerprint'] = $this->getGuestFingerprint($request);
        }

        return EarTrainingQuizAttempt::firstOrCreate($attrs);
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
