<?php

namespace App\Http\Controllers\Web\Backend;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Learning;
use App\Models\LearningGroup;
use App\Models\LearningPage;
use App\Models\LearningPageElement;
use App\Models\User;
use App\Notifications\AppNotification;
use Illuminate\Support\Facades\Notification;
use App\Traits\ElementDataNormalizer;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;

class LearningController extends Controller
{
    use ElementDataNormalizer;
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
                    'is_premium',
                    'thumbnail_image_url',
                    'created_at'
                ])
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
                ->editColumn('is_premium', function (Learning $learning) {
                    return $learning->is_premium
                        ? "<span class='badge bg-danger'><i class='fa fa-lock'></i> Premium</span>"
                        : "<span class='badge bg-success'><i class='fa fa-unlock'></i> Tier 1</span>";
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
                ->rawColumns(['status', 'action', 'is_published', 'is_premium'])
                ->make(true);
        }

        return view('backend.layouts.learning.index');
    }

    public function create()
    {
        $learning = null;
        $elementTypes = LearningPageElement::TYPES;
        $groups = LearningGroup::orderBy('category')->orderBy('id')->get();

        return view('backend.layouts.learning.create', compact('learning', 'elementTypes', 'groups'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'category'     => 'required|in:lesson,core_theory,case_study,fnh_architecture,advanced_insight',
            'title'        => 'required|string|max:255',
            'subtitle'     => 'nullable|string|max:255',
            'slug'         => 'nullable|string|max:255|unique:learnings,slug',
            'read_time'    => 'nullable|string|max:255',
            'summary'      => 'nullable|string',
            'status'       => 'required|in:active,coming_soon,inactive',
            'is_published'          => 'nullable|boolean',
            'is_premium'            => 'nullable|boolean',
            'guest_access_override' => 'nullable|in:null,true,false',
            'group_id'     => 'nullable|integer|exists:learning_groups,id',
            'thumbnail'    => 'nullable|file|mimes:jpg,jpeg,png,webp,svg|max:10240',
            'pages'        => 'nullable|array',
        ]);

        // Validate: group_id is required for case_study / fnh_architecture
        $request->validate([
            'category' => [
                function (string $attribute, mixed $value, $fail) use ($request) {
                    if (in_array($value, ['case_study', 'fnh_architecture'], true) && !$request->filled('group_id')) {
                        $fail('A group is required for ' . str_replace('_', ' ', $value) . ' learnings.');
                    }
                },
            ],
        ]);

        DB::beginTransaction();
        try {
            $data = [
                'category'     => $validated['category'],
                'title'        => $validated['title'],
                'subtitle'     => $validated['subtitle'] ?? null,
                'read_time'    => $validated['read_time'] ?? null,
                'summary'      => $validated['summary'] ?? null,
                'status'       => $validated['status'],
                'is_published' => $request->boolean('is_published'),
            ];
            
            $this->applyGuestAccessOverride($validated['guest_access_override'] ?? 'null', $data, $request);
            $data['group_id'] = $validated['group_id'] ?? null;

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

            if ($learning->is_published) {
                $users = User::where('status', 'active')->get();
                Notification::send($users, new AppNotification(
                    'New Lesson Available!',
                    "A new lesson '{$learning->title}' has been added.",
                    ['learning_id' => $learning->id],
                    'new_learning'
                ));
            }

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
        $groups = LearningGroup::orderBy('category')->orderBy('id')->get();

        return view('backend.layouts.learning.edit', compact('learning', 'elementTypes', 'groups'));
    }

    public function show($id)
    {
        return redirect()->route('learning.edit', $id);
    }

    public function update(Request $request, $id)
    {
        $learning = Learning::findOrFail($id);
        $wasPublished = $learning->is_published;

        $validated = $request->validate([
            'category'     => 'required|in:lesson,core_theory,case_study,fnh_architecture,advanced_insight',
            'title'        => 'required|string|max:255',
            'subtitle'     => 'nullable|string|max:255',
            'slug'         => 'nullable|string|max:255|unique:learnings,slug,' . $learning->id,
            'read_time'    => 'nullable|string|max:255',
            'summary'      => 'nullable|string',
            'status'       => 'required|in:active,coming_soon,inactive',
            'is_published'          => 'nullable|boolean',
            'is_premium'            => 'nullable|boolean',
            'guest_access_override' => 'nullable|in:null,true,false',
            'group_id'     => 'nullable|integer|exists:learning_groups,id',
            'thumbnail'    => 'nullable|file|mimes:jpg,jpeg,png,webp,svg|max:10240',
            'pages'        => 'nullable|array',
        ]);

        // Validate: group_id is required for case_study / fnh_architecture
        $request->validate([
            'category' => [
                function (string $attribute, mixed $value, $fail) use ($request) {
                    if (in_array($value, ['case_study', 'fnh_architecture'], true) && !$request->filled('group_id')) {
                        $fail('A group is required for ' . str_replace('_', ' ', $value) . ' learnings.');
                    }
                },
            ],
        ]);

        DB::beginTransaction();
        try {
            $data = [
                'category'     => $validated['category'],
                'title'        => $validated['title'],
                'subtitle'     => $validated['subtitle'] ?? null,
                'read_time'    => $validated['read_time'] ?? null,
                'summary'      => $validated['summary'] ?? null,
                'status'       => $validated['status'],
                'is_published' => $request->boolean('is_published'),
                'group_id'     => $validated['group_id'] ?? $learning->group_id,
            ];
            
            $this->applyGuestAccessOverride($validated['guest_access_override'] ?? 'null', $data, $request);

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

            if (!$wasPublished && $learning->is_published) {
                $users = User::where('status', 'active')->get();
                Notification::send($users, new AppNotification(
                    'New Lesson Available!',
                    "A new lesson '{$learning->title}' has been published.",
                    ['learning_id' => $learning->id],
                    'new_learning'
                ));
            }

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

    /**
     * Apply the guest_access_override three-state logic to the data array.
     *
     * Syncing is_guest_accessible with is_premium, matching the
     * GuestAccessController::toggleItem() logic.
     *
     * @param  string   $guestOverride  The override value ('null', 'true', 'false')
     * @param  array    $data           The data array to modify (by reference)
     * @param  Request  $request        The current request (for is_premium fallback)
     */
    private function applyGuestAccessOverride(string $guestOverride, array &$data, Request $request): void
    {
        if ($guestOverride === 'true') {
            $data['is_guest_accessible'] = true;
            $data['is_premium'] = false;
        } elseif ($guestOverride === 'false') {
            $data['is_guest_accessible'] = false;
            $data['is_premium'] = true;
        } else {
            $data['is_guest_accessible'] = null;
            $data['is_premium'] = $request->has('is_premium') ? $request->boolean('is_premium') : null;
        }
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

                    // Hard-block: FNH types only for FNH/Case Study categories, standard types only for standard categories
                    // Standard types in FNH_SHARED_STANDARD_TYPES are allowed in both.
                    $isFnhCategory = in_array($learning->category, LearningPageElement::FNH_CATEGORIES, true);
                    $isFnhType = in_array($elementData['type'], LearningPageElement::FNH_CASE_STUDY_TYPES, true);
                    $isSharedStandard = in_array($elementData['type'], LearningPageElement::FNH_SHARED_STANDARD_TYPES, true);
                    
                    if ($learning->category === 'case_study' && $elementData['type'] === 'audio') {
                        $isSharedStandard = true;
                    }

                    if ($isFnhCategory && !$isFnhType && !$isSharedStandard) {
                        continue; // Skip non-shared standard types in FNH categories
                    }
                    if (!$isFnhCategory && $isFnhType) {
                        continue; // Skip FNH types in standard categories
                    }

                    $fileUrl = $elementData['existing_file_url'] ?? null;

                    if ($request->hasFile("pages.{$pIndex}.elements.{$eIndex}.file")) {
                        $file = $request->file("pages.{$pIndex}.elements.{$eIndex}.file");
                        $folder = $elementData['type'] === 'audio' ? 'audio' : 'images';
                        $fileUrl = $this->storePublicFile($file, "learnings/elements/{$folder}");
                    }

                    $element = [
                        'learning_page_id' => $page->id,
                        'type'             => $elementData['type'],
                        'data'             => $this->normalizeElementData($elementData['type'], $elementData['data'] ?? []),
                        'file_url'         => $fileUrl,
                    ];

                    LearningPageElement::create($element);
                }
            }
        }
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
}
