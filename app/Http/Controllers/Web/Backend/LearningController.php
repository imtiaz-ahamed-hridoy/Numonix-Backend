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
                    'thumbnail_image_url',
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
        $learning = null;
        $elementTypes = LearningPageElement::TYPES;

        return view('backend.layouts.learning.create', compact('learning', 'elementTypes'));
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
            'thumbnail'    => 'nullable|file|mimes:jpg,jpeg,png,webp,svg|max:10240',
            'pages'        => 'nullable|array',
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
                $data['thumbnail_image_url'] = $this->storePublicFile($request->file('thumbnail'), 'learnings/thumbnails');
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
        $elementTypes = LearningPageElement::TYPES;

        return view('backend.layouts.learning.edit', compact('learning', 'elementTypes'));
    }

    public function show($id)
    {
        return redirect()->route('learning.edit', $id);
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
            'thumbnail'    => 'nullable|file|mimes:jpg,jpeg,png,webp,svg|max:10240',
            'pages'        => 'nullable|array',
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
                $this->deletePublicFile($learning->getRawOriginal('thumbnail_image_url'));
                $data['thumbnail_image_url'] = $this->storePublicFile($request->file('thumbnail'), 'learnings/thumbnails');
            }

            $learning->update($data);

            if ($request->has('pages') && is_array($request->pages)) {
                $retainedFileUrls = $this->collectRetainedFileUrls($request->pages, $request);

                foreach ($learning->pages as $page) {
                    foreach ($page->elements as $element) {
                        $oldFileUrl = $element->getRawOriginal('file_url');

                        if ($oldFileUrl && !in_array($oldFileUrl, $retainedFileUrls, true)) {
                            $this->deletePublicFile($oldFileUrl);
                        }
                    }
                    $page->delete();
                }

                $this->savePagesAndElements($learning, $request->pages, $request);
            } else {
                // Remove all if empty
                foreach ($learning->pages as $page) {
                    foreach ($page->elements as $element) {
                        $this->deletePublicFile($element->getRawOriginal('file_url'));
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

        $this->deletePublicFile($learning->getRawOriginal('thumbnail_image_url'));

        foreach ($learning->pages as $page) {
            foreach ($page->elements as $element) {
                $this->deletePublicFile($element->getRawOriginal('file_url'));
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

    private function savePagesAndElements(Learning $learning, array $pages, Request $request): void
    {
        $pageOrder = 1;

        foreach ($pages as $pIndex => $pageData) {
            if (empty($pageData['elements']) && empty($pageData['title'])) {
                continue;
            }

            $page = LearningPage::create([
                'learning_id' => $learning->id,
                'page_number' => $pageOrder++,
                'title'       => $pageData['title'] ?? null,
            ]);

            if (isset($pageData['elements']) && is_array($pageData['elements'])) {
                $elementOrder = 1;

                foreach ($pageData['elements'] as $eIndex => $elementData) {
                    if (empty($elementData['type']) || !in_array($elementData['type'], LearningPageElement::TYPES, true)) {
                        continue;
                    }

                    $fileUrl = $elementData['existing_file_url'] ?? null;

                    if ($request->hasFile("pages.{$pIndex}.elements.{$eIndex}.file")) {
                        $file = $request->file("pages.{$pIndex}.elements.{$eIndex}.file");
                        $folder = in_array($elementData['type'], ['audio', 'cycle_player'], true) ? 'audio' : 'images';
                        $fileUrl = $this->storePublicFile($file, "learnings/elements/{$folder}");
                    }

                    $element = [
                        'learning_page_id' => $page->id,
                        'type'             => $elementData['type'],
                        'data'             => $this->normalizeElementData($elementData['type'], $elementData['data'] ?? []),
                        'sort_order'       => $elementOrder++,
                        'file_url'         => $fileUrl,
                    ];

                    LearningPageElement::create($element);
                }
            }
        }
    }

    private function normalizeElementData(string $type, array|string|null $data): array
    {
        $data = is_array($data) ? $data : ['text' => $data];
        $clean = [];

        foreach ($data as $key => $value) {
            if (is_string($value)) {
                $value = trim($value);
            }

            if ($value !== null && $value !== '') {
                $clean[$key] = $value;
            }
        }

        if (isset($clean['items_text'])) {
            $clean['items'] = $this->linesToArray($clean['items_text']);
            unset($clean['items_text']);
        }

        if (isset($clean['headers_text'])) {
            $clean['headers'] = $this->splitRow($clean['headers_text']);
            unset($clean['headers_text']);
        }

        if (isset($clean['rows_text'])) {
            $clean['rows'] = collect(preg_split('/\r\n|\r|\n/', $clean['rows_text']))
                ->map(fn ($row) => $this->splitRow($row))
                ->filter(fn ($row) => count(array_filter($row, fn ($cell) => $cell !== '')) > 0)
                ->values()
                ->all();
            unset($clean['rows_text']);
        }

        if ($type === 'checklist' && isset($clean['items'])) {
            $clean['items'] = collect($clean['items'])
                ->map(fn ($item) => ['text' => $item, 'checked' => false])
                ->values()
                ->all();
        }

        return $clean;
    }

    private function linesToArray(string $value): array
    {
        return collect(preg_split('/\r\n|\r|\n/', $value))
            ->map(fn ($item) => trim($item))
            ->filter()
            ->values()
            ->all();
    }

    private function splitRow(string $value): array
    {
        return collect(explode('|', $value))
            ->map(fn ($item) => trim($item))
            ->values()
            ->all();
    }

    private function storePublicFile($file, string $directory): string
    {
        return Storage::url($file->store($directory, 'public'));
    }

    private function collectRetainedFileUrls(array $pages, Request $request): array
    {
        $urls = [];

        foreach ($pages as $pIndex => $pageData) {
            foreach (($pageData['elements'] ?? []) as $eIndex => $elementData) {
                if (empty($elementData['existing_file_url'])) {
                    continue;
                }

                if ($request->hasFile("pages.{$pIndex}.elements.{$eIndex}.file")) {
                    continue;
                }

                $urls[] = $elementData['existing_file_url'];
            }
        }

        return array_values(array_unique($urls));
    }

    private function deletePublicFile(?string $url): void
    {
        if (!$url) {
            return;
        }

        $path = Str::after($url, '/storage/');

        if ($path === $url) {
            $path = ltrim(Str::after($url, 'storage/'), '/');
        }

        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
