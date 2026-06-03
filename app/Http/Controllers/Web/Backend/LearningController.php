<?php

namespace App\Http\Controllers\Web\Backend;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Learning;
use App\Models\LearningPage;
use App\Models\LearningPageElement;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;

class LearningController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $data = Learning::query()
                ->select([
                    'id',
                    'category',
                    'title',
                    'slug',
                    'status',
                    'is_published',
                    'thumnail_image_url',
                    'sort_order',
                    'created_at'
                ])
                ->orderBy('sort_order', 'ASC')
                ->orderBy('id', 'ASC');

            return DataTables::of($data)
                ->addIndexColumn()
                ->editColumn('category', function (Learning $learning) {
                    return ucwords(str_replace('_', ' ', $learning->category));
                })
                ->editColumn('is_published', function (Learning $learning) {
                    return $learning->is_published
                        ? "<span class='badge bg-success'>Yes</span>"
                        : "<span class='badge bg-secondary'>No</span>";
                })
                ->editColumn('status', function (Learning $learning) {
                    return match ($learning->status) {
                        'active'      => "<span class='badge bg-success'>Active</span>",
                        'coming_soon' => "<span class='badge bg-warning'>Coming Soon</span>",
                        default       => "<span class='badge bg-danger'>Inactive</span>",
                    };
                })
                ->addColumn('action', function (Learning $learning) {
                    $editUrl = route('learning.edit', $learning->id);

                    $buttons = '<div class="btn-group btn-group-sm" role="group" aria-label="Actions">';
                    $buttons .= '<a href="' . $editUrl . '" class="btn btn-primary fs-14 text-white" title="Edit">
                                    <i class="fe fe-edit"></i>
                                 </a>';
                    $buttons .= '<a href="#" onclick="showDeleteConfirm(' . $learning->id . ')" class="btn btn-danger fs-14 text-white" title="Delete">
                                    <i class="fe fe-trash"></i>
                                 </a>';
                    $buttons .= '</div>';

                    return $buttons;
                })
                ->rawColumns(['status', 'action', 'is_published'])
                ->make(true);
        }

        return view('backend.layouts.learning.index');
    }

    public function create()
    {
        return view('backend.layouts.learning.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'category'     => 'required|in:lesson,core_theory,advanced_insight',
            'title'        => 'required|string|max:255',
            'subtitle'     => 'nullable|string|max:255',
            'slug'         => 'nullable|string|max:255|unique:learnings,slug',
            'read_time'    => 'nullable|string|max:255',
            'summary'      => 'nullable|string',
            'sort_order'   => 'nullable|integer|min:0',
            'status'       => 'required|in:active,coming_soon,inactive',
            'is_published' => 'required|boolean',
            'thumbnail'    => 'required|file|mimes:jpg,jpeg,png,webp,svg',
        ]);

        DB::beginTransaction();
        try {
            $data = [
                'category'     => $validated['category'],
                'title'        => $validated['title'],
                'subtitle'     => $validated['subtitle'],
                'read_time'    => $validated['read_time'],
                'summary'      => $validated['summary'],
                'sort_order'   => $validated['sort_order'] ?? null,
                'status'       => $validated['status'],
                'is_published' => $request->has('is_published') ? 1 : 0,
            ];

            if (!empty($validated['slug'])) {
                $slug = Str::slug($validated['slug']);
            } else {
                $slug = Str::slug($validated['title']);
            }

            $originalSlug = $slug;
            $counter = 1;
            while (Learning::where('slug', $slug)->exists()) {
                $slug = $originalSlug . '-' . $counter;
                $counter++;
            }
            $data['slug'] = $slug;

            if ($request->hasFile('thumbnail')) {
                $path = $request->file('thumbnail')->store('learnings/thumbnails', 'public');
                $data['thumnail_image_url'] = Storage::url($path);
            }

            $learning = Learning::create($data);

            if ($request->has('pages') && is_array($request->pages)) {
                $this->savePagesAndElements($learning, $request->pages, $request);
            }

            DB::commit();
            return redirect()->route('learning.index')->with('success', 'Learning created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Error: ' . $e->getMessage())->withInput();
        }
    }

    public function edit($id)
    {
        $learning = Learning::with(['pages.elements'])->findOrFail($id);
        return view('backend.layouts.learning.edit', compact('learning'));
    }

    public function update(Request $request, $id)
    {
        $learning = Learning::findOrFail($id);
        
        $validated = $request->validate([
            'category'     => 'required|in:lesson,core_theory,advanced_insight',
            'title'        => 'required|string|max:255',
            'subtitle'     => 'nullable|string|max:255',
            'slug'         => 'nullable|string|max:255|unique:learnings,slug,' . $learning->id,
            'read_time'    => 'nullable|string|max:255',
            'summary'      => 'nullable|string',
            'sort_order'   => 'nullable|integer|min:0',
            'status'       => 'required|in:active,coming_soon,inactive',
            'is_published' => 'required|boolean',
            'thumbnail'    => 'nullable|file|mimes:jpg,jpeg,png,webp,svg',
        ]);

        DB::beginTransaction();
        try {
            $data = [
                'category'     => $validated['category'],
                'title'        => $validated['title'],
                'subtitle'     => $validated['subtitle'],
                'read_time'    => $validated['read_time'],
                'summary'      => $validated['summary'],
                'sort_order'   => $validated['sort_order'] ?? $learning->sort_order,
                'status'       => $validated['status'],
                'is_published' => $request->has('is_published') ? 1 : 0,
            ];

            if (!empty($validated['slug'])) {
                $slug = Str::slug($validated['slug']);
            } else {
                $slug = Str::slug($validated['title']);
            }

            $originalSlug = $slug;
            $counter = 1;
            while (Learning::where('slug', $slug)->where('id', '!=', $learning->id)->exists()) {
                $slug = $originalSlug . '-' . $counter;
                $counter++;
            }
            $data['slug'] = $slug;

            if ($request->hasFile('thumbnail')) {
                if ($learning->thumnail_image_url) {
                    $oldPath = str_replace(url('/storage') . '/', '', $learning->thumnail_image_url);
                    if (Storage::disk('public')->exists($oldPath)) {
                        Storage::disk('public')->delete($oldPath);
                    }
                }
                $path = $request->file('thumbnail')->store('learnings/thumbnails', 'public');
                $data['thumnail_image_url'] = Storage::url($path);
            }

            $learning->update($data);

            if ($request->has('pages') && is_array($request->pages)) {
                // Delete existing pages and elements, recreate for simplicity (or update smartly)
                // For a dynamic builder, it's easier to recreate if there's no tracking of IDs
                // But if they provide IDs, we can update them. We will just delete and recreate to ensure clean sync.
                foreach ($learning->pages as $page) {
                    foreach ($page->elements as $element) {
                        if ($element->file_url) {
                            $path = str_replace(url('/storage') . '/', '', $element->file_url);
                            if (Storage::disk('public')->exists($path)) {
                                Storage::disk('public')->delete($path);
                            }
                        }
                    }
                    $page->delete(); // Cascades elements if DB allows, but we did it safely above
                }

                $this->savePagesAndElements($learning, $request->pages, $request);
            } else {
                // Remove all if empty
                foreach ($learning->pages as $page) {
                    foreach ($page->elements as $element) {
                        if ($element->file_url) {
                            $path = str_replace(url('/storage') . '/', '', $element->file_url);
                            if (Storage::disk('public')->exists($path)) {
                                Storage::disk('public')->delete($path);
                            }
                        }
                    }
                    $page->delete();
                }
            }

            DB::commit();
            return redirect()->route('learning.index')->with('success', 'Learning updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Error: ' . $e->getMessage())->withInput();
        }
    }

    public function destroy($id)
    {
        $learning = Learning::with('pages.elements')->findOrFail($id);

        if ($learning->thumnail_image_url) {
            $path = str_replace(url('/storage') . '/', '', $learning->thumnail_image_url);
            if (Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
            }
        }

        foreach ($learning->pages as $page) {
            foreach ($page->elements as $element) {
                if ($element->file_url) {
                    $path = str_replace(url('/storage') . '/', '', $element->file_url);
                    if (Storage::disk('public')->exists($path)) {
                        Storage::disk('public')->delete($path);
                    }
                }
            }
        }

        $learning->delete();

        if (request()->ajax()) {
            return response()->json([
                't-success' => true,
                'message' => 'Learning deleted successfully.'
            ]);
        }

        return redirect()->route('learning.index')->with('success', 'Learning deleted successfully.');
    }

    private function savePagesAndElements($learning, $pages, $request)
    {
        foreach ($pages as $pIndex => $pageData) {
            $page = LearningPage::create([
                'learning_id' => $learning->id,
                'page_number' => $pageData['page_number'] ?? ($pIndex + 1),
                'title'       => $pageData['title'] ?? null,
            ]);

            if (isset($pageData['elements']) && is_array($pageData['elements'])) {
                foreach ($pageData['elements'] as $eIndex => $elementData) {
                    $element = [
                        'learning_page_id' => $page->id,
                        'type'             => $elementData['type'],
                        'data'             => isset($elementData['data']) ? json_decode($elementData['data'], true) : null,
                        'sort_order'       => $eIndex,
                        'file_url'         => null,
                    ];

                    // Handle file uploads (image/audio)
                    if ($request->hasFile("pages.{$pIndex}.elements.{$eIndex}.file")) {
                        $file = $request->file("pages.{$pIndex}.elements.{$eIndex}.file");
                        $folder = in_array($element['type'], ['image', 'transparent_image']) ? 'images' : 'audio';
                        $path = $file->store("learnings/elements/{$folder}", 'public');
                        $element['file_url'] = Storage::url($path);
                    } elseif (isset($elementData['existing_file_url'])) {
                        // Preserve existing file when editing
                        $element['file_url'] = $elementData['existing_file_url'];
                    }

                    LearningPageElement::create($element);
                }
            }
        }
    }
}
