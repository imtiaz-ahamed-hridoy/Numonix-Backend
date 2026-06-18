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
        // Find the latest learning with progress that is NOT completed
        $latestProgress = LearningUserProgress::where('user_id', $user->id)
            ->where('is_completed', false)
            ->latest('updated_at')
            ->first();

        if (!$latestProgress) {
            // Check if user has started any lesson at all — if not,
            // show the first available lesson as a "start" prompt
            $firstLesson = Learning::where('category', 'lesson')
                ->where('is_published', true)
                ->where('status', 'active')
                ->orderBy('sort_order', 'ASC')
                ->orderBy('id', 'ASC')
                ->first();

            if (!$firstLesson) {
                return null;
            }

            // Check if user already completed ALL lessons
            $completedCount = LearningUserProgress::where('user_id', $user->id)
                ->where('is_completed', true)
                ->whereHas('learning', fn($q) => $q->where('category', 'lesson'))
                ->count();

            $totalLessons = Learning::where('category', 'lesson')
                ->where('is_published', true)
                ->where('status', 'active')
                ->count();

            if ($completedCount >= $totalLessons && $totalLessons > 0) {
                return null; // All done
            }

            return [
                'learning_id'      => $firstLesson->id,
                'title'            => 'Learn Lesson',
                'subtitle'         => 'Lesson 1 of ' . $totalLessons,
                'progress_percent' => 0,
                'accent_color'     => '#2457E6',
                'module_key'       => 'lesson',
            ];
        }

        // Load the learning with progress
        $learning = Learning::find($latestProgress->learning_id);
        if (!$learning || !$learning->is_published) {
            return null;
        }

        // Calculate position and total in category
        $category = $learning->category;
        $totalInCategory = Learning::where('category', $category)
            ->where('is_published', true)
            ->whereIn('status', ['active', 'coming_soon'])
            ->count();

        $positionInCategory = Learning::where('category', $category)
            ->where('is_published', true)
            ->whereIn('status', ['active', 'coming_soon'])
            ->where(function ($q) use ($learning) {
                $q->where('sort_order', '<', $learning->sort_order)
                    ->orWhere(function ($q2) use ($learning) {
                        $q2->where('sort_order', $learning->sort_order)
                            ->where('id', '<=', $learning->id);
                    });
            })
            ->count();

        // Completed in category
        $completedInCategory = LearningUserProgress::where('user_id', $user->id)
            ->where('is_completed', true)
            ->whereHas('learning', fn($q) => $q->where('category', $category))
            ->count();

        $progressPercent = $totalInCategory > 0
            ? (int) round(($completedInCategory / $totalInCategory) * 100)
            : 0;

        // Map category to module display label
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

        return [
            'learning_id'      => $learning->id,
            'title'            => $categoryLabels[$category] ?? ucwords(str_replace('_', ' ', $category)),
            'subtitle'         => 'Lesson ' . $positionInCategory . ' of ' . $totalInCategory,
            'progress_percent' => $progressPercent,
            'accent_color'     => $accentColors[$category] ?? '#2457E6',
            'module_key'       => $category,
        ];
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
}
