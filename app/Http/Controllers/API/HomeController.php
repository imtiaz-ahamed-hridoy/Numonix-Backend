<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\HomeModule;
use App\Models\Learning;
use App\Models\LearningUserProgress;
use App\Services\ContentAccessConfig;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    use ApiResponse;

    /**
     * GET /api/home
     *
     * Returns the home page data:
     *  - greeting (time-based)
     *  - headline
     *  - continue_learning (hero card for returning users)
     *  - modules (list of module cards with lock status)
     */
    public function index(Request $request)
    {
        try {
            $user = auth('sanctum')->user();
            $guestDevice = $user ? null : $this->getGuestDevice($request);
            $tier = ContentAccessConfig::resolveUserTier($user);

            // ── Greeting ─────────────────────────────────────────────────
            $hour = (int) now()->format('H');
            if ($hour < 12) {
                $greeting = 'Good morning';
            } elseif ($hour < 17) {
                $greeting = 'Good afternoon';
            } else {
                $greeting = 'Good evening';
            }

            // ── Continue Learning (authenticated users and guests) ───────
            $continueLearning = null;
            $continueLearningModuleKey = null;

            if ($user || $guestDevice) {
                $continueLearning = $this->buildContinueLearning($user, $guestDevice);
                if ($continueLearning) {
                    $continueLearningModuleKey = $continueLearning['module_key'] ?? null;
                }
            }

            // ── Modules ──────────────────────────────────────────────────
            $modules = HomeModule::active()->ordered()->get();

            $formattedModules = $modules
                ->map(function (HomeModule $module) use ($user, $guestDevice) {
                    return $this->formatModule($module, $user, $guestDevice);
                })
                ->all();

            // Total count includes the continue_learning module
            $totalModules = $modules->count();

            return $this->success('Home page loaded.', [
                'greeting'          => $greeting,
                'headline'          => 'Ready to practise?',
                'continue_learning' => $continueLearning,
                'modules_label'     => 'Explore Modules',
                'modules_count'     => $totalModules,
                'modules'           => $formattedModules,
            ]);
        } catch (\Exception $e) {
            return $this->error('Failed to load home page.', 500);
        }
    }

    /* ------------------------------------------------------------------
     * Continue Learning hero
     * ----------------------------------------------------------------*/

    /**
     * Find the user's latest in-progress lesson to show in the hero card.
     *
     * Priority 1: Resume an in-progress learning (started but not completed).
     *   - progress_percent = pages viewed ÷ total pages  (within this learning)
     *   - subtitle = "<ItemLabel> <position> of <totalInCategory>"
     *
     * Priority 2: Start the next unstarted learning after completed ones.
     *   - progress_percent = completed items ÷ total items  (category progress)
     *   - subtitle = "<ItemLabel> <position> of <totalInCategory>"
     */
    private function buildContinueLearning($user, $guestDevice = null): ?array
    {
        if (!$user && !$guestDevice) {
            return null;
        }

        if ($user) {
            $allProgress = LearningUserProgress::where('user_id', $user->id)
                ->get()
                ->keyBy('learning_id');
        } else {
            $allProgress = LearningUserProgress::where('guest_device_id', $guestDevice->id)
                ->get()
                ->keyBy('learning_id');
        }

        // New user — no progress at all
        if ($allProgress->isEmpty()) {
            return null;
        }

        $completedLearningIds = $allProgress
            ->filter(fn($p) => $p->is_completed)
            ->keys()
            ->toArray();

        $categoryLabels = [
            'lesson'           => 'Learn Lesson',
            'core_theory'      => 'Core Theory',
            'case_study'       => 'Case Study Analysis',
            'fnh_architecture' => 'FNH Architecture',
            'advanced_insight' => 'Advanced Insights',
        ];

        // Per-category singular label used in "Lesson X of Y" subtitle
        $itemLabels = [
            'lesson'           => 'Lesson',
            'core_theory'      => 'Chapter',
            'case_study'       => 'Study',
            'fnh_architecture' => 'Module',
            'advanced_insight' => 'Insight',
        ];

        $accentColors = [
            'lesson'           => '#2457E6',
            'core_theory'      => '#0877B8',
            'case_study'       => '#8B5CF6',
            'fnh_architecture' => '#F59E0B',
            'advanced_insight' => '#C40E46',
        ];

        /*
    |--------------------------------------------------------------------------
    | Priority 1: Resume an in-progress learning
    |--------------------------------------------------------------------------
    */
        $inProgressRecord = $allProgress
            ->filter(fn($p) => !$p->is_completed && (int) $p->last_viewed_page > 0)
            ->sortByDesc('updated_at')
            ->first();

        if ($inProgressRecord) {
            $learning = Learning::where('id', $inProgressRecord->learning_id)
                ->where('is_published', true)
                ->where('status', 'active')
                ->first();

            if ($learning) {
                $category = $learning->category;

                $allInCategory = Learning::where('category', $category)
                    ->where('is_published', true)
                    ->where('status', 'active')
                    ->orderBy('id')
                    ->get();

                $totalInCategory = $allInCategory->count();

                // 1-based position of this learning within its category
                $positionIndex = $allInCategory->search(fn($item) => $item->id === $learning->id);
                $position = ($positionIndex === false) ? 1 : $positionIndex + 1;

                // Progress percent = pages viewed ÷ total pages IN THIS LEARNING
                $totalPages   = $learning->pages()->count();
                $lastViewedPage = (int) $inProgressRecord->last_viewed_page;
                $progressPercent = ($totalPages > 0 && $lastViewedPage > 0)
                    ? (int) min(100, round(($lastViewedPage / $totalPages) * 100))
                    : 0;

                $itemLabel = $itemLabels[$category] ?? 'Lesson';

                return [
                    'label'             => 'CONTINUE LEARNING',
                    'learning_id'       => $learning->id,
                    'title'             => $categoryLabels[$category] ?? ucwords(str_replace('_', ' ', $category)),
                    'subtitle'          => $itemLabel . ' ' . $position . ' of ' . $totalInCategory,
                    'progress_percent'  => $progressPercent,
                    'accent_color'      => $accentColors[$category] ?? '#2457E6',
                    'module_key'        => $category,
                    'continue_route'    => '/learnings/show/' . $learning->id,
                    'learning_title'    => $learning->title,
                    'learning_slug'     => $learning->slug,
                    'last_viewed_page'  => $lastViewedPage ?: 1,
                    'total_pages'       => $totalPages,
                    'all_lessons_route' => $this->categoryRoute($category),
                ];
            }
        }

        /*
    |--------------------------------------------------------------------------
    | Priority 2: Start the next unstarted learning after completed lessons
    |--------------------------------------------------------------------------
    */
        $categories = [
            'lesson',
            'case_study',
            'core_theory',
            'fnh_architecture',
            'advanced_insight',
        ];

        foreach ($categories as $category) {
            $allInCategory = Learning::where('category', $category)
                ->where('is_published', true)
                ->where('status', 'active')
                ->orderBy('id')
                ->get();

            if ($allInCategory->isEmpty()) {
                continue;
            }

            $nextLearning = $allInCategory->first(
                fn($learning) => !in_array($learning->id, $completedLearningIds)
            );

            // All items in this category are done — move to next category
            if (!$nextLearning) {
                continue;
            }

            $totalInCategory = $allInCategory->count();

            // 1-based position of the next learning
            $positionIndex = $allInCategory->search(fn($item) => $item->id === $nextLearning->id);
            $position = ($positionIndex === false) ? 1 : $positionIndex + 1;

            // Category-level progress = completed ÷ total for this category
            $completedInCategory = $allInCategory
                ->whereIn('id', $completedLearningIds)
                ->count();

            $progressPercent = $totalInCategory > 0
                ? (int) round(($completedInCategory / $totalInCategory) * 100)
                : 0;

            $itemLabel = $itemLabels[$category] ?? 'Lesson';

            return [
                'label'             => 'START LEARNING',
                'learning_id'       => $nextLearning->id,
                'title'             => $categoryLabels[$category] ?? ucwords(str_replace('_', ' ', $category)),
                'subtitle'          => $itemLabel . ' ' . $position . ' of ' . $totalInCategory,
                'progress_percent'  => $progressPercent,
                'accent_color'      => $accentColors[$category] ?? '#2457E6',
                'module_key'        => $category,
                'continue_route'    => '/learnings/show/' . $nextLearning->id,
                'learning_title'    => $nextLearning->title,
                'learning_slug'     => $nextLearning->slug,
                'last_viewed_page'  => 1,
                'total_pages'       => $nextLearning->pages()->count(),
                'all_lessons_route' => $this->categoryRoute($category),
            ];
        }

        return null;
    }

    /* ------------------------------------------------------------------
     * Module formatter
     * ----------------------------------------------------------------*/

    /**
     * Format a module for the API response with lock status.
     *
     * Uses a hybrid approach:
     *  - If module has is_premium = true → locked for tier_1 users
     *  - For learning_category modules, also checks ContentAccessConfig
     */
    private function formatModule(HomeModule $module, $user, $guestDevice = null): array
    {
        $access = ContentAccessConfig::isHomeModuleAccessible((bool) $module->is_premium, $user);
        $isLocked = $access['is_locked'];
        $lockReason = $access['lock_reason'];
        $badgeText = $module->badge_text;
        if ($module->module_type === 'learning_category') {
            $dynamicBadge = $this->dynamicBadgeText($module, $user, $guestDevice);
            if ($dynamicBadge) {
                $badgeText = $dynamicBadge;
            }
        }

        return [
            'id'           => $module->id,
            'title'        => $module->title,
            'description'  => $module->description,
            'icon'         => $module->icon_url,
            'badge_text'   => $badgeText,
            'cta_text'     => $isLocked ? 'Unlock Membership' : $module->cta_text,
            'module_type'  => $module->module_type,
            'module_key'   => $module->module_key,
            'is_locked'    => $isLocked,
            'lock_reason'  => $lockReason,
            // Navigation route for CTA button
            'route'        => $this->moduleRoute($module),
        ];
    }

    /**
     * Generate dynamic badge text based on user progress (or 1 for guests).
     */
    private function dynamicBadgeText(HomeModule $module, $user, $guestDevice = null): ?string
    {
        $categoryKey = $module->module_key;

        // ONLY append the dynamic progress count for the 'lesson' category.
        if ($categoryKey !== 'lesson') {
            return null;
        }

        $totalInCategory = Learning::where('category', $categoryKey)
            ->where('is_published', true)
            ->whereIn('status', ['active', 'coming_soon'])
            ->count();

        // If no published items, just return null so it falls back to the static badge text
        if ($totalInCategory === 0) {
            return null;
        }

        $completedCount = 0;
        if ($user) {
            $completedCount = LearningUserProgress::where('user_id', $user->id)
                ->where('is_completed', true)
                ->whereHas('learning', fn($q) => $q->where('category', $categoryKey))
                ->count();
        } elseif ($guestDevice) {
            $completedCount = LearningUserProgress::where('guest_device_id', $guestDevice->id)
                ->where('is_completed', true)
                ->whereHas('learning', fn($q) => $q->where('category', $categoryKey))
                ->count();
        }

        $currentPosition = $completedCount + 1;
        if ($currentPosition > $totalInCategory) {
            $currentPosition = $totalInCategory; // All done
        }

        // Use the badge_text from the database (editable in Admin Dashboard)
        $label = $module->badge_text ?: 'Lesson';

        return $label . ' ' . $currentPosition . ' of ' . $totalInCategory;
    }



    /**
     * Get the validated guest device from the middleware.
     */
    private function getGuestDevice(Request $request): ?\App\Models\GuestDevice
    {
        return $request->input('_guest_device');
    }

    /**
     * Map a learning category key to its API listing route.
     */
    private function categoryRoute(string $category): string
    {
        $routes = [
            'lesson'           => '/learnings/lessons',
            'core_theory'      => '/learnings/core-theory',
            'case_study'       => '/learnings/case-studies',
            'fnh_architecture' => '/learnings/fnh-architecture',
            'advanced_insight' => '/learnings/advanced-insights',
        ];

        return $routes[$category] ?? '/learnings';
    }

    /**
     * Determine the navigation route for a home module's CTA button.
     */
    private function moduleRoute(HomeModule $module): ?string
    {
        if ($module->module_type === 'learning_category') {
            return $this->categoryRoute($module->module_key);
        }

        if ($module->module_type === 'ear_training') {
            return '/ear-training/levels';
        }

        // External modules have no in-app route
        return null;
    }
}
