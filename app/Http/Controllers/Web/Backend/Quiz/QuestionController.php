<?php

namespace App\Http\Controllers\Web\Backend\Quiz;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Quiz;
use App\Models\QuizQuestion;
use Illuminate\Support\Facades\Storage;

class QuestionController extends Controller
{
    public function index($quizId)
    {
        $quiz = Quiz::with('questions')->findOrFail($quizId);
        return view('backend.layouts.quiz.questions.index', compact('quiz'));
    }

    public function create($quizId)
    {
        $quiz = Quiz::findOrFail($quizId);
        return view('backend.layouts.quiz.questions.create', compact('quiz'));
    }

    public function store(Request $request, $quizId)
    {
        $request->validate([
            'type' => 'required|in:mcq,drag_drop,tap_order',
            'question_text' => 'required|string',
            'image' => 'nullable|image|max:2048',
            'sort_order' => 'nullable|integer',
        ]);

        $data = $request->only(['type', 'question_text', 'sort_order']);
        $data['quiz_id'] = $quizId;

        // Handle Image
        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('quizzes/questions', 'public');
            $data['image_url'] = Storage::url($path);
        }

        // Handle Type Specific Data
        if ($request->type === 'mcq') {
            $data['options'] = $request->mcq_options;
            $data['correct_answer'] = $request->mcq_correct;
        } elseif ($request->type === 'drag_drop') {
            $data['options'] = [
                'tokens' => $request->drag_tokens,
                'slots' => $request->drag_slots
            ];
            // Mapping comes as an array where key is token index and value is slot index
            $data['correct_answer'] = $request->token_slot_mapping;
        } elseif ($request->type === 'tap_order') {
            $data['options'] = $request->tap_items;
            // tap_order comes as an array where key is item index and value is sequence (1, 2, 3...)
            $tapOrder = $request->tap_order;
            asort($tapOrder); // Sort by sequence
            $data['correct_answer'] = array_keys($tapOrder); // Array of indices in correct order
        }

        QuizQuestion::create($data);

        return redirect()->route('quiz.questions.index', $quizId)->with('t-success', 'Question added successfully.');
    }

    public function edit($quizId, $id)
    {
        $quiz = Quiz::findOrFail($quizId);
        $question = QuizQuestion::findOrFail($id);
        return view('backend.layouts.quiz.questions.edit', compact('quiz', 'question'));
    }

    public function update(Request $request, $quizId, $id)
    {
        $request->validate([
            'type' => 'required|in:mcq,drag_drop,tap_order',
            'question_text' => 'required|string',
            'image' => 'nullable|image|max:2048',
            'sort_order' => 'nullable|integer',
        ]);

        $question = QuizQuestion::findOrFail($id);
        $data = $request->only(['type', 'question_text', 'sort_order']);

        if ($request->hasFile('image')) {
            if ($question->image_url) {
                $oldPath = str_replace(url('/storage') . '/', '', $question->image_url);
                Storage::disk('public')->delete($oldPath);
            }
            $path = $request->file('image')->store('quizzes/questions', 'public');
            $data['image_url'] = Storage::url($path);
        }

        if ($request->type === 'mcq') {
            $data['options'] = $request->mcq_options;
            $data['correct_answer'] = $request->mcq_correct;
        } elseif ($request->type === 'drag_drop') {
            $data['options'] = [
                'tokens' => $request->drag_tokens,
                'slots' => $request->drag_slots
            ];
            // Mapping comes as an array where key is token index and value is slot index
            $data['correct_answer'] = $request->token_slot_mapping;
        } elseif ($request->type === 'tap_order') {
            $data['options'] = $request->tap_items;
            // tap_order comes as an array where key is item index and value is sequence (1, 2, 3...)
            $tapOrder = $request->tap_order;
            asort($tapOrder);
            $data['correct_answer'] = array_keys($tapOrder);
        }

        $question->update($data);

        return redirect()->route('quiz.questions.index', $quizId)->with('t-success', 'Question updated successfully.');
    }

    public function destroy($quizId, $id)
    {
        $question = QuizQuestion::findOrFail($id);
        if ($question->image_url) {
            $oldPath = str_replace(url('/storage') . '/', '', $question->image_url);
            Storage::disk('public')->delete($oldPath);
        }
        $question->delete();

        return response()->json([
            't-success' => true,
            'message' => 'Question deleted successfully'
        ], 200);
    }
}
