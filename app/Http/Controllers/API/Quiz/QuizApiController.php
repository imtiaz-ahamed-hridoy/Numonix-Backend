<?php

namespace App\Http\Controllers\API\Quiz;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Quiz;
use App\Models\Lesson;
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
        }, 'lesson:id'])
            ->where('status', 'published')
            ->get();

        // Hide correct answers from the response
        // $quizzes->each(function ($quiz) {
        //     $quiz->questions->makeHidden('correct_answer');
        // });

        return $this->success('Quiz questions fetched successfully.', $quizzes);
    }

    /**
     * Get Quiz by Lesson ID
     */
    public function byLesson($lessonId)
    {
        $quizzes = Quiz::with(['questions' => function ($q) {
            $q->orderBy('sort_order');
        }])
            ->where('lesson_id', $lessonId)
            ->where('status', 'published')
            ->get();

        if ($quizzes->isEmpty()) {
            return $this->error('No quiz found for this lesson.', 404);
        }

        $formatted = $quizzes->map(function ($quiz) {

            $grouped = $quiz->questions
                ->makeHidden(['correct_answer', 'created_at', 'updated_at'])
                ->groupBy('type')
                ->map(fn($items) => $items->values());

            return [
                'id'         => $quiz->id,
                'lesson_id'  => $quiz->lesson_id,
                'status'     => $quiz->status,
                'mcq'        => $grouped->get('mcq', collect())->values(),
                'drag_drop'  => $grouped->get('drag_drop', collect())->values(),
                'tap_order'  => $grouped->get('tap_order', collect())->values(),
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
            'lesson_id'   => 'required|exists:lessons,id',
            'question_id' => 'required|exists:quiz_questions,id',
            'answer'      => 'required',
        ]);

        $question = QuizQuestion::findOrFail($validated['question_id']);

        $userAnswer = $validated['answer'];

        /*
    |--------------------------------------------------------------------------
    | Normalize User Answer
    |--------------------------------------------------------------------------
    */

        // If frontend sends JSON string like "[2,1,0,3]"
        if (is_string($userAnswer)) {
            $decoded = json_decode($userAnswer, true);

            if (json_last_error() === JSON_ERROR_NONE) {
                $userAnswer = $decoded;
            }
        }

        /*
    |--------------------------------------------------------------------------
    | Strict Order Questions (drag_drop, tap_order)
    |--------------------------------------------------------------------------
    */

        if (in_array($question->type, ['drag_drop', 'tap_order'])) {

            if (!is_array($userAnswer)) {
                return response()->json([
                    'message' => 'Invalid answer format. Expected array.'
                ], 422);
            }

            // Convert both arrays to string values to avoid int/string mismatch
            $userAnswer    = array_values(array_map('strval', $userAnswer));
            $correctAnswer = array_values(array_map('strval', (array) $question->correct_answer));

            $isCorrect = $userAnswer === $correctAnswer; // STRICT ORDER CHECK
        }
        /*
        |--------------------------------------------------
        | MCQ Question
        |--------------------------------------------------
        */ elseif ($question->type === 'mcq') {
            // Unwrap single-element arrays for MCQ comparison
            $u = $userAnswer;
            if (is_array($u) && count($u) === 1) {
                $u = reset($u);
            }
            $c = $question->correct_answer;
            if (is_array($c) && count($c) === 1) {
                $c = reset($c);
            }

            // Safe comparison for MCQ
            if (is_array($u) || is_array($c)) {
                $isCorrect = json_encode($u) === json_encode($c);
            } else {
                $isCorrect = (string) $u === (string) $c;
            }
        } else {
            return response()->json([
                'message' => 'Unsupported question type.'
            ], 400);
        }

        /*
    |--------------------------------------------------------------------------
    | Response
    |--------------------------------------------------------------------------
    */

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
            ->firstOrFail();

        return $this->success('Quiz attempt details fetched successfully.', $attempt);
    }

    /**
     * Submit Quiz Attempt
     */
    // public function submit(Request $request, $lessonId)
    // {
    //     $request->validate([
    //         'answers' => 'required|array',
    //     ]);

    //     $quiz = Quiz::with('questions')->findOrFail($lessonId);
    //     $questions = $quiz->questions;
    //     $userAnswers = $request->answers;

    //     $totalQuestions = $questions->count();
    //     $correctAnswersCount = 0;
    //     $attemptedQuestionsCount = 0;
    //     $results = [];

    //     foreach ($questions as $question) {
    //         $userAnswer = $userAnswers[$question->id] ?? null;
    //         $isCorrect = false;

    //         // Normalize correct_answer from DB (in case it's a string that failed JSON casting)
    //         $dbCorrectAnswer = $question->correct_answer;
    //         if (is_string($dbCorrectAnswer)) {
    //             $decoded = json_decode($dbCorrectAnswer, true);
    //             if (json_last_error() === JSON_ERROR_NONE) {
    //                 $dbCorrectAnswer = $decoded;
    //             }
    //         }

    //         if ($userAnswer !== null) {
    //             // If it's a string, ensure it's not basically empty before counting as an attempt
    //             // If it's an array/object, consider it an attempt
    //             $isRealAttempt = is_string($userAnswer) ? trim((string)$userAnswer) !== '' : !empty($userAnswer);

    //             if ($isRealAttempt) {
    //                 $attemptedQuestionsCount++;
    //             }

    //             if ($question->type === 'mcq') {
    //                 // Normalize both to strings for loose comparison
    //                 $isCorrect = (string)$userAnswer === (string)$dbCorrectAnswer;
    //             } elseif ($question->type === 'drag_drop') {
    //                 // For drag_drop, user might send an object or array. 
    //                 // Normalize both to JSON strings for a strict comparison of the whole state
    //                 $isCorrect = json_encode($userAnswer) === json_encode($dbCorrectAnswer);
    //             } elseif ($question->type === 'tap_order') {
    //                 // For tap_order, user sends array of indices.
    //                 $isCorrect = json_encode($userAnswer) === json_encode($dbCorrectAnswer);
    //             }
    //         }

    //         if ($isCorrect) {
    //             $correctAnswersCount++;
    //         }

    //         $results[] = [
    //             'question_id' => $question->id,
    //             'user_answer' => $userAnswer,
    //             'is_correct' => $isCorrect,
    //             'correct_answer' => $dbCorrectAnswer, // Always return it for feedback in UI
    //             'type' => $question->type
    //         ];
    //     }

    //     $score = $totalQuestions > 0 ? floor(($correctAnswersCount / $totalQuestions) * 100) : 0;

    //     $attempt = QuizAttempt::create([
    //         'quiz_id' => $quiz->id,
    //         'user_id' => Auth::id(),
    //         'total_questions' => $totalQuestions,
    //         'attempted_questions' => $attemptedQuestionsCount,
    //         'correct_answers' => $correctAnswersCount,
    //         'score' => $score,
    //         'answers_data' => $results,
    //     ]);

    //     // Send notification
    //     $attempt->user->notify(new \App\Notifications\AppNotification(
    //         'Quiz Completed!',
    //         "You scored {$attempt->score}% on your quiz!",
    //         ['attempt_id' => $attempt->id, 'quiz_id' => $quiz->id],
    //         'quiz_completed'
    //     ));

    //     return $this->success('Quiz submitted successfully.', [
    //         'attempt_id' => $attempt->id,
    //         'score' => (int) $score,
    //         'correct_answers' => $correctAnswersCount,
    //         'attempted_questions' => $attemptedQuestionsCount,
    //         'total_questions' => $totalQuestions,
    //         'results' => $results
    //     ]);
    // }


    public function submit(Request $request, $lessonId)
    {
        $request->validate([
            'answers' => ['required', 'array'],
            'answers.*.question_id' => ['required', 'integer'],
            'answers.*.answer' => ['nullable']
        ]);

        // Fetch quiz by lesson_id (Fix #1)
        $quiz = Quiz::with('questions')
            ->where('lesson_id', $lessonId)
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

            /*
            |--------------------------------------------------
            | Normalize Correct Answer
            |--------------------------------------------------
            */
            $correctAnswer = $question->correct_answer;

            // Handle potential stringified JSON from DB if casting fails
            if (is_string($correctAnswer)) {
                $decoded = json_decode($correctAnswer, true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    $correctAnswer = $decoded;
                }
            }

            /*
            |--------------------------------------------------
            | Normalize User Answer
            |--------------------------------------------------
            */
            $userAnswer = $userAnswerRaw;

            // Handle potential stringified JSON from Request
            if (is_string($userAnswer)) {
                $decoded = json_decode($userAnswer, true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    $userAnswer = $decoded;
                }
            }

            if (!is_null($userAnswer)) {
                $attemptedQuestionsCount++;
            }

            /*
            |--------------------------------------------------
            | Compare Answer Based on Question Type
            |--------------------------------------------------
            */
            $isCorrect = false;

            if (!is_null($userAnswer)) {

                switch ($question->type) {

                    case 'mcq':
                        // Unwrap single-element arrays for MCQ comparison
                        $u = $userAnswer;
                        if (is_array($u) && count($u) === 1) {
                            $u = reset($u);
                        }
                        $c = $correctAnswer;
                        if (is_array($c) && count($c) === 1) {
                            $c = reset($c);
                        }

                        // Safe comparison: don't cast arrays to strings directly
                        if (is_array($u) || is_array($c)) {
                            $isCorrect = json_encode($u) === json_encode($c);
                        } else {
                            $isCorrect = (string)$u === (string)$c;
                        }
                        break;

                    case 'drag_drop':
                    case 'tap_order':
                        if (is_array($userAnswer) && is_array($correctAnswer)) {
                            // Normalize both arrays to string values for strict comparison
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

        /*
    |--------------------------------------------------
    | Score Calculation
    |--------------------------------------------------
    */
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
