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
use Illuminate\Support\Facades\Auth;

class EarTrainingApiController extends Controller
{
    use ApiResponse;

    /**
     * GET /api/ear-training/levels
     * Works for both guests and authenticated users.
     */
    public function levels()
    {
        $user = auth('sanctum')->user();
        $userId = $user?->id;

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

        // Batch-load all user attempts in 1 query
        $userAttempts = $userId
            ? EarTrainingQuizAttempt::where('user_id', $userId)->get()
            : collect();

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
                'is_premium'          => (bool) $level->is_premium,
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
        $userId = $user?->id;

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

        $attempts = $userId
            ? EarTrainingQuizAttempt::where('user_id', $userId)
                ->whereIn('ear_training_quiz_id', $quizzes->pluck('id'))
                ->get()
                ->keyBy('ear_training_quiz_id')
            : collect();

        $isSubscribed = $user ? $user->hasActiveSubscription() : false;

        $quizzesData = $quizzes->map(function ($quiz) use ($attempts, $isSubscribed) {
            $attempt = $attempts->get($quiz->id);
            $totalQuestions = $quiz->questions_count;

            $state = 'not started';
            $score = 0;

            $isPremium = (bool) $quiz->is_premium;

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
     */
    public function checkAnswer(Request $request)
    {
        $validated = $request->validate([
            'question_id' => 'required|exists:ear_training_questions,id',
            'answer' => 'required',
        ]);

        $question = EarTrainingQuestion::findOrFail($validated['question_id']);

        $userAnswer = $validated['answer'];
        $correctAnswer = $question->correct_answer;

        $isCorrect = (string)$userAnswer === (string)$correctAnswer;

        if ($isCorrect) {
            return response()->json([
                'status' => 'success',
                'message' => 'Your answer is correct.',
                'is_correct' => true,
            ], 200);
        }

        return response()->json([
            'status' => 'error',
            'message' => 'Your answer is incorrect.',
            'is_correct' => false,
            'correct_answer' => $correctAnswer,
        ], 200);
    }

    /**
     * POST /api/ear-training/next-question
     * Requires authentication (saves progress).
     */
    public function nextQuestion(Request $request)
    {
        $validated = $request->validate([
            'quiz_id' => 'required|exists:ear_training_quizzes,id',
            'question_id' => 'required|exists:ear_training_questions,id',
            'answer' => 'nullable',
        ]);

        $userId = Auth::id();
        $quizId = $validated['quiz_id'];
        $questionId = $validated['question_id'];
        $userAnswer = $validated['answer'];

        $question = EarTrainingQuestion::findOrFail($questionId);
        $quiz = $question->quiz;

        $attempt = EarTrainingQuizAttempt::firstOrCreate(
            ['user_id' => $userId, 'ear_training_quiz_id' => $quizId]
        );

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
     * Requires authentication (tracks hint usage).
     */
    public function tonicRootHint($questionId)
    {
        $question = EarTrainingQuestion::findOrFail($questionId);
        $userId = Auth::id();

        $attempt = EarTrainingQuizAttempt::firstOrCreate(
            ['user_id' => $userId, 'ear_training_quiz_id' => $question->ear_training_quiz_id]
        );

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
     * Requires authentication.
     */
    public function levelComplete($levelId)
    {
        $userId = Auth::id();
        $level = EarTrainingLevel::findOrFail($levelId);

        $quizzes = $level->quizzes()->where('status', 'published')
            ->withCount('questions')
            ->get();
        $quizIds = $quizzes->pluck('id')->toArray();

        $attempts = EarTrainingQuizAttempt::where('user_id', $userId)
            ->whereIn('ear_training_quiz_id', $quizIds)
            ->get();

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
