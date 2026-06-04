<?php

namespace App\Http\Controllers\Web\Backend\Cms;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Page;
use App\Models\PageSection;
use App\Traits\ElementDataNormalizer;
use Illuminate\Support\Facades\DB;

class PageController extends Controller
{
    use ElementDataNormalizer;

    public function index()
    {
        $pages = Page::orderBy('order')->get();
        return view('backend.cms.pages.index', compact('pages'));
    }

    public function create()
    {
        return view('backend.cms.pages.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string',
            'slug' => 'required|string|unique:pages,slug',
            'subtitle' => 'nullable|string',
            'hero_image' => 'nullable|string',
            'published' => 'nullable|boolean',
        ]);
        $data['published'] = $request->has('published');
        $data['created_by'] = auth()->id();
        $page = Page::create($data);
        return redirect()->route('cms.pages.edit', $page->id)->with('t-success', 'Page created, please add content.');
    }

    public function edit($id)
    {
        $page = Page::with(['sections' => function($q) {
            $q->orderBy('order', 'asc');
        }])->findOrFail($id);
        return view('backend.cms.pages.edit', compact('page'));
    }

    public function update(Request $request, $id)
    {
        $page = Page::findOrFail($id);
        $data = $request->validate([
            'title' => 'required|string',
            'slug' => 'required|string|unique:pages,slug,'.$page->id,
            'subtitle' => 'nullable|string',
            'hero_image' => 'nullable|string',
            'published' => 'nullable|boolean',
        ]);
        $data['published'] = $request->has('published');
        
        DB::beginTransaction();
        try {
            $page->update($data);
            
            if ($request->has('sections') && is_array($request->sections)) {
                $this->saveSections($page, $request->sections, $request);
            } else {
                // If no sections were sent (e.g. all were deleted), clear them out
                $this->saveSections($page, [], $request);
            }
            
            DB::commit();
            return redirect()->route('cms.pages.index')->with('t-success', 'Page updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('t-error', 'Error updating page: ' . $e->getMessage())->withInput();
        }
    }

    public function destroy($id)
    {
        $page = Page::findOrFail($id);
        // Delete all section files before deleting the page
        foreach ($page->sections as $section) {
            if (!empty($section->content['file_url'])) {
                $this->deletePublicFile($section->content['file_url']);
            }
        }
        $page->delete();
        return redirect()->route('cms.pages.index')->with('t-success', 'Page deleted');
    }

    private function saveSections(Page $page, array $sections, Request $request)
    {
        // Get existing section IDs to detect which ones to delete
        $existingSectionIds = $page->sections()->pluck('id')->toArray();
        $retainedSectionIds = [];
        
        foreach ($sections as $sIndex => $sectionData) {
            $type = $sectionData['type'] ?? 'text';
            $order = $sectionData['order'] ?? ($sIndex + 1);
            $contentData = $sectionData['content'] ?? [];
            $settingsData = $sectionData['settings'] ?? [];
            
            if (is_string($contentData)) {
                // Try decoding if it was passed as stringified JSON
                $decoded = json_decode($contentData, true);
                $contentData = $decoded ?: ['text' => $contentData];
            }
            
            // Handle file uploads exactly like Learning elements
            if ($request->hasFile("sections.{$sIndex}.file")) {
                $fileUrl = $this->storePublicFile($request->file("sections.{$sIndex}.file"), 'cms_pages');
                $contentData['file_url'] = $fileUrl;
            } elseif (!empty($sectionData['existing_file_url'])) {
                $contentData['file_url'] = $sectionData['existing_file_url'];
            }
            
            $contentData = $this->normalizeElementData($type, $contentData);

            $payload = [
                'type' => $type,
                'order' => $order,
                'content' => $contentData,
                'settings' => $settingsData,
            ];

            if (!empty($sectionData['id'])) {
                $section = PageSection::find($sectionData['id']);
                if ($section && $section->page_id == $page->id) {
                    $section->update($payload);
                    $retainedSectionIds[] = $section->id;
                } else {
                    $payload['created_by'] = auth()->id();
                    $section = $page->sections()->create($payload);
                    $retainedSectionIds[] = $section->id;
                }
            } else {
                $payload['created_by'] = auth()->id();
                $section = $page->sections()->create($payload);
                $retainedSectionIds[] = $section->id;
            }
        }
        
        // Delete sections that were removed
        $sectionsToDelete = array_diff($existingSectionIds, $retainedSectionIds);
        if (!empty($sectionsToDelete)) {
            $deletedSections = PageSection::whereIn('id', $sectionsToDelete)->get();
            foreach ($deletedSections as $ds) {
                if (!empty($ds->content['file_url'])) {
                    $this->deletePublicFile($ds->content['file_url']);
                }
                $ds->delete();
            }
        }
    }
}
