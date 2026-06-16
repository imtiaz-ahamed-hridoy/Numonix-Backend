<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Learning;
use App\Models\LearningUserProgress;
use App\Models\Quiz;
use App\Services\ContentAccessConfig;
use App\Traits\ApiResponse;
use App\Traits\BuildsTabs;
use Illuminate\Http\Request;

class LearningController extends Controller
{
    use ApiResponse, BuildsTabs;

    /**
     * GET /api/v1/learnings
     * Works for both guests (no token) and authenticated users.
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
                    'category' => 'nullable|in:lesson,core_theory,advanced_insight,case_study,fnh_architecture',
                ]);

                $query->where('category', $request->category);
            }

            $learnings = $query->get();
            $user = auth('sanctum')->user();

            // Build position counters per category for free-tier gating
            $categoryPositions = [];
            $result = $learnings->map(function (Learning $learning) use ($user, &$categoryPositions) {
                $cat = $learning->category;
                $categoryPositions[$cat] = ($categoryPositions[$cat] ?? 0) + 1;
                $position = $categoryPositions[$cat];

                return $this->learningListPayload($learning, $user, $position);
            });

            return $this->success('Learnings fetched successfully.', [
                'categories' => $this->categoryMeta(),
                'learnings' => $result,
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

    public function caseStudies()
    {
        return $this->fetchByCategory('case_study');
    }

    public function fnhArchitecture()
    {
        return $this->fetchByCategory('fnh_architecture');
    }

    private function fetchByCategory($category)
    {
        try {
            $user = auth('sanctum')->user();

            // Advanced Insights: hide entire listing for free users
            if ($category === 'advanced_insight') {
                $tier = ContentAccessConfig::resolveUserTier($user);
                if ($tier === 'free') {
                    return $this->success('Learnings fetched successfully.', [
                        'category_info' => $this->categoryMeta()[$category] ?? null,
                        'is_hidden'     => true,
                        'learnings'     => [],
                        'message'       => 'Subscribe to unlock Advanced Insights.',
                    ]);
                }
            }

            $learnings = Learning::query()
                ->where('is_published', true)
                ->where('category', $category)
                ->whereIn('status', ['active', 'coming_soon'])
                ->orderBy('sort_order', 'ASC')
                ->orderBy('id', 'asc')
                ->get();

            $position = 0;
            $result = $learnings->map(function (Learning $learning) use ($user, &$position) {
                $position++;
                return $this->learningListPayload($learning, $user, $position);
            });

            return $this->success('Learnings fetched successfully.', [
                'category_info' => $this->categoryMeta()[$category] ?? null,
                'is_hidden'     => false,
                'learnings'     => $result,
            ]);
        } catch (\Exception $e) {
            return $this->error('Learnings not found.', 404);
        }
    }

    /**
     * GET /api/v1/learnings/show/{id}
     * Works for guests and authenticated users. Returns content gating info.
     */
    public function show($id)
    {
        try {
            $learning = Learning::with(['pages.elements', 'quizzes'])->findOrFail($id);
            if (!$learning->is_published || !in_array($learning->status, ['active', 'coming_soon'], true)) {
                return $this->error('Learning not available.', 404);
            }

            $user = auth('sanctum')->user();

            // Determine position within category for gating
            $position = $this->getPositionInCategory($learning);
            $access = ContentAccessConfig::isLearningAccessible($learning, $user, $position);

            // If locked, return listing info but not full content
            if ($access['is_locked']) {
                return $this->error('This content requires a subscription to access.', 403, [
                    'lock_reason' => $access['lock_reason'],
                ]);
            }

            $quiz = $learning->quizzes->first();

            $data = $this->learningDetailPayload($learning, $user);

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
     */
    public function summary($id)
    {
        try {
            $learning = Learning::findOrFail($id);

            if (!$learning->is_published || !in_array($learning->status, ['active'], true)) {
                return $this->error('Learning not available.', 404);
            }

            $user = auth('sanctum')->user();

            // Check access
            $position = $this->getPositionInCategory($learning);
            $access = ContentAccessConfig::isLearningAccessible($learning, $user, $position);

            if ($access['is_locked']) {
                return $this->error('This content requires a subscription to access.', 403, [
                    'lock_reason' => $access['lock_reason'],
                ]);
            }

            // Parse pipe-separated text into numbered key takeaways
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

            $categoryTitles = [
                'lesson'           => 'Lesson Summary',
                'core_theory'      => 'Core Theory Summary',
                'advanced_insight' => 'Advanced Insight Summary',
                'case_study'       => 'Case Study Summary',
                'fnh_architecture' => 'FNH Architecture Summary',
            ];

            return $this->success('Learning summary fetched successfully.', [
                'learning_id'    => $learning->id,
                'title'          => $categoryTitles[$learning->category] ?? 'Summary',
                'learning_title' => $learning->title,
                'section_label'  => 'KEY TAKEAWAYS',
                'key_takeaways'  => $keyTakeaways,
                'summary'        => $learning->summary,
            ]);
        } catch (\Exception $e) {
            return $this->error('Learning not found.', 404);
        }
    }

    /**
     * POST /api/v1/learnings/completed
     * Requires authentication.
     */
    public function complete(Request $request)
    {
        $validated = $request->validate([
            'learning_id' => 'required|exists:learnings,id',
        ]);

        try {
            /** @var \App\Models\User $user */
            $user = auth()->user();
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
                'next_learning' => $nextLearning ? $this->learningListPayload($nextLearning, $user) : null,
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

            $user = auth()->user();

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
                'next_learning_1' => $nextLearnings->get(0) ? $this->learningListPayload($nextLearnings->get(0), $user) : null,
                'next_learning_2' => $nextLearnings->get(1) ? $this->learningListPayload($nextLearnings->get(1), $user) : null,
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

            $user = auth()->user();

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
                'previous_learning_1' => $previousLearnings->get(0) ? $this->learningListPayload($previousLearnings->get(0), $user) : null,
                'previous_learning_2' => $previousLearnings->get(1) ? $this->learningListPayload($previousLearnings->get(1), $user) : null,
            ]);
        } catch (\Exception $e) {
            return $this->error('Previous learning not found.', 404);
        }
    }

    /* ------------------------------------------------------------------
     * Payload builders
     * ----------------------------------------------------------------*/

    /**
     * Build a learning list item payload with content gating flags.
     *
     * @param Learning     $learning
     * @param \App\Models\User|null $user
     * @param int|null     $position  1-based position in category (if known)
     */
    private function learningListPayload(Learning $learning, $user = null, ?int $position = null): array
    {
        // Resolve position if not provided
        if ($position === null) {
            $position = $this->getPositionInCategory($learning);
        }

        $access = ContentAccessConfig::isLearningAccessible($learning, $user, $position);

        // Coming soon handling
        if ($learning->status === 'coming_soon' && !$access['is_locked']) {
            $access['is_locked'] = true;
            $access['lock_reason'] = 'upcoming';
        }

        // Completion status (only for authenticated users)
        $isCompleted = false;
        $completedAt = null;

        if ($user) {
            $progress = LearningUserProgress::where('user_id', $user->id)
                ->where('learning_id', $learning->id)
                ->first();

            if ($progress && $progress->is_completed) {
                $isCompleted = true;
                $completedAt = $progress->updated_at?->toIso8601String();
            }
        }

        return [
            'id'                  => $learning->id,
            'category'            => $learning->category,
            'category_label'      => $this->categoryMeta()[$learning->category]['label'] ?? $learning->category,
            'title'               => $learning->title,
            'subtitle'            => $learning->subtitle,
            'slug'                => $learning->slug,
            'summary'             => $learning->summary,
            'read_time'           => $learning->read_time,
            'thumbnail_image_url' => $learning->thumbnail_image_url,
            'status'              => $learning->status,
            'is_premium'          => (bool) $learning->is_premium,
            'is_locked'           => $access['is_locked'],
            'lock_reason'         => $access['lock_reason'],
            'is_guest_accessible' => $access['is_guest_accessible'],
            'is_completed'        => $isCompleted,
            'completed_at'        => $completedAt,
            'sort_order'          => $learning->sort_order,
            'accent_color'        => $this->categoryMeta()[$learning->category]['accent_color'] ?? '#0B4F86',
        ];
    }

    private function learningDetailPayload(Learning $learning, $user = null): array
    {
        // Build page tabs for top-level navigation (page id + title)
        $pageTabs = $learning->pages->values()->map(function ($page) {
            return [
                'id'    => $page->id,
                'title' => $page->title,
            ];
        })->all();

        return array_merge($this->learningListPayload($learning, $user), [
            'pages_count' => $learning->pages->count(),
            'tabs'        => $pageTabs,
            'pages' => $learning->pages->values()->map(function ($page) {
                $elements = $page->elements->values()->map(function ($element) {
                    $data = $element->data ?? new \stdClass();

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

    /* ------------------------------------------------------------------
     * Helpers
     * ----------------------------------------------------------------*/

    /**
     * Get the 1-based position of a Learning within its category
     * (ordered by sort_order ASC, id ASC).
     */
    private function getPositionInCategory(Learning $learning): int
    {
        return Learning::where('is_published', true)
            ->where('category', $learning->category)
            ->whereIn('status', ['active', 'coming_soon'])
            ->where(function ($query) use ($learning) {
                $query->where('sort_order', '<', $learning->sort_order)
                    ->orWhere(function ($q) use ($learning) {
                        $q->where('sort_order', $learning->sort_order)
                          ->where('id', '<=', $learning->id);
                    });
            })
            ->count();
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
            'case_study' => [
                'label' => 'Case Study Analysis',
                'subtitle' => 'Real-world functional numeric harmony case studies',
                'accent_color' => '#8B5CF6',
            ],
            'fnh_architecture' => [
                'label' => 'FNH Architecture',
                'subtitle' => 'Detailed technical breakdown of the FNH system',
                'accent_color' => '#F59E0B',
            ],
        ];
    }
}
