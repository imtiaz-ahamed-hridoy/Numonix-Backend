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
        }, 'lesson:id,summary,description'])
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
        }, 'lesson:id,summary,description'])
            ->where('lesson_id', $lessonId)
            ->where('status', 'published')
            ->get();

        if ($quizzes->isEmpty()) {
            return $this->error('No quiz found for this lesson.', 404);
        }

        // Hide correct answers from the response
        // $quizzes->each(function ($quiz) {
        //     $quiz->questions->makeHidden('correct_answer');
        // });

        return $this->success('Quizzes fetched successfully.', $quizzes);
    }

    /**
     * Check individual question answer
     */
    public function checkAnswer(Request $request)
    {
        $request->validate([
            'lesson_id' => 'required|exists:lessons,id',
            'question_id' => 'required|exists:quiz_questions,id',
            'answer' => 'required',
        ]);

        $lesson = Lesson::findOrFail($request->lesson_id);
        $question = QuizQuestion::findOrFail($request->question_id);
        $userAnswer = $request->answer;
        $isCorrect = false;

        // Normalize correct_answer from DB
        $dbCorrectAnswer = $question->correct_answer;
        if (is_string($dbCorrectAnswer)) {
            $decoded = json_decode($dbCorrectAnswer, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                $dbCorrectAnswer = $decoded;
            }
        }

        if ($question->type === 'mcq') {
            $isCorrect = (string)$userAnswer === (string)$dbCorrectAnswer;
        } elseif ($question->type === 'drag_drop' || $question->type === 'tap_order') {
            // Normalize both to JSON for consistent array/object comparison
            $isCorrect = json_encode($userAnswer) === json_encode($dbCorrectAnswer);
        }

        if ($isCorrect) {
            return $this->success('Your answer is correct.', [
                'question_id' => $question->id,
                'answer' => $userAnswer
            ]);
        }

        return $this->error('Your answer is incorrect.', 200, [
            'question_id' => $question->id,
            'correct_answer' => $dbCorrectAnswer,
            'user_answer' => $userAnswer
        ]);
    }


    /**
     * Get Quiz Attempt Details
     */
    public function attemptDetails($id)
    {
        $attempt = QuizAttempt::with('quiz.questions')
            ->where('user_id', Auth::id())
            ->findOrFail($id);

        return $this->success('Quiz attempt details fetched successfully.', $attempt);
    }

    /**
     * Submit Quiz Attempt
     */
    public function submit(Request $request, $quizId)
    {
        $request->validate([
            'answers' => 'required|array',
        ]);

        $quiz = Quiz::with('questions')->findOrFail($quizId);
        $questions = $quiz->questions;
        $userAnswers = $request->answers;

        $totalQuestions = $questions->count();
        $correctAnswersCount = 0;
        $results = [];

        foreach ($questions as $question) {
            $userAnswer = $userAnswers[$question->id] ?? null;
            $isCorrect = false;

            // Normalize correct_answer from DB (in case it's a string that failed JSON casting)
            $dbCorrectAnswer = $question->correct_answer;
            if (is_string($dbCorrectAnswer)) {
                $decoded = json_decode($dbCorrectAnswer, true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    $dbCorrectAnswer = $decoded;
                }
            }

            if ($userAnswer !== null) {
                if ($question->type === 'mcq') {
                    // Normalize both to strings for loose comparison
                    $isCorrect = (string)$userAnswer === (string)$dbCorrectAnswer;
                } elseif ($question->type === 'drag_drop') {
                    // For drag_drop, user might send an object or array. 
                    // Normalize both to JSON strings for a strict comparison of the whole state
                    $isCorrect = json_encode($userAnswer) === json_encode($dbCorrectAnswer);
                } elseif ($question->type === 'tap_order') {
                    // For tap_order, user sends array of indices.
                    $isCorrect = json_encode($userAnswer) === json_encode($dbCorrectAnswer);
                }
            }

            if ($isCorrect) {
                $correctAnswersCount++;
            }

            $results[] = [
                'question_id' => $question->id,
                'user_answer' => $userAnswer,
                'is_correct' => $isCorrect,
                'correct_answer' => $dbCorrectAnswer, // Always return it for feedback in UI
                'type' => $question->type
            ];
        }

        $score = $totalQuestions > 0 ? floor(($correctAnswersCount / $totalQuestions) * 100) : 0;

        $attempt = QuizAttempt::create([
            'quiz_id' => $quiz->id,
            'user_id' => Auth::id(),
            'total_questions' => $totalQuestions,
            'correct_answers' => $correctAnswersCount,
            'score' => $score,
            'answers_data' => $results,
        ]);

        // Send notification
        $attempt->user->notify(new \App\Notifications\AppNotification(
            'Quiz Completed!',
            "You scored {$attempt->score}% on your quiz!",
            ['attempt_id' => $attempt->id, 'quiz_id' => $quiz->id],
            'quiz_completed'
        ));

        return $this->success('Quiz submitted successfully.', [
            'attempt_id' => $attempt->id,
            'score' => (int) $score,
            'correct_answers' => $correctAnswersCount,
            'total_questions' => $totalQuestions,
            'results' => $results
        ]);
    }
}
