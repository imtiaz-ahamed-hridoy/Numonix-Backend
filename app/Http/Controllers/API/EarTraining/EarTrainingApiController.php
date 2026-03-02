<?php

namespace App\Http\Controllers\API\EarTraining;

use App\Http\Controllers\Controller;
use App\Models\EarTrainingLevel;
use App\Models\EarTrainingQuiz;
use App\Models\EarTrainingQuestion;
use App\Models\EarTrainingQuizAttempt;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EarTrainingApiController extends Controller
{
    use ApiResponse;

    public function levels()
    {
        $levels = EarTrainingLevel::where('status', 'published')->get();
        return $this->success('Ear training levels fetched successfully.', $levels);
    }

    public function quizzesByLevel($levelId)
    {
        $quizzes = EarTrainingQuiz::where('ear_training_level_id', $levelId)
            ->where('status', 'published')
            ->get();

        return $this->success('Quizzes fetched successfully.', $quizzes);
    }

    public function questionsByQuiz($quizId)
    {
        $questions = EarTrainingQuestion::where('ear_training_quiz_id', $quizId)
            ->get()
            ->makeHidden(['correct_answer', 'created_at', 'updated_at']);

        return $this->success('Questions fetched successfully.', $questions);
    }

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
                'next_quiz_id' => $nextQuiz ? $nextQuiz->id : null,
            ]);
        }

        // Update progress index to reflect the next question
        $attempt->current_question_index++;
        $attempt->save();

        return $this->success('Next question fetched.', [
            'quiz_completed' => false,
            'next_question' => $nextQuestion->makeHidden('correct_answer'),
            'current_score' => $attempt->score,
            'is_answer_correct' => $userAnswer !== null ? $isCorrect : null,
        ]);
    }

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
            'previous_question' => $previousQuestion->makeHidden('correct_answer'),
        ]);
    }

    public function tonicRootHint($questionId)
    {
        $question = EarTrainingQuestion::findOrFail($questionId);
        return $this->success('Tonic root hint fetched successfully.', [
            'tonic_root_hint' => $question->tonic_root_hint
        ]);
    }
}
