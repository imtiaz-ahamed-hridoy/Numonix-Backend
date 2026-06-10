<?php

namespace App\Http\Controllers\Web\Backend\EarTraining;

use App\Http\Controllers\Controller;
use App\Models\EarTrainingLevel;
use Illuminate\Http\Request;

class EarTrainingLevelController extends Controller
{
    public function index()
    {
        $levels = EarTrainingLevel::latest()->get();
        return view('backend.layouts.ear-training.levels.index', compact('levels'));
    }

    public function create()
    {
        return view('backend.layouts.ear-training.levels.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'level' => 'required|in:beginner,intermediate,advance',
            'short_description' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'status' => 'required|in:draft,published',
        ]);

        EarTrainingLevel::create($request->all());

        return redirect()->route('ear-training.levels.index')->with('t-success', 'Level created successfully.');
    }

    public function edit($id)
    {
        $level = EarTrainingLevel::findOrFail($id);
        return view('backend.layouts.ear-training.levels.edit', compact('level'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'level' => 'required|in:beginner,intermediate,advance',
            'short_description' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'status' => 'required|in:draft,published',
        ]);

        $level = EarTrainingLevel::findOrFail($id);
        $level->update($request->all());

        return redirect()->route('ear-training.levels.index')->with('t-success', 'Level updated successfully.');
    }

    public function destroy($id)
    {
        $level = EarTrainingLevel::findOrFail($id);
        $level->delete();

        return response()->json([
            't-success' => true,
            'message' => 'Level deleted successfully'
        ], 200);
    }
}
