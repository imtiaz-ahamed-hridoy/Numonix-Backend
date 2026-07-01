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
            'level'                  => 'required|in:beginner,intermediate,advance',
            'short_description'      => 'nullable|string|max:255',
            'description'            => 'nullable|string',
            'completion_title'       => 'nullable|string|max:255',
            'completion_description' => 'nullable|string',
            'motivational_quote'     => 'nullable|string|max:500',
            'is_premium'             => 'nullable|boolean',
            'status'                 => 'required|in:draft,published',
        ]);

        // is_premium: null = use category/tier rule (default Tier 1), true = locked, false = explicitly accessible for all
        $isPremium = null;
        if ($request->has('is_premium') && $request->input('is_premium') !== '') {
            $isPremium = filter_var($request->input('is_premium'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        }

        EarTrainingLevel::create([
            'level'                  => $request->level,
            'short_description'      => $request->short_description,
            'description'            => $request->description,
            'completion_title'       => $request->completion_title ?: 'Level complete',
            'completion_description' => $request->completion_description,
            'motivational_quote'     => $request->motivational_quote,
            'is_premium'             => $isPremium,
            'status'                 => $request->status,
        ]);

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
            'level'                  => 'required|in:beginner,intermediate,advance',
            'short_description'      => 'nullable|string|max:255',
            'description'            => 'nullable|string',
            'completion_title'       => 'nullable|string|max:255',
            'completion_description' => 'nullable|string',
            'motivational_quote'     => 'nullable|string|max:500',
            'is_premium'             => 'nullable|boolean',
            'is_guest_accessible'    => 'nullable|boolean',
            'status'                 => 'required|in:draft,published',
        ]);

        $level = EarTrainingLevel::findOrFail($id);

        // is_premium: null = use category/tier rule (default Tier 1), true = locked, false = explicitly accessible for all
        $isPremium = null;
        if ($request->has('is_premium') && $request->input('is_premium') !== '') {
            $isPremium = filter_var($request->input('is_premium'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        }
        
        $isGuestAccessible = null;
        if ($request->has('is_guest_accessible') && $request->input('is_guest_accessible') !== '') {
            $isGuestAccessible = filter_var($request->input('is_guest_accessible'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        }

        $level->update([
            'level'                  => $request->level,
            'short_description'      => $request->short_description,
            'description'            => $request->description,
            'completion_title'       => $request->completion_title ?: 'Level complete',
            'completion_description' => $request->completion_description,
            'motivational_quote'     => $request->motivational_quote,
            'is_premium'             => $isPremium,
            'is_guest_accessible'    => $isGuestAccessible,
            'status'                 => $request->status,
        ]);

        return redirect()->route('ear-training.levels.index')->with('t-success', 'Level updated successfully.');
    }

    public function destroy($id)
    {
        $level = EarTrainingLevel::findOrFail($id);
        $level->delete();

        return response()->json([
            't-success' => true,
            'message'   => 'Level deleted successfully',
        ], 200);
    }
}
