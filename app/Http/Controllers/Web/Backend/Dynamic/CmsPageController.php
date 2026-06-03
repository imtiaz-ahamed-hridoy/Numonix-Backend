<?php

namespace App\Http\Controllers\Web\Backend\Dynamic;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Page;
use App\Models\PageSection;

class CmsPageController extends Controller
{
    public function index()
    {
        $pages = Page::orderBy('order')->get();
        return view('backend.cms.index', compact('pages'));
    }

    public function create()
    {
        return view('backend.cms.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string',
            'slug' => 'required|string|unique:pages,slug',
            'subtitle' => 'nullable|string',
            'published' => 'sometimes|boolean',
        ]);

        $page = Page::create(array_merge($data, ['created_by' => auth()->id()]));

        return redirect()->route('cms.pages.edit', $page->id)->with('success', 'Page created');
    }

    public function edit($id)
    {
        $page = Page::with('sections')->findOrFail($id);
        return view('backend.cms.edit', compact('page'));
    }

    public function update(Request $request, $id)
    {
        $page = Page::findOrFail($id);
        $data = $request->validate([
            'title' => 'required|string',
            'slug' => 'required|string|unique:pages,slug,'.$page->id,
            'subtitle' => 'nullable|string',
            'published' => 'sometimes|boolean',
        ]);
        $page->update($data);
        return back()->with('success', 'Page updated');
    }

    public function destroy($id)
    {
        $page = Page::findOrFail($id);
        $page->delete();
        return redirect()->route('cms.pages.index')->with('success', 'Page deleted');
    }

    // Sections management via simple form posts
    public function sectionStore(Request $request, $pageId)
    {
        $page = Page::findOrFail($pageId);
        $data = $request->validate([
            'type' => 'required|string',
            'content' => 'nullable|string',
            'settings' => 'nullable|string',
        ]);
        $content = null;
        if(!empty($data['content'])){
            $decoded = json_decode($data['content'], true);
            $content = $decoded ?: ['raw' => $data['content']];
        }
        $settings = null;
        if(!empty($data['settings'])){
            $settings = json_decode($data['settings'], true) ?: ['raw' => $data['settings']];
        }
        $payload = [
            'type' => $data['type'],
            'content' => $content,
            'settings' => $settings,
            'created_by' => auth()->id(),
            'order' => $page->sections()->count() + 1,
        ];
        $page->sections()->create($payload);
        return back()->with('success', 'Section added');
    }

    public function sectionUpdate(Request $request, $id)
    {
        $section = PageSection::findOrFail($id);
        $data = $request->validate([
            'content' => 'nullable|string',
            'settings' => 'nullable|string',
            'order' => 'nullable|integer',
        ]);
        $content = null;
        if(isset($data['content'])){
            $content = json_decode($data['content'], true) ?: ['raw' => $data['content']];
        }
        $settings = null;
        if(isset($data['settings'])){
            $settings = json_decode($data['settings'], true) ?: ['raw' => $data['settings']];
        }
        $section->update([
            'content' => $content ?? $section->content,
            'settings' => $settings ?? $section->settings,
            'order' => $data['order'] ?? $section->order,
        ]);
        return back()->with('success', 'Section updated');
    }

    public function sectionDestroy($id)
    {
        $section = PageSection::findOrFail($id);
        $section->delete();
        return back()->with('success', 'Section removed');
    }
}
