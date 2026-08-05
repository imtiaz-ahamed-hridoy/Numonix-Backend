<?php

namespace App\Http\Controllers\Web\Backend\EarTraining;

use App\Http\Controllers\Controller;
use App\Http\Requests\Web\Backend\EarTraining\StoreEarTrainingLevelRequest;
use App\Models\EarTrainingLevel;

class EarTrainingLevelController extends Controller
{
    public function index()
    {
        // Ordering is implicit: exactly 3 stages (beginner → intermediate → advance),
        // driven by insertion order (id).
        $levels = EarTrainingLevel::orderBy('id')->get();

        return view('backend.layouts.ear-training.levels.index', compact('levels'));
    }

    public function create()
    {
        $allLevels = EarTrainingLevel::orderBy('id')->get(['id', 'level']);

        return view('backend.layouts.ear-training.levels.create', compact('allLevels'));
    }

    public function store(StoreEarTrainingLevelRequest $request)
    {
        EarTrainingLevel::create($this->buildAttributes($request));

        return redirect()->route('ear-training.levels.index')
            ->with('t-success', 'Stage created successfully.');
    }

    public function edit($id)
    {
        $level     = EarTrainingLevel::findOrFail($id);
        $allLevels = EarTrainingLevel::where('id', '!=', $id)->orderBy('id')->get(['id', 'level']);

        return view('backend.layouts.ear-training.levels.edit', compact('level', 'allLevels'));
    }

    public function update(StoreEarTrainingLevelRequest $request, $id)
    {
        $level = EarTrainingLevel::findOrFail($id);
        $level->update($this->buildAttributes($request));

        return redirect()->route('ear-training.levels.index')
            ->with('t-success', 'Stage updated successfully.');
    }

    public function destroy($id)
    {
        EarTrainingLevel::findOrFail($id)->delete();

        return response()->json([
            't-success' => true,
            'message'   => 'Stage deleted successfully.',
        ]);
    }

    // ── Private helpers ────────────────────────────────────────────────────

    /**
     * Build the attributes array for store/update from the validated request.
     * Centralised here to keep store() and update() DRY.
     */
    private function buildAttributes(StoreEarTrainingLevelRequest $request): array
    {
        // Tri-state is_guest_accessible / is_premium sync
        $guestOverride    = $request->input('is_guest_accessible', 'null');
        $isGuestAccessible = null;
        $isPremium         = null;

        if ($guestOverride === 'true') {
            $isGuestAccessible = true;
            $isPremium         = false;
        } elseif ($guestOverride === 'false') {
            $isGuestAccessible = false;
            $isPremium         = true;
        } else {
            $isGuestAccessible = null;
            if ($request->has('is_premium') && $request->input('is_premium') !== '') {
                $isPremium = filter_var($request->input('is_premium'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            }
        }

        return [
            // Core
            'level'                  => $request->level,
            'short_description'      => $request->short_description,
            'description'            => $request->description,

            // Stage display
            'accent_colour'          => $request->accent_colour,
            'patterns_label'         => $request->patterns_label,
            'next_stage_teaser'      => $request->next_stage_teaser,

            // Unlock chain (ordering is implicit via id)
            'unlock_after_level_id'  => $request->input('unlock_after_level_id') ?: null,

            // Level Complete Screen
            'completion_title'       => $request->completion_title ?: 'Level complete',
            'completion_description' => $request->completion_description,
            'motivational_quote'     => $request->motivational_quote,

            // Access & status
            'is_premium'             => $isPremium,
            'is_guest_accessible'    => $isGuestAccessible,
            'status'                 => $request->status,
        ];
    }
}
