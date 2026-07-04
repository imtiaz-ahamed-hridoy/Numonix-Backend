<?php

namespace App\Http\Controllers\API\Quiz;

use App\Http\Controllers\Controller;
use App\Models\Learning;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizQuestion;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

/**
 * Quiz API Controller.
 *
 * Guest authentication is handled by the ValidateGuestHeaders middleware.
 * All guest requests must include X-Guest-Device-Id, X-Guest-Token,
 * and X-Guest-Fingerprint headers. The resolved GuestDevice is
 * attached to $request->_guest_device by the middleware.
 */
class QuizApiController extends Controller
{
    use ApiResponse;

    /**
     * GET /api/quiz/by-learning/{learningId}
     *
     * Returns the quiz with all questions for a learning (without correct answers).
     * Matches the Flutter "Quiz" screen with progress dots and question cards.
     */
    public function byLearning($learningId)
    {
        $user        = auth('sanctum')->user();
        $guestDevice = $user ? null : $this->getGuestDevice(request());

        return $this->buildQuizResponse($learningId, $user, $guestDevice);
    }

    /**
     * Build the quiz data + attempt statistics response.
     *
     * Shared between byLearning() and retry() so both flows resolve
     * auth/guest context exactly once and use the same logic.
     */
    private function buildQuizResponse($learningId, $user, $guestDevice, $prefetchedQuiz = null): \Illuminate\Http\JsonResponse
    {
        $learning = Learning::findOrFail($learningId);

        $quiz = $prefetchedQuiz ?? Quiz::with(['questions' => function ($q) {
            $q->orderBy('id');
        }])
            ->where('learning_id', $learningId)
            ->where('status', 'published')
            ->first();

        if (!$quiz) {
            return $this->error('No quiz found for this learning.', 404);
        }

        // Scope attempts to the resolved user or guest device
        $attemptsQuery = QuizAttempt::where('quiz_id', $quiz->id);

        if ($user) {
            $attemptsQuery->where('user_id', $user->id);
        } elseif ($guestDevice) {
            $attemptsQuery->where('guest_device_id', $guestDevice->id);
        } else {
            // Neither user nor guest device — only possible if middleware was bypassed (e.g., internal call without context)
            return $this->error('Authentication required.', 422);
        }

        $allAttempts = $attemptsQuery->get();

        // Compute aggregate stats from all attempts
        $bestScore    = $allAttempts->max('score');
        $bestAttempt  = $allAttempts->sortByDesc('score')->first();
        $attemptsCount = $allAttempts->count();
        $latestAttempt = $allAttempts->sortByDesc('attempt_id')->first();

        // Accuracy from best attempt: correct / attempted * 100
        $bestAccuracy = 0;
        if ($bestAttempt && $bestAttempt->attempted_questions > 0) {
            $bestAccuracy = (int) round(($bestAttempt->correct_answers / $bestAttempt->attempted_questions) * 100);
        }

        $questions = $quiz->questions->values()->map(function ($question, $index) {
            return [
                'id'            => $question->id,
                'number'        => $index + 1,
                'type'          => $question->type,
                'question_text' => $question->question_text,
                'image_url'     => $question->image_url,
                'options'       => $question->options,
            ];
        });

        return $this->success('Quiz fetched successfully.', [
            'quiz' => [
                'id'               => $quiz->id,
                'learning_id'      => $quiz->learning_id,
                'learning_title'   => $learning->title,
                'status'           => $quiz->status,
                'total_questions'  => $questions->count(),
                'has_previous_attempt' => $attemptsCount > 0,
                'attempts_count'       => $attemptsCount,
                'best_score'           => $bestScore !== null ? (int) round($bestScore) : null,
                'best_accuracy'        => $bestAccuracy,
                'previous_score'       => $latestAttempt?->score ? (int) round($latestAttempt->score) : null,
                'is_guest'             => $user === null,
            ],
            'questions' => $questions,
        ]);
    }

    /**
     * POST /api/quiz/check-answer
     *
     * Check a single answer in real-time (for instant feedback on the quiz screen).
     */
    public function checkAnswer(Request $request)
    {
        $validated = $request->validate([
            'question_id' => 'required|exists:quiz_questions,id',
            'answer'      => 'required',
        ]);

        $question = QuizQuestion::findOrFail($validated['question_id']);
        $userAnswer = $this->normalizeAnswer($validated['answer']);
        $isCorrect = $this->compareAnswer($question, $userAnswer);

        return $this->success($isCorrect ? 'Correct!' : 'Incorrect.', [
            'question_id'    => $question->id,
            'is_correct'     => $isCorrect,
            'correct_answer' => $question->correct_answer,
            'explanation'    => $question->explanation,
        ]);
    }

    /**
     * POST /api/quiz/submit/{learningId}
     *
     * Submit all answers at once. Returns the "Results" modal data
     * matching the Flutter UI: score circle, correct count, actions.
     */
    public function submit(Request $request, $learningId)
    {
        $request->validate([
            'answers'               => ['required', 'array'],
            'answers.*.question_id' => ['required', 'integer'],
            'answers.*.answer'      => ['nullable'],
        ]);

        $learning = Learning::findOrFail($learningId);

        $quiz = Quiz::with('questions')
            ->where('learning_id', $learningId)
            ->where('status', 'published')
            ->firstOrFail();

        $questions = $quiz->questions->keyBy('id');
        $totalQuestions = $questions->count();
        $correctAnswersCount = 0;
        $attemptedQuestionsCount = 0;
        $answersData = [];

        foreach ($request->answers as $submitted) {
            $questionId = $submitted['question_id'];
            $userAnswerRaw = $submitted['answer'] ?? null;

            if (!isset($questions[$questionId])) {
                continue;
            }

            $question = $questions[$questionId];
            $userAnswer = $this->normalizeAnswer($userAnswerRaw);

            if (!is_null($userAnswer)) {
                $attemptedQuestionsCount++;
            }

            $isCorrect = !is_null($userAnswer) && $this->compareAnswer($question, $userAnswer);

            if ($isCorrect) {
                $correctAnswersCount++;
            }

            $answersData[] = [
                'question_id'    => $questionId,
                'type'           => $question->type,
                'user_answer'    => $userAnswer,
                'correct_answer' => $question->correct_answer,
                'is_correct'     => $isCorrect,
            ];
        }

        $score = $totalQuestions > 0
            ? (int) round(($correctAnswersCount / $totalQuestions) * 100)
            : 0;

        // Use optional auth — guests get null user_id (DB column is nullable)
        /** @var \App\Models\User|null $user */
        $user   = auth('sanctum')->user();
        $userId = $user?->id;

        // Build attempt data: authenticated users get user_id, guests get guest_device_id
        $attemptData = [
            'quiz_id'             => $quiz->id,
            'total_questions'     => $totalQuestions,
            'attempted_questions' => $attemptedQuestionsCount,
            'correct_answers'     => $correctAnswersCount,
            'score'               => $score,
            'answers_data'        => $answersData,
        ];

        if ($user) {
            $attemptData['user_id'] = $userId;
        } else {
            $guestDevice = $this->getGuestDevice($request);
            if ($guestDevice) {
                $attemptData['guest_device_id'] = $guestDevice->id;
                $guestDevice->markActivity();
            }
        }

        $attempt = QuizAttempt::create($attemptData);

        // Send notification only for authenticated users
        if ($user) {
            $user->notify(new \App\Notifications\AppNotification(
                'Quiz Completed!',
                "You scored {$score}% on the quiz.",
                ['quiz_id' => $quiz->id, 'score' => $score],
                'quiz_completed'
            ));
        }

        // Accuracy = (correct / attempted) × 100, reflects quality of answered questions
        $accuracy = $attemptedQuestionsCount > 0
            ? (int) round(($correctAnswersCount / $attemptedQuestionsCount) * 100)
            : 0;

        // Determine result title
        $resultTitle = $correctAnswersCount === $totalQuestions ? 'Perfect!' : 'Results';

        // Build actions for the results modal.
        // review_answers is now available to guests too (review endpoint supports guests).
        // retry and continue remain auth-only.
        $actions = [
            [
                'key'          => 'review_answers',
                'label'        => 'Review Answers',
                'style'        => 'primary',
                'api_endpoint' => '/quiz/review/' . $attempt->attempt_id,
                'method'       => 'GET',
            ],
            [
                'key'          => 'lesson_summary',
                'label'        => 'Lesson Summary',
                'style'        => 'outline',
                'api_endpoint' => '/learnings/summary/' . $learningId,
                'method'       => 'GET',
            ],
        ];

        if ($user) {
            $actions[] = [
                'key'          => 'retry_quiz',
                'label'        => 'Retry Quiz',
                'style'        => 'outline',
                'api_endpoint' => '/quiz/retry/' . $learningId,
                'method'       => 'POST',
            ];

            $actions[] = [
                'key'          => 'continue',
                'label'        => 'Continue →',
                'style'        => 'outline',
                'api_endpoint' => '/learnings/next',
                'method'       => 'POST',
            ];
        }

        return $this->success('Quiz submitted successfully.', [
            'result' => [
                'title'               => $resultTitle,
                'attempt_id'          => $attempt->attempt_id,
                'score'               => $score,
                'accuracy'            => $accuracy,
                'correct_answers'     => $correctAnswersCount,
                'total_questions'     => $totalQuestions,
                'attempted_questions' => $attemptedQuestionsCount,
                'summary_text'        => 'You answered ' . $correctAnswersCount . ' out of ' . $totalQuestions . ' correctly',
                'is_guest'            => $user === null,
            ],
            'actions' => $actions,
        ]);
    }

    /**
     * GET /api/quiz/review/{attemptId}
     *
     * Returns the "Review Answers" screen data matching the Flutter UI:
     * each question with correct/incorrect status, correct answer, and explanation.
     *
     * Works for both authenticated and guest users:
     * - Authenticated users can only access their own attempts.
     * - Guest users can only access attempts with their own fingerprint.
     */
    public function review($attemptId)
    {
        $user = auth('sanctum')->user();

        $attempt = QuizAttempt::where('attempt_id', $attemptId);

        if ($user) {
            $attempt->where('user_id', $user->id);
        } else {
            $guestDevice = $this->getGuestDevice(request());
            if ($guestDevice) {
                $attempt->where('guest_device_id', $guestDevice->id);
            }
        }

        $attempt = $attempt->firstOrFail();

        $quiz = Quiz::with(['questions' => function ($q) {
            $q->orderBy('id');
        }, 'learning:id,title,category'])
            ->findOrFail($attempt->quiz_id);

        $answersData = collect($attempt->answers_data ?? [])->keyBy('question_id');

        $reviewItems = $quiz->questions->values()->map(function ($question, $index) use ($answersData) {
            $answerEntry = $answersData->get($question->id);
            $isCorrect = $answerEntry['is_correct'] ?? false;
            $userAnswer = $answerEntry['user_answer'] ?? null;

            // Format correct answer for display
            $correctAnswerDisplay = $this->formatAnswerForDisplay($question);

            return [
                'number'                 => $index + 1,
                'question_id'            => $question->id,
                'type'                   => $question->type,
                'question_text'          => $question->question_text,
                'is_correct'             => $isCorrect,
                'user_answer'            => $userAnswer,
                'correct_answer'         => $question->correct_answer,
                'correct_answer_display' => $correctAnswerDisplay,
                'explanation'            => $question->explanation,
                'options'                => $question->options,
            ];
        });

        // Build bottom actions for the review screen
        $actions = [
            [
                'key'          => 'retry_quiz',
                'label'        => 'Retry Quiz',
                'style'        => 'outline',
                'api_endpoint' => '/quiz/retry/' . $quiz->learning_id,
                'method'       => 'POST',
            ],
            [
                'key'          => 'lesson_summary',
                'label'        => 'Lesson Summary',
                'style'        => 'primary',
                'api_endpoint' => '/learnings/summary/' . $quiz->learning_id,
                'method'       => 'GET',
            ],
        ];

        return $this->success('Review answers fetched successfully.', [
            'title'           => 'Review Answers',
            'learning_id'     => $quiz->learning_id,
            'learning_title'  => $quiz->learning?->title,
            'score'           => $attempt->score,
            'correct_answers' => $attempt->correct_answers,
            'total_questions' => $attempt->total_questions,
            'items'           => $reviewItems,
            'actions'         => $actions,
        ]);
    }

    /**
     * GET /api/quiz/review-by-learning/{learningId}
     *
     * Returns the "Review Answers" screen using the learning_id.
     * Finds the latest quiz attempt for the user (authenticated or guest)
     * and returns the review data.
     */
    public function reviewByLearning($learningId)
    {
        $quiz = Quiz::where('learning_id', $learningId)
            ->where('status', 'published')
            ->firstOrFail();

        $user = auth('sanctum')->user();

        $attempt = QuizAttempt::where('quiz_id', $quiz->id);

        if ($user) {
            $attempt->where('user_id', $user->id);
        } else {
            $guestDevice = $this->getGuestDevice(request());
            if ($guestDevice) {
                $attempt->where('guest_device_id', $guestDevice->id);
            }
        }

        $attempt = $attempt->latest()->first();

        if (!$attempt) {
            return $this->error('No quiz attempt found. Please take the quiz first.', 404);
        }

        return $this->review($attempt->attempt_id);
    }

    /**
     * POST /api/quiz/retry/{learningId}
     *
     * Resets quiz state so the user can retake it.
     * Returns the fresh quiz data using the same buildQuizResponse method
     * as byLearning(), ensuring consistent stats computation.
     */
    public function retry($learningId)
    {
        $quiz = Quiz::with(['questions' => function ($q) {
            $q->orderBy('id');
        }])
            ->where('learning_id', $learningId)
            ->where('status', 'published')
            ->firstOrFail();

        $user        = auth('sanctum')->user();
        $guestDevice = $user ? null : $this->getGuestDevice(request());

        // Scope deletion to the resolved user or guest device
        $query = QuizAttempt::where('quiz_id', $quiz->id);

        if ($user) {
            $query->where('user_id', $user->id);
        } elseif ($guestDevice) {
            $query->where('guest_device_id', $guestDevice->id);
        }

        $query->delete();

        // Return fresh quiz data — pass the already-fetched quiz (with questions
        // eager-loaded) to buildQuizResponse, eliminating the double query.
        return $this->buildQuizResponse($learningId, $user, $guestDevice, $quiz);
    }

    /**
     * GET /api/quiz/attempt-details/{id}
     *
     * Get a specific quiz attempt's details.
     *
     * Works for both authenticated and guest users:
     * - Authenticated users can only access their own attempts.
     * - Guest users can only access attempts with their own fingerprint.
     */
    public function attemptDetails($id)
    {
        $user = auth('sanctum')->user();

        $attempt = QuizAttempt::with('quiz.questions')
            ->where('attempt_id', $id);

        if ($user) {
            $attempt->where('user_id', $user->id);
        } else {
            $guestDevice = $this->getGuestDevice(request());
            if ($guestDevice) {
                $attempt->where('guest_device_id', $guestDevice->id);
            }
        }

        $attempt = $attempt->first();

        if (!$attempt) {
            return $this->error('Nothing found.', 404);
        }

        return $this->success('Quiz attempt details fetched successfully.', [
            'attempt_id'          => $attempt->attempt_id,
            'quiz_id'             => $attempt->quiz_id,
            'score'               => $attempt->score,
            'correct_answers'     => $attempt->correct_answers,
            'total_questions'     => $attempt->total_questions,
            'attempted_questions' => $attempt->attempted_questions,
            'answers_data'        => $attempt->answers_data,
        ]);
    }

    /**
     * GET /api/quiz/questions
     *
     * List all published quizzes with their questions.
     */
    public function questions()
    {
        $quizzes = Quiz::with(['questions' => function ($q) {
            $q->orderBy('id');
        }, 'learning:id,title'])
            ->where('status', 'published')
            ->get();

        return $this->success('Quiz questions fetched successfully.', $quizzes);
    }

    // ─── Private Helpers ───────────────────────────────────────────────────

    /**
     * Get the validated guest device from the middleware.
     */
    private function getGuestDevice(Request $request): ?\App\Models\GuestDevice
    {
        return $request->input('_guest_device');
    }

    /**
     * Normalize user answer input (decode JSON strings, etc.)
     */
    private function normalizeAnswer($answer)
    {
        if (is_null($answer)) return null;

        if (is_string($answer)) {
            $decoded = json_decode($answer, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                return $decoded;
            }
        }

        return $answer;
    }

    /**
     * Compare user answer against the correct answer for a question.
     */
    private function compareAnswer(QuizQuestion $question, $userAnswer): bool
    {
        $correctAnswer = $question->correct_answer;

        switch ($question->type) {
            case 'mcq':
                $u = is_array($userAnswer) && count($userAnswer) === 1 ? reset($userAnswer) : $userAnswer;
                $c = is_array($correctAnswer) && count($correctAnswer) === 1 ? reset($correctAnswer) : $correctAnswer;

                if (is_array($u) || is_array($c)) {
                    return json_encode($u) === json_encode($c);
                }
                return (string) $u === (string) $c;

            case 'tap_order':
                if (!is_array($userAnswer) || !is_array($correctAnswer)) {
                    return false;
                }
                return array_values(array_map('strval', $userAnswer))
                    === array_values(array_map('strval', $correctAnswer));

            default:
                return false;
        }
    }

    /**
     * Format the correct answer for human-readable display on the Review screen.
     */
    private function formatAnswerForDisplay(QuizQuestion $question): string
    {
        $correct = $question->correct_answer;
        $options = $question->options;

        switch ($question->type) {
            case 'mcq':
                // If correct_answer is an index, look up the option text
                if (is_numeric($correct) && is_array($options) && isset($options[(int) $correct])) {
                    return (string) $options[(int) $correct];
                }
                if (is_array($correct) && count($correct) === 1) {
                    $idx = reset($correct);
                    if (is_numeric($idx) && is_array($options) && isset($options[(int) $idx])) {
                        return (string) $options[(int) $idx];
                    }
                }
                return is_array($correct) ? implode(', ', $correct) : (string) $correct;

            case 'tap_order':
                // Show the correct order as a readable sequence
                if (is_array($correct) && is_array($options)) {
                    $ordered = array_map(function ($idx) use ($options) {
                        return $options[(int) $idx] ?? $idx;
                    }, $correct);
                    return implode(' → ', $ordered);
                }
                return is_array($correct) ? implode(' → ', $correct) : (string) $correct;

            default:
                return is_array($correct) ? json_encode($correct) : (string) $correct;
        }
    }
}
