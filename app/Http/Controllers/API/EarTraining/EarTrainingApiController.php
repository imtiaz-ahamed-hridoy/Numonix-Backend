<?php

namespace App\Http\Controllers\API\EarTraining;

use App\Http\Controllers\Controller;
use App\Models\EarTrainingLevel;
use App\Models\EarTrainingQuiz;
use App\Models\EarTrainingQuestion;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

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
}
