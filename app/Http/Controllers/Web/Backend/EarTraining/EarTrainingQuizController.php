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
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'order' => 'required|integer',
            'is_premium' => 'boolean',
            'status' => 'required|in:draft,published',
        ]);

        EarTrainingQuiz::create([
            'ear_training_level_id' => $levelId,
            'title' => $request->title,
            'description' => $request->description,
            'order' => $request->order,
            'is_premium' => $request->has('is_premium'),
            'status' => $request->status,
        ]);

        return redirect()->route('ear-training.quizzes.index', $levelId)->with('t-success', 'Quiz created successfully.');
    }

    public function edit($id)
    {
        $quiz = EarTrainingQuiz::findOrFail($id);
        return view('backend.layouts.ear-training.quizzes.edit', compact('quiz'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'order' => 'required|integer',
            'is_premium' => 'boolean',
            'status' => 'required|in:draft,published',
        ]);

        $quiz = EarTrainingQuiz::findOrFail($id);
        
        $quiz->update([
            'title' => $request->title,
            'description' => $request->description,
            'order' => $request->order,
            'is_premium' => $request->has('is_premium'),
            'status' => $request->status,
        ]);

        return redirect()->route('ear-training.quizzes.index', $quiz->ear_training_level_id)->with('t-success', 'Quiz updated successfully.');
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
