<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Learning;
use App\Models\LearningChecklistProgress;
use App\Models\LearningPageElement;
use App\Models\LearningUserProgress;
use App\Models\Quiz;
use App\Services\ContentAccessConfig;
use App\Traits\ApiResponse;

use Illuminate\Http\Request;

class LearningController extends Controller
{
    use ApiResponse;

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
        return $this->fetchGroupedCategory('case_study');
    }

    public function fnhArchitecture()
    {
        return $this->fetchGroupedCategory('fnh_architecture');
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
     * Fetch learnings for a category that uses group_label grouping.
     * Returns learnings organised into expandable groups.
     */
    private function fetchGroupedCategory(string $category)
    {
        try {
            $user = auth('sanctum')->user();
            $meta = $this->categoryMeta();
            $tier = ContentAccessConfig::resolveUserTier($user);

            $learnings = Learning::query()
                ->where('is_published', true)
                ->where('category', $category)
                ->whereIn('status', ['active', 'coming_soon'])
                ->orderBy('group_order', 'ASC')
                ->orderBy('sort_order', 'ASC')
                ->orderBy('id', 'ASC')
                ->get();

            // Batch-load user progress
            $progressMap = [];
            if ($user) {
                $progressMap = LearningUserProgress::where('user_id', $user->id)
                    ->whereIn('learning_id', $learnings->pluck('id'))
                    ->get()
                    ->keyBy('learning_id');
            }

            // Group learnings by group_label
            $grouped = $learnings->groupBy('group_label');

            $isFnh = $category === 'fnh_architecture';
            $groups = [];
            $groupCounts = [];

            foreach ($grouped as $groupLabel => $items) {
                $first = $items->first();
                $groupOrder = $first->group_order ?? 0;
                $count = $items->count();
                $groupCounts[$groupLabel] = $count;

                // Lock check: if the group is premium and user is free
                $isLocked = false;
                $lockReason = null;
                if ($tier === 'free' && $first->is_premium) {
                    $isLocked = true;
                    $lockReason = 'subscription_required';
                }

                $lessonNum = 1;
                $formattedLearnings = $items->values()->map(function (Learning $learning) use ($user, $progressMap, $meta, $isFnh, $groupOrder, &$lessonNum) {
                    $isCompleted = false;
                    $completedAt = null;
                    if ($user) {
                        $progress = $progressMap[$learning->id] ?? null;
                        if ($progress && $progress->is_completed) {
                            $isCompleted = true;
                            $completedAt = $progress->updated_at?->toIso8601String();
                        }
                    }

                    $payload = [
                        'id'           => $learning->id,
                        'title'        => $learning->title,
                        'subtitle'     => $learning->subtitle,
                        'slug'         => $learning->slug,
                        'read_time'    => $learning->read_time,
                        'is_completed' => $isCompleted,
                        'completed_at' => $completedAt,
                        'sort_order'   => $learning->sort_order,
                    ];

                    // FNH: add numbered label like "1.1", "1.2"
                    if ($isFnh) {
                        $payload['number'] = $groupOrder . '.' . $lessonNum;
                        $lessonNum++;
                    }

                    return $payload;
                })->all();

                $group = [
                    'label'       => $groupLabel,
                    'description' => $first->group_description,
                    'color'       => $first->group_color,
                    'count'       => $count,
                    'is_locked'   => $isLocked,
                    'lock_reason' => $lockReason,
                    'learnings'   => $formattedLearnings,
                ];

                // FNH: add module number
                if ($isFnh) {
                    $group['number'] = $groupOrder;
                    $group['lessons_label'] = $count . ' ' . ($count === 1 ? 'lesson' : 'lessons');
                }

                $groups[] = $group;
            }

            $responseData = [
                'category_info' => $meta[$category] ?? null,
                'groups'        => $groups,
                'group_counts'  => $groupCounts,
            ];

            // FNH: add section label
            if ($isFnh) {
                $responseData['section_label'] = 'MODULES';
            }

            return $this->success('Learnings fetched successfully.', $responseData);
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

            // Track which page the user is viewing (for "Continue Learning" resume)
            if ($user) {
                $viewedPage = $pageNum > 0 ? $pageNum : 1;
                LearningUserProgress::updateOrCreate(
                    ['user_id' => $user->id, 'learning_id' => $learning->id],
                    ['last_viewed_page' => $viewedPage]
                );
            }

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

        // Collect all checklist element IDs for batch-loading user progress
        $checklistProgressMap = [];
        if ($user) {
            $allElementIds = $paginatedPages->flatMap(function ($page) {
                $elements = $page->relationLoaded('elements') ? $page->elements : $page->elements()->get();
                return $elements->where('type', 'checklist')->pluck('id');
            });

            if ($allElementIds->isNotEmpty()) {
                $checklistProgressMap = LearningChecklistProgress::where('user_id', $user->id)
                    ->whereIn('element_id', $allElementIds)
                    ->get()
                    ->keyBy('element_id');
            }
        }

        // Format pages with elements
        $formattedPages = $paginatedPages->map(function ($page) use ($checklistProgressMap) {
            // Load elements if not already loaded
            $elements = ($page->relationLoaded('elements') ? $page->elements : $page->elements()->get())
                ->values()->map(function ($element) use ($checklistProgressMap) {
                    $data = $element->data ?? new \stdClass();

                    // Merge user's checked state for checklist elements
                    if ($element->type === 'checklist' && is_array($data) && isset($data['items'])) {
                        $progress = $checklistProgressMap[$element->id] ?? null;
                        $checkedIndexes = $progress
                            ? array_map('intval', $progress->checked_items ?? [])
                            : [];

                        $data['items'] = collect($data['items'])->map(function ($item, $index) use ($checkedIndexes) {
                            if (is_array($item)) {
                                $item['checked'] = in_array((int) $index, $checkedIndexes, true);
                            }
                            return $item;
                        })->all();

                        // Add completion stats
                        $totalItems = count($data['items']);
                        $checkedCount = count($checkedIndexes);
                        $data['completed_count'] = $checkedCount;
                        $data['total_count'] = $totalItems;

                        // Remove footer (no longer used)
                        unset($data['footer']);
                    }

                    // Normalize table cells: every cell becomes a consistent object
                    // Structure: rows (horizontal) → columns (cells across each row)
                    if ($element->type === 'table' && is_array($data) && isset($data['rows'])) {
                        // First normalize all cells
                        $normalizedRows = collect($data['rows'])->map(function ($row) {
                            if (!is_array($row)) return [$this->normalizeTableCell($row)];
                            return collect($row)->map(fn ($cell) => $this->normalizeTableCell($cell))->all();
                        })->all();

                        $numCols = !empty($normalizedRows[0]) ? count($normalizedRows[0]) : 0;
                        $numRows = count($normalizedRows);

                        // Build labeled rows (horizontal) with labeled columns (cells across)
                        $rows = [];
                        for ($r = 0; $r < $numRows; $r++) {
                            $columns = [];
                            for ($c = 0; $c < $numCols; $c++) {
                                $cell = $normalizedRows[$r][$c] ?? $this->normalizeTableCell('');
                                $cell['column'] = $c + 1;
                                $columns[] = $cell;
                            }
                            $rows[] = [
                                'row'     => $r + 1,
                                'columns' => $columns,
                            ];
                        }

                        // Replace raw rows with organized structure
                        $data['rows']          = $rows;
                        $data['total_rows']    = $numRows;
                        $data['total_columns'] = $numCols;
                    }

                    // Normalize sentence_visual beats to consistent API format
                    if ($element->type === 'sentence_visual' && is_array($data)) {
                        $funcColors = ['T' => '#2457E6', 'S' => '#16A34A', 'D' => '#DC2626'];

                        // Helper to normalize a single chord beat
                        $normalizeChord = function ($beat) use ($funcColors) {
                            $func = $beat['function'] ?? 'T';
                            return [
                                'function'         => $func,
                                'superscript'      => $beat['superscript'] ?? null,
                                'notes'            => is_array($beat['notes'] ?? null) ? $beat['notes'] : [],
                                'highlighted_notes' => is_array($beat['highlighted_notes'] ?? null) ? $beat['highlighted_notes'] : [],
                                'bottom_bar_color' => $beat['bottom_bar_color'] ?? ($funcColors[$func] ?? '#2457E6'),
                                'annotation'       => $beat['annotation'] ?? null,
                            ];
                        };

                        // New format: data.beats array
                        if (isset($data['beats']) && is_array($data['beats'])) {
                            $rawBeats = array_values($data['beats']);
                            $grouped = [];
                            $beatNum = 1;
                            foreach ($rawBeats as $current) {
                                $currentType = $current['type'] ?? 'chord';

                                // Native Pair
                                if ($currentType === 'pair') {
                                    $grouped[] = [
                                        'beat'  => $beatNum++,
                                        'type'  => 'pair',
                                        'left'  => $normalizeChord($current['left'] ?? []),
                                        'right' => $normalizeChord($current['right'] ?? []),
                                    ];
                                    continue;
                                }

                                // Single chord
                                if ($currentType === 'chord') {
                                    $normalized = [
                                        'beat' => $beatNum++,
                                        'type' => 'chord',
                                    ];
                                    $normalized = array_merge($normalized, $normalizeChord($current));
                                    $grouped[] = $normalized;
                                    continue;
                                }

                                // Empty beat
                                if ($currentType === 'empty') {
                                    $grouped[] = [
                                        'beat'       => $beatNum++,
                                        'type'       => 'empty',
                                        'annotation' => $current['annotation'] ?? null,
                                    ];
                                    continue;
                                }
                            }

                            $data['beats'] = $grouped;
                            $data['total_beats'] = count($grouped);
                        }

                        // Backward compat: old format has sentence.rows
                        if (isset($data['sentence']['rows']) && !isset($data['beats'])) {
                            $data['beats'] = [];
                            $data['total_beats'] = 0;
                            $data['_legacy_sentence'] = $data['sentence'];
                            unset($data['sentence']);
                        }

                        // Ensure standard fields exist
                        $data['title']            = $data['title'] ?? null;
                        $data['show_root_button'] = (bool) ($data['show_root_button'] ?? false);
                        $data['playback_label']   = $data['playback_label'] ?? null;
                    }

                    // ═══════════════════════════════════════════════════════════
                    // FNH Architecture & Case Study element normalization
                    // ═══════════════════════════════════════════════════════════

                    // ── what_fnh_reveals ──
                    if ($element->type === 'what_fnh_reveals' && is_array($data)) {
                        $data['label']       = $data['label'] ?? 'WHAT FNH REVEALS';
                        $data['text']        = $data['text'] ?? '';
                        $data['label_color'] = $data['label_color'] ?? '#7C3AED';
                    }

                    // ── template_form_table ──
                    if ($element->type === 'template_form_table' && is_array($data)) {
                        $data['t_form_color']       = $data['t_form_color'] ?? '#2457E6';
                        $data['t_sharp_form_color'] = $data['t_sharp_form_color'] ?? '#E97B00';
                        $rows = $data['rows'] ?? [];
                        $data['rows'] = collect($rows)->map(function ($row, $index) {
                            return [
                                'row'           => $index + 1,
                                'template'      => $row['template'] ?? '',
                                't_form'        => $row['t_form'] ?? '',
                                't_sharp_form'  => $row['t_sharp_form'] ?? '',
                            ];
                        })->values()->all();
                        $data['total_rows'] = count($data['rows']);
                    }

                    // ── defining_behaviours_card ──
                    if ($element->type === 'defining_behaviours_card' && is_array($data)) {
                        $data['number']        = $data['number'] ?? '';
                        $data['title']         = $data['title'] ?? '';
                        $data['section_label'] = $data['section_label'] ?? 'DEFINING BEHAVIOURS';
                        $data['bullets']       = is_array($data['bullets'] ?? null) ? array_values($data['bullets']) : [];
                        $data['total_bullets'] = count($data['bullets']);
                        $bestFor = $data['best_for'] ?? [];
                        $data['best_for'] = [
                            'label' => $bestFor['label'] ?? 'Best for:',
                            'text'  => $bestFor['text'] ?? '',
                        ];
                    }

                    // ── movement_quality_table ──
                    if ($element->type === 'movement_quality_table' && is_array($data)) {
                        $rows = $data['rows'] ?? [];
                        $data['rows'] = collect($rows)->map(function ($row, $index) {
                            return [
                                'row'               => $index + 1,
                                'movement'          => $row['movement'] ?? '',
                                'movement_color'    => $row['movement_color'] ?? '#16A34A',
                                'emotional_quality' => $row['emotional_quality'] ?? '',
                                'from_t'            => $row['from_t'] ?? '',
                                'from_t_sharp'      => $row['from_t_sharp'] ?? '',
                            ];
                        })->values()->all();
                        $data['total_rows'] = count($data['rows']);
                    }

                    // ── centre_character_table ──
                    if ($element->type === 'centre_character_table' && is_array($data)) {
                        $rows = $data['rows'] ?? [];
                        $data['rows'] = collect($rows)->map(function ($row, $index) {
                            return [
                                'row'                  => $index + 1,
                                'centre'               => $row['centre'] ?? '',
                                'centre_color'         => $row['centre_color'] ?? '#2457E6',
                                'character'            => $row['character'] ?? '',
                                'what_home_feels_like' => $row['what_home_feels_like'] ?? '',
                            ];
                        })->values()->all();
                        $data['total_rows'] = count($data['rows']);
                    }

                    // ── functional_flow ──
                    if ($element->type === 'functional_flow' && is_array($data)) {
                        $data['title'] = $data['title'] ?? '';
                        $steps = $data['steps'] ?? [];
                        $data['steps'] = collect($steps)->map(function ($step, $index) {
                            return [
                                'position' => $index + 1,
                                'label'    => $step['label'] ?? '',
                                'color'    => $step['color'] ?? '#94A3B8',
                            ];
                        })->values()->all();
                        $data['total_steps'] = count($data['steps']);
                    }

                    // ── developer_note ──
                    if ($element->type === 'developer_note' && is_array($data)) {
                        $data['text'] = $data['text'] ?? '';
                    }

                    // ── section_heading ──
                    if ($element->type === 'section_heading' && is_array($data)) {
                        $data['text'] = $data['text'] ?? '';
                    }

                    // ── exploring_section ──
                    if ($element->type === 'exploring_section' && is_array($data)) {
                        $data['title']    = $data['title'] ?? '';
                        $data['subtitle'] = $data['subtitle'] ?? '';
                        $formulas = $data['formulas'] ?? [];
                        $data['formulas'] = collect($formulas)->map(function ($formula, $index) {
                            return [
                                'position' => $index + 1,
                                'label'    => $formula['label'] ?? '',
                                'formula'  => $formula['formula'] ?? '',
                                'color'    => $formula['color'] ?? '#2457E6',
                            ];
                        })->values()->all();
                        $data['total_formulas'] = count($data['formulas']);
                    }

                    // ── centre_identity_card ──
                    if ($element->type === 'centre_identity_card' && is_array($data)) {
                        $centres = $data['centres'] ?? [];
                        $data['layout'] = count($centres) > 1 ? 'grid' : 'single';
                        $data['centres'] = collect($centres)->map(function ($centre, $index) {
                            return [
                                'position'    => $index + 1,
                                'centre'      => $centre['centre'] ?? '',
                                'character'   => $centre['character'] ?? '',
                                'description' => $centre['description'] ?? '',
                                'colour'      => $centre['colour'] ?? '#2457E6',
                            ];
                        })->values()->all();
                        $data['total_centres'] = count($data['centres']);
                    }

                    // ── form_identity_card ──
                    if ($element->type === 'form_identity_card' && is_array($data)) {
                        $cards = $data['cards'] ?? [];
                        $data['layout'] = count($cards) > 1 ? 'pair' : 'single';
                        $data['cards'] = collect($cards)->map(function ($card, $index) {
                            return [
                                'position'    => $index + 1,
                                'label'       => $card['label'] ?? '',
                                'character'   => $card['character'] ?? '',
                                'description' => $card['description'] ?? '',
                                'colour'      => $card['colour'] ?? '#2457E6',
                            ];
                        })->values()->all();
                        $data['total_cards'] = count($data['cards']);
                    }

                    return [
                        'id' => $element->id,
                        'type' => $element->type,
                        'data' => $data,
                        'file_url' => $element->file_url,
                        'sort_order' => $element->sort_order,
                    ];
                })->all();

            return [
                'id' => $page->id,
                'page_number' => $page->page_number,
                'title' => $page->title,
                'elements' => $elements,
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
                'label' => 'Case Studies',
                'subtitle' => 'Recognise the harmonic logic behind real music.',
                'accent_color' => '#8B5CF6',
            ],
            'fnh_architecture' => [
                'label' => 'FNH Architecture',
                'subtitle' => 'Where FNH theory becomes music. Principles, templates, creative freedom.',
                'accent_color' => '#F59E0B',
            ],
        ];
    }

    /* ------------------------------------------------------------------
     * Checklist Progress
     * ----------------------------------------------------------------*/

    /**
     * POST /api/v1/learnings/checklist/update
     *
     * Update the checked state of a checklist element's items for the
     * authenticated user.
     *
     * Request body:
     *   learning_id: int (required) - the learning ID this checklist belongs to
     *   element_id: int (required) - the checklist element ID
     *   checked_items: array (required) - index => 0|1 map (0 = unchecked, 1 = checked)
     *
     * Example form-data:
     *   checked_items[0] = 0   (item 0 unchecked)
     *   checked_items[1] = 1   (item 1 checked)
     *   checked_items[2] = 0   (item 2 unchecked)
     *   checked_items[3] = 1   (item 3 checked)
     */
    public function updateChecklist(Request $request)
    {
        $validated = $request->validate([
            'learning_id'     => 'required|integer|exists:learnings,id',
            'element_id'      => 'required|integer|exists:learning_page_elements,id',
            'checked_items'   => 'required|array',
            'checked_items.*' => 'integer|in:0,1',
        ]);

        try {
            $element = LearningPageElement::findOrFail($validated['element_id']);

            if ($element->type !== 'checklist') {
                return $this->error('Element is not a checklist.', 422);
            }

            // Verify the element belongs to the specified learning
            $belongsToLearning = $element->page
                && $element->page->learning_id === (int) $validated['learning_id'];

            if (!$belongsToLearning) {
                return $this->error('Element does not belong to the specified learning.', 422);
            }

            $data = $element->data ?? [];
            $totalItems = count($data['items'] ?? []);

            // Convert boolean map (index => 0|1) to array of checked indexes
            $checkedIndexes = [];
            foreach ($validated['checked_items'] as $index => $value) {
                $idx = (int) $index;
                if ((int) $value === 1 && $idx >= 0 && $idx < $totalItems) {
                    $checkedIndexes[] = $idx;
                }
            }
            $checkedIndexes = array_values(array_unique($checkedIndexes));

            /** @var \App\Models\User $user */
            $user = auth()->user();

            LearningChecklistProgress::updateOrCreate(
                [
                    'user_id'    => $user->id,
                    'element_id' => $element->id,
                ],
                [
                    'checked_items' => $checkedIndexes,
                ]
            );

            // Build response with merged checked state
            $items = collect($data['items'] ?? [])->map(function ($item, $index) use ($checkedIndexes) {
                if (is_array($item)) {
                    $item['checked'] = in_array((int) $index, $checkedIndexes, true);
                }
                return $item;
            })->all();

            return $this->success('Checklist updated successfully.', [
                'learning_id'     => (int) $validated['learning_id'],
                'element_id'      => $element->id,
                'items'           => $items,
                'completed_count' => count($checkedIndexes),
                'total_count'     => $totalItems,
            ]);
        } catch (\Exception $e) {
            return $this->error('Failed to update checklist.', 400);
        }
    }

    /**
     * Normalize a single table cell to a consistent API format.
     * Every cell is always: { text, bold, bg_color }
     *
     * Input can be:
     *  - A plain string: "hello"
     *  - An object: {"text":"hello", "color":"#fff", "bold":true, "bg_color":"#000"}
     *  - null or empty
     */
    private function normalizeTableCell($cell): array
    {
        if (is_array($cell)) {
            return [
                'text'     => $cell['text'] ?? '',
                'bold'     => (bool) ($cell['bold'] ?? false),
                'bg_color' => $cell['bg_color'] ?? null,
            ];
        }

        return [
            'text'     => is_string($cell) ? $cell : '',
            'bold'     => false,
            'bg_color' => null,
        ];
    }
}
