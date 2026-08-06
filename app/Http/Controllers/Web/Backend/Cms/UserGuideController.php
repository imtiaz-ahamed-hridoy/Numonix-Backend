<?php

namespace App\Http\Controllers\Web\Backend\Cms;

use App\Http\Controllers\Controller;
use App\Http\Requests\Web\Backend\Cms\UpdateUserGuideRequest;
use App\Models\Cms\UserGuide;
use App\Models\Cms\UserGuideItem;
use App\Models\Cms\UserGuideSection;
use Illuminate\Support\Facades\DB;

class UserGuideController extends Controller
{
    public function index()
    {
        $tabs = UserGuide::with('sections.items')->get()->keyBy('tab');

        return view('backend.layouts.cms.user-guide', compact('tabs'));
    }

    public function update(UpdateUserGuideRequest $request)
    {

        DB::beginTransaction();
        try {
            foreach ($request->tabs as $tabData) {
                $guide = UserGuide::updateOrCreate(
                    ['tab' => $tabData['tab']],
                    [
                        'heading' => $tabData['heading'],
                        'intro_text' => $tabData['intro_text'] ?? null,
                    ]
                );

                $submittedSectionIds = [];

                foreach ($tabData['sections'] ?? [] as $sIndex => $sectionData) {
                    if (! empty($sectionData['id'])) {
                        // Update existing section
                        $section = UserGuideSection::findOrFail($sectionData['id']);
                        $sectionUpdate = [
                            'id' => $sIndex + 1,
                        ];
                        if (isset($sectionData['heading'])) {
                            $sectionUpdate['heading'] = $sectionData['heading'];
                        }
                        $section->update($sectionUpdate);
                        $submittedSectionIds[] = $section->id;
                    } else {
                        // Create new section
                        $section = $guide->sections()->create([
                            'heading' => $sectionData['heading'] ?? 'New Section',
                            'id' => $sIndex + 1,
                        ]);
                        $submittedSectionIds[] = $section->id;
                    }

                    $submittedItemIds = [];
                    $items = $sectionData['items'] ?? [];

                    foreach ($items as $iIndex => $itemData) {
                        $itemDataImages = [];
                        
                        // Process newly uploaded images first
                        if (isset($itemData['new_images']) && is_array($itemData['new_images'])) {
                            foreach ($itemData['new_images'] as $file) {
                                if ($file->isValid()) {
                                    $path = $file->store('cms/user-guide', 'public');
                                    $itemDataImages[] = ['src' => $path];
                                }
                            }
                        } else {
                            // Only process existing if NO new images were uploaded
                            if (isset($itemData['existing_images']) && is_array($itemData['existing_images'])) {
                                foreach ($itemData['existing_images'] as $src) {
                                    $itemDataImages[] = ['src' => $src];
                                }
                            }
                        }

                        $keys = [];
                        if (isset($itemData['keys']) && is_array($itemData['keys'])) {
                            foreach ($itemData['keys'] as $k) {
                                if (trim($k) !== '') {
                                    $keys[] = trim($k);
                                }
                            }
                        }
                        
                        $itemUpdate = [
                            'title' => $itemData['title'] ?? null,
                            'body' => $itemData['body'] ?? '',
                            'images' => empty($itemDataImages) ? null : $itemDataImages,
                            'keys' => empty($keys) ? null : $keys,
                            'id' => $iIndex + 1,
                        ];

                        if (! empty($itemData['id'])) {
                            // Update existing item
                            $item = UserGuideItem::findOrFail($itemData['id']);
                            $item->update($itemUpdate);
                            $submittedItemIds[] = $item->id;
                        } else {
                            // Create new item
                            $item = $section->items()->create($itemUpdate);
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
        } catch (\Throwable $e) {
            DB::rollBack();

            return back()->with('error', 'Error: '.$e->getMessage())->withInput();
        }
    }
}
