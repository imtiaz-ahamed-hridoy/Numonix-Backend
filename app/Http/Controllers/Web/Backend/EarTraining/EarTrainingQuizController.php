<?php

namespace App\Http\Controllers\Web\Backend\EarTraining;

use App\Http\Controllers\Controller;
use App\Models\EarTrainingLevel;
use App\Models\EarTrainingQuiz;
use Illuminate\Http\Request;

class EarTrainingQuizController extends Controller
{
    public function index($levelId)
    {
        $level = EarTrainingLevel::with('quizzes')->findOrFail($levelId);
        return view('backend.layouts.ear-training.quizzes.index', compact('level'));
    }

    public function store(Request $request, $levelId)
    {
        $request->validate([
            'status' => 'required|in:draft,published',
        ]);

        EarTrainingQuiz::create([
            'ear_training_level_id' => $levelId,
            'status' => $request->status,
        ]);

        return redirect()->route('ear-training.quizzes.index', $levelId)->with('t-success', 'Quiz created successfully.');
    }

    public function destroy($id)
    {
        $quiz = EarTrainingQuiz::findOrFail($id);
        $quiz->delete();

        return response()->json([
            't-success' => true,
            'message' => 'Quiz deleted successfully'
        ], 200);
    }
}
