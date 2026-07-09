<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Learning;
use App\Models\LearningChecklistProgress;
use App\Models\LearningGroup;
use App\Models\LearningPageElement;
use App\Models\LearningUserProgress;
use App\Models\GuestDevice;
use App\Models\Quiz;
use App\Services\ContentAccessConfig;
use App\Services\LearningElementFormatter;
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
                ->orderBy('id', 'ASC');

            if ($request->has('category')) {
                $request->validate([
                    'category' => 'nullable|in:lesson,core_theory,advanced_insight,case_study,fnh_architecture',
                ]);

                $query->where('category', $request->category);
            }

            $user = auth('sanctum')->user();

            // Exclude hidden categories for tier_1/guest users
            if (!$user || !$user->hasTier('tier_2')) {
                $hiddenCategories = ContentAccessConfig::getTier1HiddenCategories();
                if (!empty($hiddenCategories)) {
                    $query->whereNotIn('category', $hiddenCategories);
                }
            }

            // Select only needed columns for listing (avoid loading heavy text fields)
            $learnings = $query->with('group')->get();

            // Batch-load user/guest progress in 1 query (eliminates N+1)
            $progressMap = $this->loadGuestProgress($user, $request, $learnings->pluck('id'));

            // Build position counters per category for tier_1 gating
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
        return $this->fetchGroupedCategory('case_study', compact: true, stripGroupMeta: true);
    }

    public function fnhArchitecture()
    {
        return $this->fetchGroupedCategory('fnh_architecture', compact: true, stripGroupMeta: true);
    }

    private function fetchByCategory($category)
    {
        try {
            $user = auth('sanctum')->user();
            $meta = $this->categoryMeta();

            // Check if this category is hidden for the user's tier
            $tier = $user ? $user->getSubscriptionTier() : 'tier_1';
            $hiddenCategories = ContentAccessConfig::getHiddenForTier($tier);
            
            if (in_array($category, $hiddenCategories, true)) {
                return $this->success('Learnings fetched successfully.', [
                    'category_info' => $meta[$category] ?? null,
                    'is_hidden'     => true,
                    'learnings'     => [],
                    'message'       => 'Subscribe to unlock this category.',
                ]);
            }

            $learnings = Learning::query()
                ->where('is_published', true)
                ->where('category', $category)
                ->whereIn('status', ['active', 'coming_soon'])
                ->orderBy('id', 'ASC')
                ->with('group')
                ->get();

            // Batch-load user/guest progress (eliminates N+1)
            $progressMap = $this->loadGuestProgress($user, request(), $learnings->pluck('id'));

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
     * Fetch learnings for a category that uses group_label / group_id grouping.
     * Returns learnings organised into expandable groups.
     * Group-level premium (is_premium on learning_groups) controls lock status.
     */
    private function fetchGroupedCategory(string $category, bool $compact = false, bool $stripGroupMeta = false)
    {
        try {
            $user = auth('sanctum')->user();
            $meta = $this->categoryMeta();
            // Load groups from the learning_groups table
            $learningGroups = LearningGroup::where('category', $category)
                ->orderBy('id')
                ->get();

            // Fetch all published learnings for this category (including ungrouped)
            $learnings = Learning::query()
                ->where('is_published', true)
                ->where('category', $category)
                ->whereIn('status', ['active', 'coming_soon'])
                ->orderBy('id', 'ASC')
                ->get();

            // Batch-load user/guest progress (eliminates N+1)
            $progressMap = $this->loadGuestProgress($user, request(), $learnings->pluck('id'));

            // If no groups defined in the table, fall back to group_label grouping (legacy)
            if ($learningGroups->isEmpty()) {
                $grouped = $learnings->groupBy('group_label');
            } else {
                // Group by group_id
                $grouped = $learnings->groupBy(function (Learning $l) {
                    return $l->group_id ?? '__ungrouped__';
                });
            }

            $isFnh = $category === 'fnh_architecture';
            $groups = [];
            $groupCounts = [];
            $categoryCountBox = [];
            $groupNumber = 0;

            foreach ($grouped as $groupKey => $items) {
                $first = $items->first();
                $count = $items->count();

                // Skip ungrouped learnings (no group_id assigned) — they shouldn't
                // appear in a grouped endpoint without a proper group.
                if ($groupKey === '__ungrouped__') {
                    continue;
                }

                $groupNumber++;

                // Resolve group data from LearningGroup table or fall back to learning fields
                $groupModel = null;
                if ($groupKey !== '') {
                    // Try to find by group_id (int) or group_label (string)
                    if (is_numeric($groupKey)) {
                        $groupModel = $learningGroups->firstWhere('id', (int) $groupKey);
                    }
                    if (!$groupModel) {
                        $groupModel = $learningGroups->firstWhere('label', $groupKey);
                    }
                }

                $groupLabel       = $groupModel?->label ?? $first->group_label ?? $groupKey;
                $groupDescription = $groupModel?->description ?? $first->group_description;
                $groupColor       = $groupModel?->color ?? $first->group_color;
                $groupOrder       = $groupNumber;
                $groupIsPremium    = $groupModel?->is_premium ?? $first->is_premium;
                $groupTier2Premium = $groupModel?->tier2_premium ?? false;
                $groupTier3Premium = $groupModel?->tier3_premium ?? false;

                $groupCounts[$groupLabel] = $count;
                $categoryCountBox[] = [
                    'label' => $groupLabel,
                    'color' => $groupColor,
                    'count' => $count,
                ];

                // Lock check: use tier-level premium toggles
                $isLocked = false;
                $lockReason = null;
                $userTier = $user ? $user->getSubscriptionTier() : 'tier_1';

                if ($userTier === 'tier_3') {
                    $isLocked = $groupTier3Premium;
                } elseif ($userTier === 'tier_2') {
                    $isLocked = $groupTier2Premium;
                } else {
                    $isLocked = $groupIsPremium; // guest or tier 1
                }

                if ($isLocked) {
                    $lockReason = 'subscription_required';
                }

                $lessonNum = 1;
                $formattedLearnings = $items->values()->map(function (Learning $learning) use ($user, $progressMap, $meta, $isFnh, $groupOrder, &$lessonNum, $compact) {
                    $isCompleted = false;
                    $completedAt = null;
                    $progress = $progressMap[$learning->id] ?? null;
                    if ($progress && $progress->is_completed) {
                        $isCompleted = true;
                        $completedAt = $progress->updated_at?->toIso8601String();
                    }

                    $payload = $compact
                        ? [
                            'id'           => $learning->id,
                            'title'        => $learning->title,
                            'subtitle'     => $learning->subtitle,
                            'is_completed' => $isCompleted,
                            'completed_at' => $completedAt,
                        ]
                        : [
                            'id'           => $learning->id,
                            'title'        => $learning->title,
                            'subtitle'     => $learning->subtitle,
                            'slug'         => $learning->slug,
                            'read_time'    => $learning->read_time,
                            'is_completed' => $isCompleted,
                            'completed_at' => $completedAt,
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
                    'description' => $groupDescription,
                    'color'       => $groupColor,
                    'count'       => $count,
                    'is_premium'  => $groupIsPremium, // Tier 1 gate
                    'is_locked'   => $isLocked,
                    'lock_reason' => $lockReason,
                    'learnings'   => $formattedLearnings,
                ];

                // Keep group display fields for case-study tabs/cards, but avoid
                // exposing internal lock details in the compact response.
                if ($stripGroupMeta) {
                    unset($group['lock_reason']);
                    unset($group['count']);
                    // color is intentionally kept so the Flutter app can use it.
                }

                // FNH: add module number
                if ($isFnh) {
                    $group['number'] = $groupOrder;
                    $group['lessons_label'] = $count . ' ' . ($count === 1 ? 'lesson' : 'lessons');
                }

                $groups[] = $group;
            }

            // Build response with correct key order
            if ($stripGroupMeta) {
                // Remove accent_color from category_info
                if (isset($meta[$category])) {
                    $catInfo = $meta[$category];
                    unset($catInfo['accent_color']);
                } else {
                    $catInfo = null;
                }

                // category_count_box is only included for case studies and
                // placed right after category_info (before groups).
                // FNH doesn't need it since color is now on each group object.
                $responseData = $category === 'case_study'
                    ? [
                        'category_info'      => $catInfo,
                        'category_count_box' => $categoryCountBox,
                        'groups'             => $groups,
                    ]
                    : [
                        'category_info'      => $catInfo,
                        'groups'             => $groups,
                    ];
            } else {
                $responseData = [
                    'category_info' => $meta[$category] ?? null,
                    'groups'        => $groups,
                    'group_counts'  => $groupCounts,
                ];
            }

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

            $data = $this->learningDetailPayload($learning, $user, $pageNum, $perPage, $access['is_guest_accessible']);

            // Track which page the user is viewing (for "Continue Learning" resume)
            $guestDevice = $user ? null : $this->getGuestDevice($request);

            if ($user || $guestDevice) {
                $viewedPage = $pageNum > 0 ? $pageNum : 1;
                $matchAttrs = ['learning_id' => $learning->id];
                $updateValues = ['last_viewed_page' => $viewedPage];

                if ($user) {
                    $matchAttrs['user_id'] = $user->id;
                } else {
                    $matchAttrs['guest_device_id'] = $guestDevice->id;
                    $guestDevice->markActivity();
                }

                LearningUserProgress::updateOrCreate(
                    $matchAttrs,
                    $updateValues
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
            \Illuminate\Support\Facades\Log::error('Learning show failed', [
                'id'    => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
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

                $lines = array_filter(array_map('trim', $lines), fn($line) => $line !== '');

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
     *
     * Works for both authenticated users and guests (optional auth).
     * - Authenticated users: progress is persisted to DB and a notification is sent.
     * - Guest users (validated via X-Guest-Device-Id + X-Guest-Token + X-Guest-Fingerprint headers):
     *   progress is saved with guest_device_id from the middleware-resolved GuestDevice.
     * - Guest users with no identification: progress is NOT persisted.
     */
    public function complete(Request $request)
    {
        $validated = $request->validate([
            'learning_id' => 'required|exists:learnings,id',
        ]);

        try {
            /** @var \App\Models\User|null $user */
            $user = auth('sanctum')->user();

            $learning = Learning::findOrFail($validated['learning_id']);

            $guestDevice = $user ? null : $this->getGuestDevice($request);

            // Persist progress for authenticated users and validated guests
            $progress = null;

            if ($user || $guestDevice) {
                $matchAttrs = ['learning_id' => $learning->id];
                $updateValues = ['is_completed' => true];

                if ($user) {
                    $matchAttrs['user_id'] = $user->id;
                } else {
                    $matchAttrs['guest_device_id'] = $guestDevice->id;
                    $guestDevice->markActivity();
                }

                $progress = LearningUserProgress::updateOrCreate(
                    $matchAttrs,
                    $updateValues
                );

                // Send notification only to authenticated users
                if ($user) {
                    $user->notify(new \App\Notifications\AppNotification(
                        'Learning Completed!',
                        "You've finished: {$learning->title}",
                        ['learning_id' => $learning->id],
                        'learning_completed'
                    ));
                }
            }

            // Fetch the next learning of the SAME category (works for guests too)
            $nextLearning = Learning::query()
                ->where('is_published', true)
                ->where('category', $learning->category)
                ->whereIn('status', ['active', 'coming_soon'])
                ->where('id', '>', $learning->id)
                ->orderBy('id', 'ASC')
                ->first();

            $quiz = Quiz::where('learning_id', $learning->id)->first();

            // Build consistent completion data for both guests and authenticated users
            $isCompleted = $progress ? (bool) $progress->is_completed : false;
            $completedAt = ($progress && $progress->is_completed) ? $progress->updated_at?->toIso8601String() : null;

            return $this->success('Progress updated.', [
                'is_guest'      => $user === null,
                'is_completed'  => $isCompleted,
                'completed_at'  => $completedAt,
                'progress'      => $progress,
                'next_learning' => $nextLearning ? $this->learningListPayload($nextLearning, $user) : null,
                'quiz'          => $quiz ? [
                    'id'          => $quiz->id,
                    'learning_id' => $quiz->learning_id,
                    'status'      => $quiz->status,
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
                    $query->where('id', '>', $learning->id)
                        ->orWhere(function ($query) use ($learning) {
                            $query->where('id', $learning->id)
                                ->where('id', '>', $learning->id);
                        });
                })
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
                    $query->where('id', '<', $learning->id)
                        ->orWhere(function ($query) use ($learning) {
                            $query->where('id', $learning->id)
                                ->where('id', '<', $learning->id);
                        });
                })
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
        // Works for authenticated users AND guests (progress is loaded by
        // loadGuestProgress() which queries by user_id, guest_device_id,
        // or guest_fingerprint depending on the request context).
        $isCompleted = false;
        $completedAt = null;

        $progress = $progressMap[$learning->id] ?? null;
        if ($progress && $progress->is_completed) {
            $isCompleted = true;
            $completedAt = $progress->updated_at?->toIso8601String();
        }

        $meta = $meta ?? $this->categoryMeta();

        // is_premium: true if a Tier 1 / guest user would be locked out.
        // This is the UI "premium badge" flag and must NOT depend on the current user's tier.
        // We always evaluate this as if the user were a guest (null) so the badge is
        // shown consistently: if the content costs a subscription, is_premium = true.
        // is_locked is the per-user gate (depends on actual subscription tier).
        $guestAccess = ContentAccessConfig::isLearningAccessible($learning, null, $position);
        $isPremium = $guestAccess['is_locked'];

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
            'is_premium'          => $isPremium,
            'is_locked'           => $access['is_locked'],
            'lock_reason'         => $access['lock_reason'],
            'is_guest_accessible' => $access['is_guest_accessible'],
            'is_completed'        => $isCompleted,
            'completed_at'        => $completedAt,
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
    private function learningDetailPayload(Learning $learning, $user = null, int $pageNum = 0, int $perPage = 0, ?bool $isGuestAccessible = null): array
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

        // Collect all checklist element IDs for batch-loading progress
        // Works for both authenticated users and tracked guest devices.
        $checklistProgressMap = [];
        $allElementIds = $paginatedPages->flatMap(function ($page) {
            $elements = $page->relationLoaded('elements') ? $page->elements : $page->elements()->get();
            return $elements->where('type', 'checklist')->pluck('id');
        });

        if ($allElementIds->isNotEmpty()) {
            $checklistProgressMap = $this->loadGuestChecklistProgress($user, request(), $allElementIds);
        }

        // Format pages with elements
        $formattedPages = $paginatedPages->map(function ($page) use ($checklistProgressMap) {
            // Load elements if not already loaded
            $elements = ($page->relationLoaded('elements') ? $page->elements : $page->elements()->get())
                ->values()->map(function ($element) use ($checklistProgressMap) {
                    $formattedData = LearningElementFormatter::format(
                        $element->type,
                        $element->data ?? new \stdClass(),
                        $checklistProgressMap,
                        $element->id
                    );

                    return [
                        'id' => $element->id,
                        'type' => $element->type,
                        'data' => $formattedData,
                        'file_url' => $element->file_url,
                    ];
                })->all();

            return [
                'id' => $page->id,
                'page_number' => $page->page_number,
                'title' => $page->title,
                'elements' => $elements,
            ];
        })->all();

        // Use the pre-computed guest access flag if provided, otherwise compute it once
        if ($isGuestAccessible === null) {
            $position = $this->getPositionInCategory($learning);
            $access = ContentAccessConfig::isLearningAccessible($learning, $user, $position);
            $isGuestAccessible = $access['is_guest_accessible'];
        }

        $result = [
            'id'                  => $learning->id,
            'title'               => $learning->title,
            'subtitle'            => $learning->subtitle,
            'read_time'           => $learning->read_time,
            'status'              => $learning->status,
            'is_guest_accessible' => $isGuestAccessible,
            'tabs'                => $pageTabs,
            'pages'               => $formattedPages,
        ];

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
     * (ordered by id ASC, id ASC).
     */
    private function getPositionInCategory(Learning $learning): int
    {
        return Learning::where('is_published', true)
            ->where('category', $learning->category)
            ->whereIn('status', ['active', 'coming_soon'])
            ->where(function ($query) use ($learning) {
                $query->where('id', '<', $learning->id)
                    ->orWhere(function ($q) use ($learning) {
                        $q->where('id', $learning->id)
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
            $guestDevice = $user ? null : $this->getGuestDevice($request);

            if (!$user && !$guestDevice) {
                return $this->error('Unauthorized to save checklist progress.', 401);
            }

            // Sync checklist items
            $matchAttrs = ['element_id' => $element->id];
            $updateValues = ['checked_items' => $checkedIndexes];

            if ($user) {
                $matchAttrs['user_id'] = $user->id;
            } else {
                $matchAttrs['guest_device_id'] = $guestDevice->id;
                $guestDevice->markActivity();
            }

            LearningChecklistProgress::updateOrCreate(
                $matchAttrs,
                $updateValues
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
     * Get the resolved guest device from the validated middleware.
     * Returns null for authenticated users or when no guest headers are present.
     */
    private function getGuestDevice(Request $request): ?GuestDevice
    {
        return $request->input('_guest_device');
    }

    /* ------------------------------------------------------------------
     * Guest progress helpers
     * ----------------------------------------------------------------*/

    /**
     * Load learning progress for the current user/guest context.
     *
     * Priority:
     *   1. Authenticated user → by user_id
     *   2. Guest (middleware-validated) → by guest_device_id
     *
     * @param  \App\Models\User|null  $user
     * @param  \Illuminate\Http\Request $request
     * @param  \Illuminate\Support\Collection|array $learningIds
     * @return \Illuminate\Support\Collection<int, \App\Models\LearningUserProgress>
     */
    private function loadGuestProgress($user, Request $request, $learningIds): \Illuminate\Support\Collection
    {
        $learningIds = $learningIds instanceof \Illuminate\Support\Collection
            ? $learningIds->toArray()
            : (array) $learningIds;

        if (empty($learningIds)) {
            return collect();
        }

        $query = LearningUserProgress::whereIn('learning_id', $learningIds);

        if ($user) {
            $query->where('user_id', $user->id);
        } else {
            $guestDevice = $this->getGuestDevice($request);
            if ($guestDevice) {
                $query->where('guest_device_id', $guestDevice->id);
            } else {
                return collect();
            }
        }

        return $query->get()->keyBy('learning_id');
    }

    /**
     * Load checklist progress for the current user/guest context.
     *
     * @see loadGuestProgress() for priority logic.
     *
     * @param  \App\Models\User|null  $user
     * @param  \Illuminate\Http\Request $request
     * @param  \Illuminate\Support\Collection|array $elementIds
     * @return \Illuminate\Support\Collection<int, \App\Models\LearningChecklistProgress>
     */
    private function loadGuestChecklistProgress($user, Request $request, $elementIds): \Illuminate\Support\Collection
    {
        $elementIds = $elementIds instanceof \Illuminate\Support\Collection
            ? $elementIds->toArray()
            : (array) $elementIds;

        if (empty($elementIds)) {
            return collect();
        }

        $query = LearningChecklistProgress::whereIn('element_id', $elementIds);

        if ($user) {
            $query->where('user_id', $user->id);
        } else {
            $guestDevice = $this->getGuestDevice($request);
            if ($guestDevice) {
                $query->where('guest_device_id', $guestDevice->id);
            } else {
                return collect();
            }
        }

        return $query->get()->keyBy('element_id');
    }
}
