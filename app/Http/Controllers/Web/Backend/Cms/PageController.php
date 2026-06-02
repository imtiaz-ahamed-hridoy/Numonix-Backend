<?php

namespace App\Http\Controllers\Web\Backend\Cms;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Page;
use App\Models\PageSection;

class PageController extends Controller
{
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
        return redirect()->route('cms.pages.index')->with('t-success', 'Page created');
    }

    public function edit($id)
    {
        $page = Page::with('sections')->findOrFail($id);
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
        $page->update($data);
        return redirect()->route('cms.pages.index')->with('t-success', 'Page updated');
    }

    public function destroy($id)
    {
        $page = Page::findOrFail($id);
        $page->delete();
        return redirect()->route('cms.pages.index')->with('t-success', 'Page deleted');
    }

    // simple section store via form
    public function storeSection(Request $request, $pageId)
    {
        $page = Page::findOrFail($pageId);
        $data = $request->validate([
            'type' => 'required|string',
            'order' => 'nullable|integer',
            'content' => 'nullable|string',
        ]);
        $content = null;
        if(!empty($data['content'])){
            $decoded = json_decode($data['content'], true);
            $content = $decoded ?: ['raw' => $data['content']];
        }
        $payload = [
            'type' => $data['type'],
            'order' => $data['order'] ?? ($page->sections()->max('order') + 1),
            'content' => $content,
            'created_by' => auth()->id(),
        ];
        $section = $page->sections()->create($payload);
        return back()->with('t-success', 'Section added');
    }

    public function updateSection(Request $request, $id)
    {
        $section = PageSection::findOrFail($id);
        $data = $request->validate([
            'type' => 'nullable|string',
            'order' => 'nullable|integer',
            'content' => 'nullable|string',
        ]);

        $updateData = [];
        if (array_key_exists('type', $data) && $data['type'] !== null) {
            $updateData['type'] = $data['type'];
        }
        $updateData['order'] = $data['order'] ?? $section->order;
        if (array_key_exists('content', $data)) {
            $decoded = json_decode($data['content'], true);
            $updateData['content'] = $decoded ?: ['raw' => $data['content']];
        }

        $section->update($updateData);
        return back()->with('t-success', 'Section updated');
    }

    public function destroySection($id)
    {
        $section = PageSection::findOrFail($id);
        $section->delete();
        return back()->with('t-success', 'Section deleted');
    }
}
