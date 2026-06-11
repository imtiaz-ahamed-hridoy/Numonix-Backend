<?php

namespace App\Http\Controllers\Web\Backend\Cms;

use App\Http\Controllers\Controller;
use App\Models\Cms\CompleteGlossary;
use App\Models\Cms\CompleteGlossarySection;
use App\Models\Cms\CompleteGlossaryItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CompleteGlossaryController extends Controller
{
    public function index()
    {
        $glossary = CompleteGlossary::with('sections.items')->first();
        return view('backend.layouts.cms.complete-glossary', compact('glossary'));
    }

    public function update(Request $request)
    {
        $request->validate([
            'title'                          => 'required|string|max:255',
            'sections'                       => 'nullable|array',
            'sections.*.label'               => 'required_with:sections|string|max:255',
            'sections.*.items'               => 'nullable|array',
            'sections.*.items.*.title'       => 'nullable|string|max:500',
            'sections.*.items.*.body'        => 'required_with:sections.*.items|string',
        ]);

        DB::beginTransaction();
        try {
            $glossary = CompleteGlossary::firstOrCreate([]);
            $glossary->update(['title' => $request->title]);

            // Delete old sections and recreate
            $glossary->sections()->delete();

            if (!empty($request->sections) && is_array($request->sections)) {
                foreach ($request->sections as $sIndex => $sectionData) {
                    if (empty(trim($sectionData['label'] ?? ''))) {
                        continue;
                    }
                    $section = CompleteGlossarySection::create([
                        'complete_glossary_id' => $glossary->id,
                        'label'                => $sectionData['label'],
                        'sort_order'           => $sIndex + 1,
                    ]);

                    if (!empty($sectionData['items']) && is_array($sectionData['items'])) {
                        foreach ($sectionData['items'] as $iIndex => $itemData) {
                            if (empty(trim($itemData['body'] ?? ''))) {
                                continue;
                            }
                            CompleteGlossaryItem::create([
                                'section_id' => $section->id,
                                'title'      => $itemData['title'] ?? null,
                                'body'       => $itemData['body'],
                                'sort_order' => $iIndex + 1,
                            ]);
                        }
                    }
                }
            }

            DB::commit();
            return redirect()->route('cms.complete-glossary.index')
                ->with('success', 'Complete Glossary updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Error: ' . $e->getMessage())->withInput();
        }
    }
}
