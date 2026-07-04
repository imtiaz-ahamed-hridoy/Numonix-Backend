<?php

namespace App\Http\Controllers\Web\Backend\EarTraining;

use App\Http\Controllers\Controller;
use App\Models\EarTrainingQuiz;
use App\Models\EarTrainingQuestion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class EarTrainingQuestionController extends Controller
{
    public function index($quizId)
    {
        $quiz = EarTrainingQuiz::with(['questions', 'level'])->findOrFail($quizId);
        return view('backend.layouts.ear-training.questions.index', compact('quiz'));
    }

    public function create($quizId)
    {
        $quiz = EarTrainingQuiz::findOrFail($quizId);
        return view('backend.layouts.ear-training.questions.create', compact('quiz'));
    }

    public function store(Request $request, $quizId)
    {
        $request->validate([
            'question_text' => 'required|string',
            'audio' => 'required|file|mimes:mp3,wav,ogg,m4a|max:5120',
            'tonic_root_hint' => 'required|string',
            'tonic_root_hint_description' => 'nullable|string',
            'mcq_options' => 'required|array|min:2',
            'mcq_correct' => 'required|integer',
            'correct_answer_description' => 'nullable|string',
        ]);

        $data = $request->only(['question_text', 'tonic_root_hint', 'tonic_root_hint_description', 'correct_answer_description']);
        $data['ear_training_quiz_id'] = $quizId;
        $data['options'] = $request->mcq_options;
        $data['correct_answer'] = $request->mcq_correct;

        if ($request->hasFile('audio')) {
            $path = $request->file('audio')->store('ear-training/audio', 'public');
            $data['audio_url'] = Storage::url($path);
        }

        EarTrainingQuestion::create($data);

        return redirect()->route('ear-training.questions.index', $quizId)->with('t-success', 'Question added successfully.');
    }

    public function edit($quizId, $id)
    {
        $quiz = EarTrainingQuiz::findOrFail($quizId);
        $question = EarTrainingQuestion::findOrFail($id);
        return view('backend.layouts.ear-training.questions.edit', compact('quiz', 'question'));
    }

    public function update(Request $request, $quizId, $id)
    {
        $request->validate([
            'question_text' => 'required|string',
            'audio' => 'nullable|file|mimes:mp3,wav,ogg,m4a|max:5120',
            'tonic_root_hint' => 'nullable|string',
            'tonic_root_hint_description' => 'nullable|string',
            'mcq_options' => 'required|array|min:2',
            'mcq_correct' => 'required|integer',
            'correct_answer_description' => 'nullable|string',
        ]);

        $question = EarTrainingQuestion::findOrFail($id);
        $data = $request->only(['question_text', 'tonic_root_hint', 'tonic_root_hint_description', 'correct_answer_description']);
        $data['options'] = $request->mcq_options;
        $data['correct_answer'] = $request->mcq_correct;

        if ($request->hasFile('audio')) {
            if ($question->audio_url) {
                $oldPath = str_replace(url('/storage') . '/', '', $question->audio_url);
                Storage::disk('public')->delete($oldPath);
            }
            $path = $request->file('audio')->store('ear-training/audio', 'public');
            $data['audio_url'] = Storage::url($path);
        }

        $question->update($data);

        return redirect()->route('ear-training.questions.index', $quizId)->with('t-success', 'Question updated successfully.');
    }

    public function destroy($quizId, $id)
    {
        $question = EarTrainingQuestion::findOrFail($id);
        if ($question->audio_url) {
            $oldPath = str_replace(url('/storage') . '/', '', $question->audio_url);
            Storage::disk('public')->delete($oldPath);
        }
        $question->delete();

        return response()->json([
            't-success' => true,
            'message' => 'Question deleted successfully'
        ], 200);
    }
}
