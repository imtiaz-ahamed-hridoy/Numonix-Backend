<?php

namespace App\Http\Controllers\Web\Backend\Lesson;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Lesson;
use App\Models\LessonContent;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;

class LessonController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {

            // Align with lessons migration columns
            $data = Lesson::query()
                ->select([
                    'id',
                    'title',
                    'slug',
                    'summary',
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



                // Summary (replaces your non-existing "description")
                ->editColumn('summary', function (Lesson $lesson) {
                    return $lesson->summary ? Str::limit($lesson->summary, 80) : '-';
                })

                // Published Badge
                ->editColumn('is_published', function (Lesson $lesson) {
                    return $lesson->is_published
                        ? "<span class='badge bg-success'>Yes</span>"
                        : "<span class='badge bg-secondary'>No</span>";
                })

                // Status Badge (active | coming_soon | inactive)
                ->editColumn('status', function (Lesson $lesson) {
                    return match ($lesson->status) {
                        'active'      => "<span class='badge bg-success'>Active</span>",
                        'coming_soon' => "<span class='badge bg-warning'>Coming Soon</span>",
                        default       => "<span class='badge bg-danger'>Inactive</span>",
                    };
                })

                // Actions (Edit/Delete) - keep your button UI
                ->addColumn('action', function (Lesson $lesson) {
                    // If you use Route::resource('lesson', ...), this is correct:
                    $editUrl = route('lesson.edit', $lesson->id);

                    $buttons = '<div class="btn-group btn-group-sm" role="group" aria-label="Actions">';
                    $buttons .= '<a href="' . $editUrl . '" class="btn btn-primary fs-14 text-white" title="Edit">
                                    <i class="fe fe-edit"></i>
                                 </a>';
                    $buttons .= '<a href="#" onclick="showDeleteConfirm(' . $lesson->id . ')" class="btn btn-danger fs-14 text-white" title="Delete">
                                    <i class="fe fe-trash"></i>
                                 </a>';
                    $buttons .= '</div>';

                    return $buttons;
                })

                // Allow HTML in these columns
                ->rawColumns(['status', 'action', 'is_published'])
                ->make(true);
        }

        return view('backend.layouts.lesson.index');
    }

    public function create()
    {
        return view('backend.layouts.lesson.create');
    }

    public function store(Request $request)
    {

        $validated = $request->validate([
            'title'        => 'required|string|max:255',
            'slug'         => 'nullable|string|max:255|unique:lessons,slug',
            'summary'      => 'required|string',
            'sort_order'   => 'nullable|integer|min:0',
            'status'       => 'required|in:active,coming_soon,inactive',
            'is_published' => 'required|boolean',

            'thumbnail'    => 'required|file|mimes:jpg,jpeg,png,webp,svg',
        ]);

        $data = [
            'title'        => $validated['title'],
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

        while (Lesson::where('slug', $slug)->exists()) {
            $slug = $originalSlug . '-' . $counter;
            $counter++;
        }

        $data['slug'] = $slug;

        if ($request->hasFile('thumbnail')) {
            $path = $request->file('thumbnail')->store('lessons/thumbnails', 'public');
            $data['thumnail_image_url'] = Storage::url($path);
        }

        $lesson = Lesson::create($data);

        if ($request->has('contents')) {
            foreach ($request->contents as $index => $contentData) {
                $pointData = [
                    'lesson_id' => $lesson->id,
                    'content'   => $contentData['text'] ?? null,
                    'sort_order' => $index,
                ];

                if ($request->hasFile("contents.$index.image")) {
                    $path = $request->file("contents.$index.image")->store('lessons/contents/images', 'public');
                    $pointData['image_url'] = Storage::url($path);
                }

                if ($request->hasFile("contents.$index.audio")) {
                    $path = $request->file("contents.$index.audio")->store('lessons/contents/audios', 'public');
                    $pointData['audio_url'] = Storage::url($path);
                }

                LessonContent::create($pointData);
            }
        }

        return redirect()
            ->route('lesson.index')
            ->with('success', 'Lesson created successfully.');
    }

    public function edit($id)
    {
        $lesson = Lesson::with('contents')->findOrFail($id);
        return view('backend.layouts.lesson.edit', compact('lesson'));
    }

    public function update(Request $request, $id)
    {
        $lesson = Lesson::findOrFail($id);
        $validated = $request->validate([
            'title'        => 'nullable|string|max:255',
            'slug'         => 'nullable|string|max:255|unique:lessons,slug,' . $lesson->id,
            'summary'      => 'nullable|string',
            'sort_order'   => 'nullable|integer|min:0',
            'status'       => 'nullable|in:active,coming_soon,inactive',
            'is_published' => 'nullable|boolean',

            'thumbnail'    => 'nullable|file|mimes:jpg,jpeg,png,webp,svg',
        ]);

        $data = [
            'title'        => $validated['title'] ?? $lesson->title,
            'summary'      => $validated['summary'] ?? $lesson->summary,
            'sort_order'   => $validated['sort_order'] ?? $lesson->sort_order,
            'status'       => $validated['status'] ?? $lesson->status,
            'is_published' => $request->has('is_published') ? 1 : 0,
        ];

        if (!empty($validated['slug'])) {
            $slug = Str::slug($validated['slug']);
        } else {
            $slug = Str::slug($validated['title']);
        }

        $originalSlug = $slug;
        $counter = 1;

        while (Lesson::where('slug', $slug)->where('id', '!=', $lesson->id)->exists()) {
            $slug = $originalSlug . '-' . $counter;
            $counter++;
        }

        $data['slug'] = $slug;

        if ($request->hasFile('thumbnail')) {
            // Delete old thumbnail if exists
            if ($lesson->thumnail_image_url) {
                $oldPath = str_replace(url('/storage') . '/', '', $lesson->thumnail_image_url);
                if (Storage::disk('public')->exists($oldPath)) {
                    Storage::disk('public')->delete($oldPath);
                }
            }

            $path = $request->file('thumbnail')->store('lessons/thumbnails', 'public');
            $data['thumnail_image_url'] = Storage::url($path);
        }

        $lesson->update($data);

        // Handle dynamic points
        $existingContentIds = $lesson->contents->pluck('id')->toArray();
        $newContentIds = [];
        $contents = $request->get('contents', []);

        foreach ($contents as $index => $contentData) {
            $pointData = [
                'lesson_id' => $lesson->id,
                'content'   => $contentData['text'] ?? null,
                'sort_order' => $index,
            ];

            $contentId = $contentData['id'] ?? null;

            if ($contentId) {
                $point = LessonContent::find($contentId);
                if ($point) {
                    $newContentIds[] = $contentId;

                    if ($request->hasFile("contents.$index.image")) {
                        if ($point->image_url) {
                            $oldPath = str_replace(url('/storage') . '/', '', $point->image_url);
                            if (Storage::disk('public')->exists($oldPath)) {
                                Storage::disk('public')->delete($oldPath);
                            }
                        }
                        $path = $request->file("contents.$index.image")->store('lessons/contents/images', 'public');
                        $pointData['image_url'] = Storage::url($path);
                    }

                    if ($request->hasFile("contents.$index.audio")) {
                        if ($point->audio_url) {
                            $oldPath = str_replace(url('/storage') . '/', '', $point->audio_url);
                            if (Storage::disk('public')->exists($oldPath)) {
                                Storage::disk('public')->delete($oldPath);
                            }
                        }
                        $path = $request->file("contents.$index.audio")->store('lessons/contents/audios', 'public');
                        $pointData['audio_url'] = Storage::url($path);
                    }

                    $point->update($pointData);
                }
            } else {
                // New point
                if ($request->hasFile("contents.$index.image")) {
                    $path = $request->file("contents.$index.image")->store('lessons/contents/images', 'public');
                    $pointData['image_url'] = Storage::url($path);
                }

                if ($request->hasFile("contents.$index.audio")) {
                    $path = $request->file("contents.$index.audio")->store('lessons/contents/audios', 'public');
                    $pointData['audio_url'] = Storage::url($path);
                }

                $newPoint = LessonContent::create($pointData);
                $newContentIds[] = $newPoint->id;
            }
        }

        // Delete points that were removed
        $toDelete = array_diff($existingContentIds, $newContentIds);
        foreach ($toDelete as $idToDelete) {
            $point = LessonContent::find($idToDelete);
            if ($point) {
                if ($point->image_url) {
                    $path = str_replace(url('/storage') . '/', '', $point->image_url);
                    if (Storage::disk('public')->exists($path)) {
                        Storage::disk('public')->delete($path);
                    }
                }
                if ($point->audio_url) {
                    $path = str_replace(url('/storage') . '/', '', $point->audio_url);
                    if (Storage::disk('public')->exists($path)) {
                        Storage::disk('public')->delete($path);
                    }
                }
                $point->delete();
            }
        }

        return redirect()
            ->route('lesson.index')
            ->with('success', 'Lesson updated successfully.');
    }

    public function destroy($id)
    {
        $lesson = Lesson::with('contents')->findOrFail($id);

        // Delete thumbnail
        if ($lesson->thumnail_image_url) {
            $path = str_replace(url('/storage') . '/', '', $lesson->thumnail_image_url);
            if (Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
            }
        }

        // Delete content media
        foreach ($lesson->contents as $point) {
            if ($point->image_url) {
                $path = str_replace(url('/storage') . '/', '', $point->image_url);
                if (Storage::disk('public')->exists($path)) {
                    Storage::disk('public')->delete($path);
                }
            }
            if ($point->audio_url) {
                $path = str_replace(url('/storage') . '/', '', $point->audio_url);
                if (Storage::disk('public')->exists($path)) {
                    Storage::disk('public')->delete($path);
                }
            }
        }

        $lesson->delete();

        if (request()->ajax()) {
            return response()->json([
                't-success' => true,
                'message' => 'Lesson deleted successfully.'
            ]);
        }

        return redirect()
            ->route('lesson.index')
            ->with('success', 'Lesson deleted successfully.');
    }
}
