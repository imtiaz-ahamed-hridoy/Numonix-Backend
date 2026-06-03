<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Learning;
use App\Models\LearningUserProgress;
use App\Models\Quiz;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LearningController extends Controller
{
    use ApiResponse;

    /**
     * GET /api/v1/learnings
     * Public list: published learnings only
     */
    public function index(Request $request)
    {
        try {
            $query = Learning::query()
                ->where('is_published', true)
                ->whereIn('status', ['active', 'coming_soon'])
                ->orderBy('sort_order', 'ASC')
                ->orderBy('id', 'asc');

            if ($request->has('category')) {
                $query->where('category', $request->category);
            }

            $learnings = $query->get();

            return $this->success('Learnings fetched successfully.', [
                'learnings' => $learnings,
            ]);
        } catch (\Exception $e) {
            return $this->error('Learnings not found.', 404);
        }
    }

    /**
     * GET /api/v1/learnings/{id}
     * Public details: published learning only
     */
    public function show($id)
    {
        try {
            // Eager load pages and their elements
            $learning = Learning::with(['pages.elements', 'quizzes'])->findOrFail($id);
            if (!$learning->is_published || !in_array($learning->status, ['active', 'coming_soon'], true)) {
                return $this->error('Learning not available.', 404);
            }

            $quiz = $learning->quizzes->first();

            // Structure response for Flutter
            $data = [
                'id' => $learning->id,
                'category' => $learning->category,
                'title' => $learning->title,
                'subtitle' => $learning->subtitle,
                'read_time' => $learning->read_time,
                'summary' => $learning->summary,
                'thumbnail_image_url' => $learning->thumnail_image_url,
                'pages' => $learning->pages->map(function ($page) {
                    return [
                        'page_number' => $page->page_number,
                        'title' => $page->title,
                        'elements' => $page->elements->map(function ($element) {
                            return [
                                'type' => $element->type,
                                'data' => $element->data,
                                'file_url' => $element->file_url,
                            ];
                        })->toArray()
                    ];
                })->toArray(),
            ];

            return $this->success('Learning fetched successfully.', [
                'learning' => $data,
                'quiz'   => $quiz,
            ]);
        } catch (\Exception $e) {
            return $this->error('Learning not found.', 404);
        }
    }

    /**
     * GET /api/v1/learnings/summary/{id}
     */
    public function summary($id)
    {
        try {
            $learning = Learning::findOrFail($id);

            if (!$learning->is_published || !in_array($learning->status, ['active'], true)) {
                return $this->error('Learning not available.', 404);
            }

            return $this->success('Learning summary fetched successfully.', [
                'learning_id' => $learning->id,
                'summary' => $learning->summary,
            ]);
        } catch (\Exception $e) {
            return $this->error('Learning not found.', 404);
        }
    }

    /**
     * POST /api/v1/learnings/completed
     */
    public function complete(Request $request)
    {
        $validated = $request->validate([
            'learning_id' => 'required|exists:learnings,id',
        ]);

        try {
            /** @var \App\Models\User $user */
            $user = Auth::user();
            $learning = Learning::findOrFail($validated['learning_id']);

            $progress = LearningUserProgress::updateOrCreate(
                [
                    'user_id' => $user->id,
                    'learning_id' =>  $learning->id,
                ],
                [
                    'is_completed' => true,
                ]
            );

            // Send notification
            $user->notify(new \App\Notifications\AppNotification(
                'Learning Completed!',
                "You've finished: {$learning->title}",
                ['learning_id' => $learning->id],
                'learning_completed'
            ));

            // Fetch the next learning of the SAME category
            $nextLearning = Learning::query()
                ->where('is_published', true)
                ->where('category', $learning->category)
                ->whereIn('status', ['active', 'coming_soon'])
                ->where(function ($query) use ($learning) {
                    $query->where('sort_order', '>', $learning->sort_order)
                        ->orWhere(function ($query) use ($learning) {
                            $query->where('sort_order', $learning->sort_order)
                                ->where('id', '>', $learning->id);
                        });
                })
                ->orderBy('sort_order', 'ASC')
                ->orderBy('id', 'ASC')
                ->first();

            $quiz = Quiz::where('learning_id', $learning->id)->first();

            return $this->success('Progress updated.', [
                'progress'    => $progress,
                'next_learning' => $nextLearning,
                'quiz'        => $quiz,
            ]);
        } catch (\Exception $e) {
            return $this->error('Progress not updated.', 400);
        }
    }

    /**
     * POST /api/v1/learnings/next
     */
    public function nextLearning(Request $request)
    {
        $validated = $request->validate([
            'learning_id' => 'required|exists:learnings,id',
        ]);

        try {
            $learning = Learning::findOrFail($validated['learning_id']);

            if (!$learning->is_published || !in_array($learning->status, ['active', 'coming_soon'], true)) {
                return $this->error('Learning not available.', 404);
            }

            $nextLearnings = Learning::query()
                ->where('is_published', true)
                ->where('category', $learning->category)
                ->whereIn('status', ['active', 'coming_soon'])
                ->where(function ($query) use ($learning) {
                    $query->where('sort_order', '>', $learning->sort_order)
                        ->orWhere(function ($query) use ($learning) {
                            $query->where('sort_order', $learning->sort_order)
                                ->where('id', '>', $learning->id);
                        });
                })
                ->orderBy('sort_order', 'ASC')
                ->orderBy('id', 'ASC')
                ->limit(2)
                ->get();

            return $this->success('Next learnings loaded.', [
                'next_learning_1' => $nextLearnings->get(0) ?? null,
                'next_learning_2' => $nextLearnings->get(1) ?? null,
            ]);
        } catch (\Exception $e) {
            return $this->error('Next learning not found.', 404);
        }
    }

    /**
     * POST /api/v1/learnings/previous
     */
    public function previousLearning(Request $request)
    {
        $validated = $request->validate([
            'learning_id' => 'required|exists:learnings,id',
        ]);

        try {
            $learning = Learning::findOrFail($validated['learning_id']);

            if (!$learning->is_published || !in_array($learning->status, ['active', 'coming_soon'], true)) {
                return $this->error('Learning not available.', 404);
            }

            $previousLearnings = Learning::query()
                ->where('is_published', true)
                ->where('category', $learning->category)
                ->whereIn('status', ['active', 'coming_soon'])
                ->where(function ($query) use ($learning) {
                    $query->where('sort_order', '<', $learning->sort_order)
                        ->orWhere(function ($query) use ($learning) {
                            $query->where('sort_order', $learning->sort_order)
                                ->where('id', '<', $learning->id);
                        });
                })
                ->orderBy('sort_order', 'DESC')
                ->orderBy('id', 'DESC')
                ->limit(2)
                ->get();

            return $this->success('Previous learnings loaded.', [
                'previous_learning_1' => $previousLearnings->get(0) ?? null,
                'previous_learning_2' => $previousLearnings->get(1) ?? null,
            ]);
        } catch (\Exception $e) {
            return $this->error('Previous learning not found.', 404);
        }
    }
}
