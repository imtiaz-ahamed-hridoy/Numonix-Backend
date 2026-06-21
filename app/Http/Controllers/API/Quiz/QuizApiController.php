<?php

namespace App\Http\Controllers\API\Quiz;

use App\Http\Controllers\Controller;
use App\Models\Learning;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizQuestion;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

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
        $learning = Learning::findOrFail($learningId);

        $quiz = Quiz::with(['questions' => function ($q) {
            $q->orderBy('sort_order');
        }])
            ->where('learning_id', $learningId)
            ->where('status', 'published')
            ->first();

        if (!$quiz) {
            return $this->error('No quiz found for this learning.', 404);
        }

        // Optional auth — guest gets null
        $userId = auth('sanctum')->id();

        // Check if user has a previous attempt (only for authenticated users)
        $lastAttempt = $userId
            ? QuizAttempt::where('quiz_id', $quiz->id)
                ->where('user_id', $userId)
                ->latest()
                ->first()
            : null;

        $questions = $quiz->questions->values()->map(function ($question, $index) {
            $data = [
                'id'            => $question->id,
                'number'        => $index + 1,
                'type'          => $question->type,
                'question_text' => $question->question_text,
                'image_url'     => $question->image_url,
                'options'       => $question->options,
                'sort_order'    => $question->sort_order,
            ];

            return $data;
        });

        return $this->success('Quiz fetched successfully.', [
            'quiz' => [
                'id'              => $quiz->id,
                'learning_id'     => $quiz->learning_id,
                'learning_title'  => $learning->title,
                'status'          => $quiz->status,
                'total_questions' => $questions->count(),
                'has_previous_attempt' => $lastAttempt !== null,
                'previous_score'  => $lastAttempt?->score,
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

        // Create the attempt record (user_id is nullable for guests)
        $attempt = QuizAttempt::create([
            'quiz_id'             => $quiz->id,
            'user_id'             => $userId,
            'total_questions'     => $totalQuestions,
            'attempted_questions' => $attemptedQuestionsCount,
            'correct_answers'     => $correctAnswersCount,
            'score'               => $score,
            'answers_data'        => $answersData,
        ]);

        // Send notification only for authenticated users
        if ($user) {
            $user->notify(new \App\Notifications\AppNotification(
                'Quiz Completed!',
                "You scored {$score}% on the quiz.",
                ['quiz_id' => $quiz->id, 'score' => $score],
                'quiz_completed'
            ));
        }

        // Determine result title
        $resultTitle = $correctAnswersCount === $totalQuestions ? 'Perfect!' : 'Results';

        // Build actions for the results modal.
        // Auth-only actions (review, retry) are only meaningful for registered users
        // because they require a persisted attempt linked to a user account.
        $actions = [
            [
                'key'          => 'lesson_summary',
                'label'        => 'Lesson Summary',
                'style'        => 'outline',
                'api_endpoint' => '/learnings/summary/' . $learningId,
                'method'       => 'GET',
            ],
        ];

        if ($user) {
            // Prepend review_answers as the primary action for authenticated users
            array_unshift($actions, [
                'key'          => 'review_answers',
                'label'        => 'Review Answers',
                'style'        => 'primary',
                'api_endpoint' => '/quiz/review/' . $attempt->attempt_id,
                'method'       => 'GET',
            ]);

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
     */
    public function review($attemptId)
    {
        $attempt = QuizAttempt::where('attempt_id', $attemptId)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        $quiz = Quiz::with(['questions' => function ($q) {
            $q->orderBy('sort_order');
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
     * Finds the latest quiz attempt for the authenticated user and returns the review data.
     */
    public function reviewByLearning($learningId)
    {
        $quiz = Quiz::where('learning_id', $learningId)
            ->where('status', 'published')
            ->firstOrFail();

        $attempt = QuizAttempt::where('quiz_id', $quiz->id)
            ->where('user_id', Auth::id())
            ->latest()
            ->first();

        if (!$attempt) {
            return $this->error('No quiz attempt found. Please take the quiz first.', 404);
        }

        return $this->review($attempt->attempt_id);
    }

    /**
     * POST /api/quiz/retry/{learningId}
     *
     * Resets quiz state so the user can retake it.
     * Returns the fresh quiz data.
     */
    public function retry($learningId)
    {
        $quiz = Quiz::where('learning_id', $learningId)
            ->where('status', 'published')
            ->firstOrFail();

        // Delete previous attempts for this user and quiz
        QuizAttempt::where('quiz_id', $quiz->id)
            ->where('user_id', Auth::id())
            ->delete();

        // Return fresh quiz data
        return $this->byLearning($learningId);
    }

    /**
     * GET /api/quiz/attempt-details/{id}
     *
     * Get a specific quiz attempt's details.
     */
    public function attemptDetails($id)
    {
        $attempt = QuizAttempt::with('quiz.questions')
            ->where('user_id', Auth::id())
            ->where('attempt_id', $id)
            ->first();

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
            $q->orderBy('sort_order');
        }, 'learning:id,title'])
            ->where('status', 'published')
            ->get();

        return $this->success('Quiz questions fetched successfully.', $quizzes);
    }

    // ─── Private Helpers ───────────────────────────────────────────────────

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
