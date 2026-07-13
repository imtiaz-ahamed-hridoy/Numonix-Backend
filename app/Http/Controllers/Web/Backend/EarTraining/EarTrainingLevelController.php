<?php

namespace App\Http\Controllers\Web\Backend\EarTraining;

use App\Http\Controllers\Controller;
use App\Http\Requests\Web\Backend\EarTraining\StoreEarTrainingLevelRequest;
use App\Models\EarTrainingLevel;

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

    public function store(StoreEarTrainingLevelRequest $request)
    {
        // is_premium: null = use category/tier rule (default Tier 1), true = locked, false = explicitly accessible for all
        $isPremium = null;
        if ($request->has('is_premium') && $request->input('is_premium') !== '') {
            $isPremium = filter_var($request->input('is_premium'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        }

        // Sync is_guest_accessible with is_premium (matching GuestAccessController::toggleItem logic)
        $guestOverride = $request->input('is_guest_accessible', 'null');
        $isGuestAccessible = null;
        if ($guestOverride === 'true') {
            $isGuestAccessible = true;
            $isPremium = false;
        } elseif ($guestOverride === 'false') {
            $isGuestAccessible = false;
            $isPremium = true;
        } else {
            $isGuestAccessible = null;
            // is_premium from request (or null) is used as-is
        }

        EarTrainingLevel::create([
            'level' => $request->level,
            'short_description' => $request->short_description,
            'description' => $request->description,
            'completion_title' => $request->completion_title ?: 'Level complete',
            'completion_description' => $request->completion_description,
            'motivational_quote' => $request->motivational_quote,
            'is_premium' => $isPremium,
            'is_guest_accessible' => $isGuestAccessible,
            'status' => $request->status,
        ]);

        return redirect()->route('ear-training.levels.index')->with('t-success', 'Level created successfully.');
    }

    public function edit($id)
    {
        $level = EarTrainingLevel::findOrFail($id);

        return view('backend.layouts.ear-training.levels.edit', compact('level'));
    }

    public function update(StoreEarTrainingLevelRequest $request, $id)
    {
        $level = EarTrainingLevel::findOrFail($id);

        // is_premium: null = use category/tier rule (default Tier 1), true = locked, false = explicitly accessible for all
        $isPremium = null;
        if ($request->has('is_premium') && $request->input('is_premium') !== '') {
            $isPremium = filter_var($request->input('is_premium'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        }

        // Sync is_guest_accessible with is_premium (matching GuestAccessController::toggleItem logic)
        $guestOverride = $request->input('is_guest_accessible', 'null');
        $isGuestAccessible = null;
        if ($guestOverride === 'true') {
            $isGuestAccessible = true;
            $isPremium = false;
        } elseif ($guestOverride === 'false') {
            $isGuestAccessible = false;
            $isPremium = true;
        } else {
            $isGuestAccessible = null;
            // is_premium from request (or null) is used as-is
        }

        $level->update([
            'level' => $request->level,
            'short_description' => $request->short_description,
            'description' => $request->description,
            'completion_title' => $request->completion_title ?: 'Level complete',
            'completion_description' => $request->completion_description,
            'motivational_quote' => $request->motivational_quote,
            'is_premium' => $isPremium,
            'is_guest_accessible' => $isGuestAccessible,
            'status' => $request->status,
        ]);

        return redirect()->route('ear-training.levels.index')->with('t-success', 'Level updated successfully.');
    }

    public function destroy($id)
    {
        $level = EarTrainingLevel::findOrFail($id);
        $level->delete();

        return response()->json([
            't-success' => true,
            'message' => 'Level deleted successfully',
        ], 200);
    }
}
