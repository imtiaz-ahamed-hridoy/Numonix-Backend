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
     * Cached category metadata — computed once per request.
     */
    private static ?array $categoryMetaCache = null;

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

            $user = auth('sanctum')->user();

            // Exclude hidden categories for free/guest users
            $tier = ContentAccessConfig::resolveUserTier($user);
            if ($tier === 'free') {
                $hiddenCategories = ContentAccessConfig::getHiddenCategories();
                if (!empty($hiddenCategories)) {
                    $query->whereNotIn('category', $hiddenCategories);
                }
            }

            // Select only needed columns for listing (avoid loading heavy text fields)
            $learnings = $query->get();

            // Batch-load user progress in 1 query (eliminates N+1)
            $progressMap = [];
            if ($user) {
                $progressMap = LearningUserProgress::where('user_id', $user->id)
                    ->whereIn('learning_id', $learnings->pluck('id'))
                    ->get()
                    ->keyBy('learning_id');
            }

            // Build position counters per category for free-tier gating
            $meta = $this->categoryMeta();
            $categoryPositions = [];
            $result = $learnings->map(function (Learning $learning) use ($user, &$categoryPositions, $progressMap, $meta) {
                $cat = $learning->category;
                $categoryPositions[$cat] = ($categoryPositions[$cat] ?? 0) + 1;
                $position = $categoryPositions[$cat];

                return $this->learningListPayload($learning, $user, $position, $progressMap, $meta);
            });

            return $this->success('Learnings fetched successfully.', [
                'categories' => $meta,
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
            $meta = $this->categoryMeta();

            // Check if this category is hidden for free/guest users
            $hiddenCategories = ContentAccessConfig::getHiddenCategories();
            if (in_array($category, $hiddenCategories, true)) {
                $tier = ContentAccessConfig::resolveUserTier($user);
                if ($tier === 'free') {
                    return $this->success('Learnings fetched successfully.', [
                        'category_info' => $meta[$category] ?? null,
                        'is_hidden'     => true,
                        'learnings'     => [],
                        'message'       => 'Subscribe to unlock this category.',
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

            // Batch-load user progress (eliminates N+1)
            $progressMap = [];
            if ($user) {
                $progressMap = LearningUserProgress::where('user_id', $user->id)
                    ->whereIn('learning_id', $learnings->pluck('id'))
                    ->get()
                    ->keyBy('learning_id');
            }

            $position = 0;
            $result = $learnings->map(function (Learning $learning) use ($user, &$position, $progressMap, $meta) {
                $position++;
                return $this->learningListPayload($learning, $user, $position, $progressMap, $meta);
            });

            return $this->success('Learnings fetched successfully.', [
                'category_info' => $meta[$category] ?? null,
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
    public function show($id, Request $request)
    {
        try {
            // Eager-load quizzes with question count; pages loaded conditionally
            $learning = Learning::with(['quizzes' => function ($q) {
                $q->withCount('questions');
            }])->findOrFail($id);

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

            // Pagination: ?page=1&per_page=1 (default: all pages)
            $pageNum = $request->integer('page', 0);   // 0 = all pages
            $perPage = $request->integer('per_page', 0); // 0 = all pages

            $data = $this->learningDetailPayload($learning, $user, $pageNum, $perPage);

            return $this->success('Learning fetched successfully.', [
                'learning' => $data,
                'quiz'   => $quiz ? [
                    'id' => $quiz->id,
                    'status' => $quiz->status,
                    'questions_count' => $quiz->questions_count,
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

            // Batch-load progress for next learnings
            $progressMap = [];
            if ($user && $nextLearnings->isNotEmpty()) {
                $progressMap = LearningUserProgress::where('user_id', $user->id)
                    ->whereIn('learning_id', $nextLearnings->pluck('id'))
                    ->get()->keyBy('learning_id');
            }
            $meta = $this->categoryMeta();

            return $this->success('Next learnings loaded.', [
                'next_learning_1' => $nextLearnings->get(0) ? $this->learningListPayload($nextLearnings->get(0), $user, null, $progressMap, $meta) : null,
                'next_learning_2' => $nextLearnings->get(1) ? $this->learningListPayload($nextLearnings->get(1), $user, null, $progressMap, $meta) : null,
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

            // Batch-load progress
            $progressMap = [];
            if ($user && $previousLearnings->isNotEmpty()) {
                $progressMap = LearningUserProgress::where('user_id', $user->id)
                    ->whereIn('learning_id', $previousLearnings->pluck('id'))
                    ->get()->keyBy('learning_id');
            }
            $meta = $this->categoryMeta();

            return $this->success('Previous learnings loaded.', [
                'previous_learning_1' => $previousLearnings->get(0) ? $this->learningListPayload($previousLearnings->get(0), $user, null, $progressMap, $meta) : null,
                'previous_learning_2' => $previousLearnings->get(1) ? $this->learningListPayload($previousLearnings->get(1), $user, null, $progressMap, $meta) : null,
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
    /**
     * Build a learning list item payload with content gating flags.
     *
     * @param Learning               $learning
     * @param \App\Models\User|null  $user
     * @param int|null               $position     1-based position in category (if known)
     * @param \Illuminate\Support\Collection|array $progressMap  Pre-loaded progress keyed by learning_id
     * @param array|null             $meta         Pre-computed category metadata
     */
    private function learningListPayload(
        Learning $learning,
        $user = null,
        ?int $position = null,
        $progressMap = [],
        ?array $meta = null
    ): array {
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

        // Completion status from pre-loaded map (zero extra queries)
        $isCompleted = false;
        $completedAt = null;

        if ($user) {
            $progress = $progressMap[$learning->id] ?? null;
            if ($progress && $progress->is_completed) {
                $isCompleted = true;
                $completedAt = $progress->updated_at?->toIso8601String();
            }
        }

        $meta = $meta ?? $this->categoryMeta();

        return [
            'id'                  => $learning->id,
            'category'            => $learning->category,
            'category_label'      => $meta[$learning->category]['label'] ?? $learning->category,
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
            'accent_color'        => $meta[$learning->category]['accent_color'] ?? '#0B4F86',
        ];
    }

    /**
     * Build the full learning detail payload with pagination support.
     *
     * @param Learning $learning
     * @param mixed    $user
     * @param int      $pageNum   0 = all pages (default for backward compat)
     * @param int      $perPage   Items per page (0 = all)
     */
    private function learningDetailPayload(Learning $learning, $user = null, int $pageNum = 0, int $perPage = 0): array
    {
        // Load pages with elements in optimized query (if not already loaded)
        if (!$learning->relationLoaded('pages')) {
            $learning->load('pages.elements');
        }

        $allPages = $learning->pages->sortBy('page_number')->values();
        $totalPages = $allPages->count();

        // Build page tabs for top-level navigation (always include all tabs)
        $pageTabs = $allPages->map(fn($page) => [
            'id'    => $page->id,
            'title' => $page->title,
        ])->all();

        // Apply pagination if requested
        if ($pageNum > 0 && $perPage > 0) {
            $offset = ($pageNum - 1) * $perPage;
            $paginatedPages = $allPages->slice($offset, $perPage)->values();
        } else {
            $paginatedPages = $allPages;
        }

        // Format pages with elements
        $formattedPages = $paginatedPages->map(function ($page) {
            // Load elements if not already loaded
            $elements = ($page->relationLoaded('elements') ? $page->elements : $page->elements()->get())
                ->values()->map(function ($element) {
                    return [
                        'id' => $element->id,
                        'type' => $element->type,
                        'data' => $element->data ?? new \stdClass(),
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
        })->all();

        $basePayload = $this->learningListPayload($learning, $user);

        $result = array_merge($basePayload, [
            'pages_count' => $totalPages,
            'tabs'        => $pageTabs,
            'pages'       => $formattedPages,
        ]);

        // Add pagination metadata when paginating
        if ($pageNum > 0 && $perPage > 0) {
            $result['pagination'] = [
                'current_page' => $pageNum,
                'per_page'     => $perPage,
                'total_pages'  => $totalPages,
                'has_more'     => ($pageNum * $perPage) < $totalPages,
            ];
        }

        return $result;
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
        if (self::$categoryMetaCache !== null) {
            return self::$categoryMetaCache;
        }

        return self::$categoryMetaCache = [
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
