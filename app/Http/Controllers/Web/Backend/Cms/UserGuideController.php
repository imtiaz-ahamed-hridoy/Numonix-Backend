<?php

namespace App\Http\Controllers\Web\Backend\Cms;

use App\Http\Controllers\Controller;
use App\Models\Cms\UserGuide;
use App\Models\Cms\UserGuideSection;
use App\Models\Cms\UserGuideItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UserGuideController extends Controller
{
    public function index()
    {
        $tabs = UserGuide::with('sections.items')->get()->keyBy('tab');
        return view('backend.layouts.cms.user-guide', compact('tabs'));
    }

    public function update(Request $request)
    {
        $request->validate([
            'tabs'                               => 'required|array',
            'tabs.*.tab'                         => 'required|in:getting_started,harmonic_builder',
            'tabs.*.heading'                     => 'required|string|max:255',
            'tabs.*.intro_text'                  => 'nullable|string',
            'tabs.*.sections'                    => 'required|array',
            'tabs.*.sections.*.id'               => 'nullable|integer|exists:cms_user_guide_sections,id',
            'tabs.*.sections.*.heading'          => 'nullable|string|max:255',
            'tabs.*.sections.*.items'            => 'nullable|array',
            'tabs.*.sections.*.items.*.id'       => 'nullable|integer|exists:cms_user_guide_items,id',
            'tabs.*.sections.*.items.*.title'    => 'nullable|string|max:500',
            'tabs.*.sections.*.items.*.body'     => 'nullable|string',
        ]);

        DB::beginTransaction();
        try {
            foreach ($request->tabs as $tabData) {
                $guide = UserGuide::updateOrCreate(
                    ['tab' => $tabData['tab']],
                    [
                        'heading'    => $tabData['heading'],
                        'intro_text' => $tabData['intro_text'] ?? null,
                    ]
                );

                $submittedSectionIds = [];

                foreach ($tabData['sections'] as $sIndex => $sectionData) {
                    if (!empty($sectionData['id'])) {
                        // Update existing section
                        $section = UserGuideSection::findOrFail($sectionData['id']);
                        $sectionUpdate = [
                            'sort_order' => $sIndex + 1,
                        ];
                        if (isset($sectionData['heading'])) {
                            $sectionUpdate['heading'] = $sectionData['heading'];
                        }
                        $section->update($sectionUpdate);
                        $submittedSectionIds[] = $section->id;
                    } else {
                        // Create new section
                        $section = $guide->sections()->create([
                            'heading'    => $sectionData['heading'] ?? 'New Section',
                            'sort_order' => $sIndex + 1,
                        ]);
                        $submittedSectionIds[] = $section->id;
                    }

                    $submittedItemIds = [];
                    $items = $sectionData['items'] ?? [];

                    foreach ($items as $iIndex => $itemData) {
                        if (!empty($itemData['id'])) {
                            // Update existing item
                            $item = UserGuideItem::findOrFail($itemData['id']);
                            $item->update([
                                'title'      => $itemData['title'] ?? null,
                                'body'       => $itemData['body'] ?? '',
                                'sort_order' => $iIndex + 1,
                            ]);
                            $submittedItemIds[] = $item->id;
                        } else {
                            // Create new item
                            $item = $section->items()->create([
                                'title'      => $itemData['title'] ?? null,
                                'body'       => $itemData['body'] ?? '',
                                'sort_order' => $iIndex + 1,
                            ]);
                            $submittedItemIds[] = $item->id;
                        }
                    }

                    // Delete orphaned items (removed from UI)
                    $section->items()
                        ->whereNotIn('id', $submittedItemIds)
                        ->delete();
                }

                // Delete orphaned sections (removed from UI)
                $guide->sections()
                    ->whereNotIn('id', $submittedSectionIds)
                    ->delete();
            }

            DB::commit();
            return redirect()->route('cms.user-guide.index')
                ->with('success', 'User Guide updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Error: ' . $e->getMessage())->withInput();
        }
    }
}
