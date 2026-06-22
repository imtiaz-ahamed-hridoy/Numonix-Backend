<?php

namespace App\Http\Controllers\Web\Backend;

use App\Http\Controllers\Controller;
use App\Models\LearningGroup;
use Illuminate\Http\Request;

class LearningGroupController extends Controller
{
    public function index()
    {
        $groups = LearningGroup::orderBy('category')->orderBy('group_order')->get();
        return view('backend.layouts.learning-group.index', compact('groups'));
    }

    public function create()
    {
        return view('backend.layouts.learning-group.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'category'    => 'required|in:case_study,fnh_architecture',
            'label'       => 'required|string|max:255',
            'color'       => 'nullable|string|max:20',
            'description' => 'nullable|string|max:500',
            'group_order' => 'nullable|integer|min:0',
            'is_premium'  => 'nullable|boolean',
        ]);

        LearningGroup::create([
            'category'    => $validated['category'],
            'label'       => $validated['label'],
            'color'       => $validated['color'] ?? null,
            'description' => $validated['description'] ?? null,
            'group_order' => $validated['group_order'] ?? 0,
            'is_premium'  => $request->boolean('is_premium'),
        ]);

        return redirect()->route('learning-group.index')
            ->with('success', 'Learning Group created successfully.');
    }

    public function edit($id)
    {
        $group = LearningGroup::findOrFail($id);
        return view('backend.layouts.learning-group.edit', compact('group'));
    }

    public function update(Request $request, $id)
    {
        $group = LearningGroup::findOrFail($id);

        $validated = $request->validate([
            'category'    => 'required|in:case_study,fnh_architecture',
            'label'       => 'required|string|max:255',
            'color'       => 'nullable|string|max:20',
            'description' => 'nullable|string|max:500',
            'group_order' => 'nullable|integer|min:0',
            'is_premium'  => 'nullable|boolean',
        ]);

        $group->update([
            'category'    => $validated['category'],
            'label'       => $validated['label'],
            'color'       => $validated['color'] ?? null,
            'description' => $validated['description'] ?? null,
            'group_order' => $validated['group_order'] ?? 0,
            'is_premium'  => $request->boolean('is_premium'),
        ]);

        return redirect()->route('learning-group.index')
            ->with('success', 'Learning Group updated successfully.');
    }

    public function destroy($id)
    {
        $group = LearningGroup::findOrFail($id);

        // Disassociate any learnings linked to this group
        $group->learnings()->update(['group_id' => null]);

        $group->delete();

        return redirect()->route('learning-group.index')
            ->with('success', 'Learning Group deleted successfully.');
    }
}
