<?php

namespace App\Http\Controllers\API\Quiz;

use App\Http\Controllers\Controller;
use App\Models\Learning;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizQuestion;
use App\Models\GuestDevice;
use App\Traits\ApiResponse;
use App\Traits\GeneratesGuestFingerprint;
use Illuminate\Http\Request;

/**
 * Quiz API Controller.
 *
 * Guest tracking prefers device_id + token (X-Guest-Device-Id + X-Guest-Token headers).
 * If no device headers are present, falls back to guest_fingerprint for tracking.
 */
class QuizApiController extends Controller
{
    use ApiResponse;
    use GeneratesGuestFingerprint;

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
            $q->orderBy('id');
        }])
            ->where('learning_id', $learningId)
            ->where('status', 'published')
            ->first();

        if (!$quiz) {
            return $this->error('No quiz found for this learning.', 404);
        }

        // Optional auth — check previous attempt by user_id or guest_device_id (device-id+token only)
        $user = auth('sanctum')->user();

        $lastAttempt = QuizAttempt::where('quiz_id', $quiz->id);

        if ($user) {
            $lastAttempt->where('user_id', $user->id);
        } else {
            $guestDevice = $this->resolveGuestDeviceFromRequest(request());
            if ($guestDevice) {
                $lastAttempt->where('guest_device_id', $guestDevice->id);
            } else {
                $lastAttempt->where('guest_fingerprint', $this->getGuestFingerprint(request()));
            }
        }

        $lastAttempt = $lastAttempt->latest()->first();

        $questions = $quiz->questions->values()->map(function ($question, $index) {
            $data = [
                'id'            => $question->id,
                'number'        => $index + 1,
                'type'          => $question->type,
                'question_text' => $question->question_text,
                'image_url'     => $question->image_url,
                'options'       => $question->options,
                'id'    => $question->id,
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
                'previous_score'       => $lastAttempt?->score,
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
            $attemptData['guest_fingerprint'] = $this->getGuestFingerprint($request);
            $guestDevice = $this->resolveGuestDeviceFromRequest($request);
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
            $guestDevice = $this->resolveGuestDeviceFromRequest(request());
            if ($guestDevice) {
                $attempt->where('guest_device_id', $guestDevice->id);
            } else {
                $attempt->where('guest_fingerprint', $this->getGuestFingerprint(request()));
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
            $guestDevice = $this->resolveGuestDeviceFromRequest(request());
            if ($guestDevice) {
                $attempt->where('guest_device_id', $guestDevice->id);
            } else {
                $attempt->where('guest_fingerprint', $this->getGuestFingerprint(request()));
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
     * Returns the fresh quiz data.
     */
    public function retry($learningId)
    {
        $quiz = Quiz::where('learning_id', $learningId)
            ->where('status', 'published')
            ->firstOrFail();

        $user = auth('sanctum')->user();

        // Delete previous attempts for this user/device and quiz
        $query = QuizAttempt::where('quiz_id', $quiz->id);

        if ($user) {
            $query->where('user_id', $user->id);
        } else {
            $guestDevice = $this->resolveGuestDeviceFromRequest(request());
            if ($guestDevice) {
                $query->where('guest_device_id', $guestDevice->id);
            } else {
                $query->where('guest_fingerprint', $this->getGuestFingerprint(request()));
            }
        }

        $query->delete();

        // Return fresh quiz data
        return $this->byLearning($learningId);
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
            $guestDevice = $this->resolveGuestDeviceFromRequest(request());
            if ($guestDevice) {
                $attempt->where('guest_device_id', $guestDevice->id);
            } else {
                $attempt->where('guest_fingerprint', $this->getGuestFingerprint(request()));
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
     * Resolve a GuestDevice from request headers.
     *
     * Flutter sends X-Guest-Device-Id and X-Guest-Token headers after calling
     * POST /api/guest/identify. Both must be present and match a known, un-migrated
     * guest device record. Returns null if headers are missing or no match is found.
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
