<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Learning;
use App\Models\LearningUserProgress;
use App\Models\Quiz;
use App\Traits\ApiResponse;
use App\Traits\BuildsTabs;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LearningController extends Controller
{
    use ApiResponse, BuildsTabs;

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
                $request->validate([
                    'category' => 'nullable|in:lesson,core_theory,advanced_insight',
                ]);

                $query->where('category', $request->category);
            }

            $learnings = $query->get()->map(fn(Learning $learning) => $this->learningListPayload($learning));

            return $this->success('Learnings fetched successfully.', [
                'categories' => $this->categoryMeta(),
                'learnings' => $learnings,
            ]);
        } catch (\Exception $e) {
            return $this->error('Learnings not found.', 404);
        }
    }

    public function lessons()
    {
        return $this->fetchByCategory('lesson');
    }

    public function coreTheory()
    {
        return $this->fetchByCategory('core_theory');
    }

    public function advancedInsights()
    {
        return $this->fetchByCategory('advanced_insight');
    }

    private function fetchByCategory($category)
    {
        try {
            $learnings = Learning::query()
                ->where('is_published', true)
                ->where('category', $category)
                ->whereIn('status', ['active', 'coming_soon'])
                ->orderBy('sort_order', 'ASC')
                ->orderBy('id', 'asc')
                ->get()
                ->map(fn (Learning $learning) => $this->learningListPayload($learning));

            return $this->success('Learnings fetched successfully.', [
                'category_info' => $this->categoryMeta()[$category] ?? null,
                'learnings'     => $learnings,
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

            $data = $this->learningDetailPayload($learning);

            return $this->success('Learning fetched successfully.', [
                'learning' => $data,
                'quiz'   => $quiz ? [
                    'id' => $quiz->id,
                    'status' => $quiz->status,
                    'questions_count' => $quiz->questions()->count(),
                ] : null,
            ]);
        } catch (\Exception $e) {
            return $this->error('Learning not found.', 404);
        }
    }

    /**
     * GET /api/v1/learnings/summary/{id}
     *
     * Returns structured key takeaways matching the Flutter "Lesson Summary" screen.
     * Admin enters one takeaway per line in the summary textarea.
     */
    public function summary($id)
    {
        try {
            $learning = Learning::findOrFail($id);

            if (!$learning->is_published || !in_array($learning->status, ['active'], true)) {
                return $this->error('Learning not available.', 404);
            }

            // Parse pipe-separated text into numbered key takeaways
            // Supports both | (new format) and newlines (legacy) for backward compatibility
            $keyTakeaways = [];
            if ($learning->summary) {
                $raw = $learning->summary;
                $lines = str_contains($raw, '|')
                    ? explode('|', $raw)
                    : preg_split('/\r\n|\r|\n/', $raw);

                $lines = array_filter(array_map('trim', $lines), fn ($line) => $line !== '');

                $number = 1;
                foreach ($lines as $line) {
                    $keyTakeaways[] = [
                        'number' => $number,
                        'text'   => $line,
                    ];
                    $number++;
                }
            }

            // Determine title based on category
            $categoryTitles = [
                'lesson'           => 'Lesson Summary',
                'core_theory'      => 'Core Theory Summary',
                'advanced_insight' => 'Advanced Insight Summary',
            ];

            return $this->success('Learning summary fetched successfully.', [
                'learning_id'    => $learning->id,
                'title'          => $categoryTitles[$learning->category] ?? 'Summary',
                'learning_title' => $learning->title,
                'section_label'  => 'KEY TAKEAWAYS',
                'key_takeaways'  => $keyTakeaways,
                'summary'        => $learning->summary, // raw text for backward compatibility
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
                'next_learning' => $nextLearning ? $this->learningListPayload($nextLearning) : null,
                'quiz'        => $quiz ? [
                    'id' => $quiz->id,
                    'learning_id' => $quiz->learning_id,
                    'status' => $quiz->status,
                ] : null,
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
                'next_learning_1' => $nextLearnings->get(0) ? $this->learningListPayload($nextLearnings->get(0)) : null,
                'next_learning_2' => $nextLearnings->get(1) ? $this->learningListPayload($nextLearnings->get(1)) : null,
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
                'previous_learning_1' => $previousLearnings->get(0) ? $this->learningListPayload($previousLearnings->get(0)) : null,
                'previous_learning_2' => $previousLearnings->get(1) ? $this->learningListPayload($previousLearnings->get(1)) : null,
            ]);
        } catch (\Exception $e) {
            return $this->error('Previous learning not found.', 404);
        }
    }

    private function learningListPayload(Learning $learning): array
    {
        $isSubscribed = auth('sanctum')->check() ? auth('sanctum')->user()->hasActiveSubscription() : false;
        $isPremium = (bool) $learning->is_premium;

        $isLocked = false;
        $lockReason = null;

        if ($learning->status === 'coming_soon') {
            $isLocked = true;
            $lockReason = 'upcoming';
        } elseif ($isPremium && !$isSubscribed) {
            $isLocked = true;
            $lockReason = 'subscription_required';
        }

        // Check completion status for the authenticated user
        $isCompleted = false;
        $completedAt = null;

        if (auth('sanctum')->check()) {
            $progress = LearningUserProgress::where('user_id', auth('sanctum')->id())
                ->where('learning_id', $learning->id)
                ->first();

            if ($progress && $progress->is_completed) {
                $isCompleted = true;
                $completedAt = $progress->updated_at?->toIso8601String();
            }
        }

        return [
            'id' => $learning->id,
            'category' => $learning->category,
            'category_label' => $this->categoryMeta()[$learning->category]['label'] ?? $learning->category,
            'title' => $learning->title,
            'subtitle' => $learning->subtitle,
            'slug' => $learning->slug,
            'summary' => $learning->summary,
            'read_time' => $learning->read_time,
            'thumbnail_image_url' => $learning->thumbnail_image_url,
            'status' => $learning->status,
            'is_premium' => $isPremium,
            'is_locked' => $isLocked,
            'lock_reason' => $lockReason,
            'is_completed' => $isCompleted,
            'completed_at' => $completedAt,
            'sort_order' => $learning->sort_order,
            'accent_color' => $this->categoryMeta()[$learning->category]['accent_color'] ?? '#0B4F86',
        ];
    }

    private function learningDetailPayload(Learning $learning): array
    {
        // Build page tabs for top-level navigation (page id + title)
        $pageTabs = $learning->pages->values()->map(function ($page) {
            return [
                'id'    => $page->id,
                'title' => $page->title,
            ];
        })->all();

        return array_merge($this->learningListPayload($learning), [
            'pages_count' => $learning->pages->count(),
            'tabs'        => $pageTabs,
            'pages' => $learning->pages->values()->map(function ($page) {
                $elements = $page->elements->values()->map(function ($element) {
                    $data = $element->data ?? new \stdClass();
                    if ($element->type === 'glossary_list' && is_array($data) && isset($data['items'])) {
                        $data['items'] = array_map(function ($item) {
                            $title = $item['title'] ?? $item['term'] ?? '';
                            $body  = $item['body']  ?? $item['definition'] ?? '';
                            return [
                                'title'      => $title,
                                'body'       => $body,
                                'term'       => $title,
                                'definition' => $body,
                            ];
                        }, $data['items']);
                    }
                    return [
                        'id' => $element->id,
                        'type' => $element->type,
                        'data' => $data,
                        'file_url' => $element->file_url,
                        'sort_order' => $element->sort_order,
                    ];
                })->all();

                $tabs = $this->buildTabsForCollection($elements, 'tabs', 'elements');
                $hasTabs = !is_null($tabs);

                $cleanElements = $hasTabs
                    ? collect($elements)->filter(fn($e) => $e['type'] !== 'tabs')->values()->all()
                    : $elements;

                return [
                    'id' => $page->id,
                    'page_number' => $page->page_number,
                    'title' => $page->title,
                    'elements' => $cleanElements,
                    'tabs' => $tabs,
                    'has_tabs' => $hasTabs,
                ];
            })->all(),
        ]);
    }

    private function categoryMeta(): array
    {
        return [
            'lesson' => [
                'label' => 'Lessons',
                'subtitle' => 'Step-by-step through Functional Numeric Harmony',
                'accent_color' => '#2457E6',
            ],
            'core_theory' => [
                'label' => 'Core Theory',
                'subtitle' => 'The foundations of Functional Numeric Harmony',
                'accent_color' => '#0877B8',
            ],
            'advanced_insight' => [
                'label' => 'Advanced Insights',
                'subtitle' => 'Deeper explorations of FNH beyond the lessons',
                'accent_color' => '#C40E46',
            ],
        ];
    }
}
