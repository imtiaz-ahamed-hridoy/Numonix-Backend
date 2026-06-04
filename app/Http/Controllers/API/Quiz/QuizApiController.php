<?php

namespace App\Http\Controllers\API\Quiz;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Quiz;
use App\Models\Learning;
use App\Models\QuizQuestion;
use App\Models\QuizAttempt;
use App\Traits\ApiResponse;
use Illuminate\Support\Facades\Auth;

class QuizApiController extends Controller
{
    use ApiResponse;

    /**
     * Get Quiz with questions
     */
    public function questions(Request $request)
    {
        $quizzes = Quiz::with(['questions' => function ($q) {
            $q->orderBy('sort_order');
        }, 'learning:id'])
            ->where('status', 'published')
            ->get();

        return $this->success('Quiz questions fetched successfully.', $quizzes);
    }

    /**
     * Get Quiz by Learning ID
     */
    public function byLearning($learningId)
    {
        $quizzes = Quiz::with(['questions' => function ($q) {
            $q->orderBy('sort_order');
        }])
            ->where('learning_id', $learningId)
            ->where('status', 'published')
            ->get();

        if ($quizzes->isEmpty()) {
            return $this->error('No quiz found for this learning.', 404);
        }

        $formatted = $quizzes->map(function ($quiz) {

            $questions = $quiz->questions
                ->makeHidden(['correct_answer', 'created_at', 'updated_at'])
                ->values();

            return [
                'id'         => $quiz->id,
                'learning_id'  => $quiz->learning_id,
                'status'     => $quiz->status,
                'questions'  => $questions,
            ];
        });

        return $this->success('Quizzes fetched successfully.', $formatted);
    }

    /**
     * Check individual question answer
     */
    public function checkAnswer(Request $request)
    {
        $validated = $request->validate([
            'learning_id' => 'required|exists:learnings,id',
            'question_id' => 'required|exists:quiz_questions,id',
            'answer'      => 'required',
        ]);

        $question = QuizQuestion::findOrFail($validated['question_id']);
        $userAnswer = $validated['answer'];

        if (is_string($userAnswer)) {
            $decoded = json_decode($userAnswer, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                $userAnswer = $decoded;
            }
        }

        if (in_array($question->type, ['tap_order'])) {
            if (!is_array($userAnswer)) {
                return response()->json(['message' => 'Invalid answer format. Expected array.'], 422);
            }
            $userAnswer    = array_values(array_map('strval', $userAnswer));
            $correctAnswer = array_values(array_map('strval', (array) $question->correct_answer));
            $isCorrect = $userAnswer === $correctAnswer;
        } elseif ($question->type === 'mcq') {
            $u = $userAnswer;
            if (is_array($u) && count($u) === 1) {
                $u = reset($u);
            }
            $c = $question->correct_answer;
            if (is_array($c) && count($c) === 1) {
                $c = reset($c);
            }
            if (is_array($u) || is_array($c)) {
                $isCorrect = json_encode($u) === json_encode($c);
            } else {
                $isCorrect = (string) $u === (string) $c;
            }
        } else {
            return response()->json(['message' => 'Unsupported question type.'], 400);
        }

        if ($isCorrect) {
            return response()->json([
                'message'     => 'Your answer is correct.',
                'question_id' => $question->id,
            ], 200);
        }

        return response()->json([
            'message'        => 'Your answer is incorrect.',
            'question_id'    => $question->id,
            'correct_answer' => $question->correct_answer,
        ], 200);
    }

    /**
     * Get Quiz Attempt Details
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

        return $this->success('Quiz attempt details fetched successfully.', $attempt);
    }

    public function submit(Request $request, $learningId)
    {
        $request->validate([
            'answers' => ['required', 'array'],
            'answers.*.question_id' => ['required', 'integer'],
            'answers.*.answer' => ['nullable']
        ]);

        $quiz = Quiz::with('questions')
            ->where('learning_id', $learningId)
            ->firstOrFail();

        $questions = $quiz->questions->keyBy('id');

        $totalQuestions = $questions->count();
        $correctAnswersCount = 0;
        $attemptedQuestionsCount = 0;
        $results = [];

        foreach ($request->answers as $submitted) {
            $questionId = $submitted['question_id'];
            $userAnswerRaw = $submitted['answer'] ?? null;

            if (!isset($questions[$questionId])) {
                continue;
            }

            $question = $questions[$questionId];
            $correctAnswer = $question->correct_answer;

            if (is_string($correctAnswer)) {
                $decoded = json_decode($correctAnswer, true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    $correctAnswer = $decoded;
                }
            }

            $userAnswer = $userAnswerRaw;
            if (is_string($userAnswer)) {
                $decoded = json_decode($userAnswer, true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    $userAnswer = $decoded;
                }
            }

            if (!is_null($userAnswer)) {
                $attemptedQuestionsCount++;
            }

            $isCorrect = false;
            if (!is_null($userAnswer)) {
                switch ($question->type) {
                    case 'mcq':
                        $u = $userAnswer;
                        if (is_array($u) && count($u) === 1) {
                            $u = reset($u);
                        }
                        $c = $correctAnswer;
                        if (is_array($c) && count($c) === 1) {
                            $c = reset($c);
                        }
                        if (is_array($u) || is_array($c)) {
                            $isCorrect = json_encode($u) === json_encode($c);
                        } else {
                            $isCorrect = (string)$u === (string)$c;
                        }
                        break;
                    case 'tap_order':
                        if (is_array($userAnswer) && is_array($correctAnswer)) {
                            $normUser = array_values(array_map('strval', $userAnswer));
                            $normCorrect = array_values(array_map('strval', $correctAnswer));
                            $isCorrect = $normUser === $normCorrect;
                        }
                        break;
                }
            }

            if ($isCorrect) {
                $correctAnswersCount++;
            }

            $results[] = [
                'question_id' => $questionId,
                'type' => $question->type,
                'user_answer' => $userAnswer,
                'correct_answer' => $correctAnswer,
                'is_correct' => $isCorrect,
            ];
        }

        $score = $totalQuestions > 0
            ? (int) round(($correctAnswersCount / $totalQuestions) * 100)
            : 0;

        $attempt = QuizAttempt::create([
            'quiz_id' => $quiz->id,
            'user_id' => Auth::id(),
            'total_questions' => $totalQuestions,
            'attempted_questions' => $attemptedQuestionsCount,
            'correct_answers' => $correctAnswersCount,
            'score' => $score,
            'answers_data' => $results,
        ]);

        /** @var \App\Models\User $user */
        $user = Auth::user();
        if ($user) {
            $user->notify(new \App\Notifications\AppNotification(
                'Quiz Completed!',
                "You scored {$score}% on the quiz.",
                ['quiz_id' => $quiz->id, 'score' => $score],
                'quiz_completed'
            ));
        }

        return response()->json([
            'message' => 'Quiz submitted successfully.',
            'data' => [
                'attempt_id' => $attempt->id,
                'score' => $score,
                'correct_answers' => $correctAnswersCount,
                'attempted_questions' => $attemptedQuestionsCount,
                'total_questions' => $totalQuestions,
                'results' => $results
            ]
        ]);
    }
}
