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

            // ── Continue Learning (authenticated users only) ─────────────
            $continueLearning = null;
            $continueLearningModuleKey = null;

            if ($user) {
                $continueLearning = $this->buildContinueLearning($user);
                if ($continueLearning) {
                    $continueLearningModuleKey = $continueLearning['module_key'] ?? null;
                }
            }

            // ── Modules ──────────────────────────────────────────────────
            $modules = HomeModule::active()->ordered()->get();

            $formattedModules = $modules
                ->filter(function (HomeModule $module) use ($continueLearningModuleKey) {
                    // Exclude the module that's shown in continue_learning hero
                    if ($continueLearningModuleKey && $module->module_key === $continueLearningModuleKey) {
                        return false;
                    }
                    return true;
                })
                ->values()
                ->map(function (HomeModule $module) use ($user, $tier) {
                    return $this->formatModule($module, $user, $tier);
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
     */
    private function buildContinueLearning($user): ?array
    {
        // Get all user progress records
        $allProgress = LearningUserProgress::where('user_id', $user->id)->get()->keyBy('learning_id');
        $completedLearningIds = $allProgress->filter(fn($p) => $p->is_completed)->keys()->toArray();

        $categoryLabels = [
            'lesson'           => 'Learn Lesson',
            'core_theory'      => 'Core Theory',
            'case_study'       => 'Case Study Analysis',
            'fnh_architecture' => 'FNH Architecture',
            'advanced_insight' => 'Advanced Insights',
        ];

        $accentColors = [
            'lesson'           => '#2457E6',
            'core_theory'      => '#0877B8',
            'case_study'       => '#8B5CF6',
            'fnh_architecture' => '#F59E0B',
            'advanced_insight' => '#C40E46',
        ];

        // ── Priority 1: Find in-progress learning (viewed but NOT completed) ──
        $inProgressRecord = $allProgress
            ->filter(fn($p) => !$p->is_completed && $p->last_viewed_page > 0)
            ->sortByDesc('updated_at')
            ->first();

        if ($inProgressRecord) {
            $learning = Learning::find($inProgressRecord->learning_id);
            if ($learning && $learning->is_published && $learning->status === 'active') {
                $category = $learning->category;
                $allInCategory = Learning::where('category', $category)
                    ->where('is_published', true)->where('status', 'active')
                    ->orderBy('sort_order')->orderBy('id')->get();

                $totalInCategory = $allInCategory->count();
                $completedInCategory = $allInCategory->whereIn('id', $completedLearningIds)->count();
                $position = $allInCategory->search(fn($l) => $l->id === $learning->id) + 1;
                $progressPercent = $totalInCategory > 0
                    ? (int) round(($completedInCategory / $totalInCategory) * 100) : 0;

                $totalPages = $learning->pages()->count();

                return [
                    'label'             => 'CONTINUE LEARNING',
                    'learning_id'       => $learning->id,
                    'title'             => $categoryLabels[$category] ?? ucwords(str_replace('_', ' ', $category)),
                    'subtitle'          => 'Lesson ' . $position . ' of ' . $totalInCategory,
                    'progress_percent'  => $progressPercent,
                    'accent_color'      => $accentColors[$category] ?? '#2457E6',
                    'module_key'        => $category,
                    'continue_route'    => '/learnings/show/' . $learning->id,
                    'learning_title'    => $learning->title,
                    'learning_slug'     => $learning->slug,
                    'last_viewed_page'  => $inProgressRecord->last_viewed_page,
                    'total_pages'       => $totalPages,
                    'all_lessons_route' => $this->categoryRoute($category),
                ];
            }
        }

        // ── Priority 2: Find next uncompleted learning ──────────────────────
        $categories = ['lesson', 'case_study', 'core_theory', 'fnh_architecture', 'advanced_insight'];

        // If user completed something, prioritize that category
        $lastCompleted = $allProgress
            ->filter(fn($p) => $p->is_completed)
            ->sortByDesc('updated_at')
            ->first();

        if ($lastCompleted) {
            $lastLearning = Learning::find($lastCompleted->learning_id);
            if ($lastLearning) {
                $categories = array_unique(array_merge([$lastLearning->category], $categories));
            }
        }

        foreach ($categories as $category) {
            $allInCategory = Learning::where('category', $category)
                ->where('is_published', true)->where('status', 'active')
                ->orderBy('sort_order')->orderBy('id')->get();

            if ($allInCategory->isEmpty()) continue;

            $totalInCategory = $allInCategory->count();
            $completedInCategory = $allInCategory->whereIn('id', $completedLearningIds)->count();

            $nextLearning = $allInCategory->first(fn($l) => !in_array($l->id, $completedLearningIds));
            if (!$nextLearning) continue;

            $position = $allInCategory->search(fn($l) => $l->id === $nextLearning->id) + 1;
            $progressPercent = $totalInCategory > 0
                ? (int) round(($completedInCategory / $totalInCategory) * 100) : 0;

            $totalPages = $nextLearning->pages()->count();

            return [
                'label'             => $completedInCategory > 0 ? 'CONTINUE LEARNING' : 'START LEARNING',
                'learning_id'       => $nextLearning->id,
                'title'             => $categoryLabels[$category] ?? ucwords(str_replace('_', ' ', $category)),
                'subtitle'          => 'Lesson ' . $position . ' of ' . $totalInCategory,
                'progress_percent'  => $progressPercent,
                'accent_color'      => $accentColors[$category] ?? '#2457E6',
                'module_key'        => $category,
                'continue_route'    => '/learnings/show/' . $nextLearning->id,
                'learning_title'    => $nextLearning->title,
                'learning_slug'     => $nextLearning->slug,
                'last_viewed_page'  => 1,
                'total_pages'       => $totalPages,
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
     *  - If module has is_premium = true → locked for free users
     *  - For learning_category modules, also checks ContentAccessConfig
     */
    private function formatModule(HomeModule $module, $user, string $tier): array
    {
        $isLocked = false;
        $lockReason = null;

        if ($tier === 'free') {
            // Simple premium check — admin controls this toggle
            if ($module->is_premium) {
                $isLocked = true;
                $lockReason = 'subscription_required';
            }
        }

        // Dynamic badge text for learning_category modules
        $badgeText = $module->badge_text;
        if ($module->module_type === 'learning_category' && $user) {
            $dynamicBadge = $this->dynamicBadgeText($module->module_key, $user);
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
            'badge_color'  => $module->badge_color,
            'cta_text'     => $isLocked ? 'Unlock Membership' : $module->cta_text,
            'accent_color' => $module->accent_color,
            'module_type'  => $module->module_type,
            'module_key'   => $module->module_key,
            'is_locked'    => $isLocked,
            'lock_reason'  => $lockReason,
            'sort_order'   => $module->sort_order,
            // Navigation route for CTA button
            'route'        => $this->moduleRoute($module),
        ];
    }

    /**
     * Generate dynamic badge text like "Lesson 4 of 29" based on user progress.
     */
    private function dynamicBadgeText(string $categoryKey, $user): ?string
    {
        $totalInCategory = Learning::where('category', $categoryKey)
            ->where('is_published', true)
            ->whereIn('status', ['active', 'coming_soon'])
            ->count();

        if ($totalInCategory === 0) {
            return null;
        }

        $completedCount = LearningUserProgress::where('user_id', $user->id)
            ->where('is_completed', true)
            ->whereHas('learning', fn($q) => $q->where('category', $categoryKey))
            ->count();

        $currentPosition = $completedCount + 1;
        if ($currentPosition > $totalInCategory) {
            $currentPosition = $totalInCategory; // All done
        }

        $categoryLabels = [
            'lesson'           => 'Lesson',
            'core_theory'      => 'Theory',
            'case_study'       => 'Study',
            'fnh_architecture' => 'Module',
            'advanced_insight' => 'Insight',
        ];

        $label = $categoryLabels[$categoryKey] ?? 'Item';

        return $label . ' ' . $currentPosition . ' of ' . $totalInCategory;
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
