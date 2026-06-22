<?php

namespace App\Http\Controllers\Web\Backend\GuestAccess;

use App\Http\Controllers\Controller;
use App\Models\EarTrainingLevel;
use App\Models\GuestAccessSetting;
use App\Models\GuestActivityLog;
use App\Models\Learning;
use App\Models\LearningGroup;
use App\Models\User;
use App\Services\ContentAccessConfig;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GuestAccessController extends Controller
{
    /**
     * Display the guest access settings page.
     */
    public function index(): View
    {
        // Current settings
        $settings = [
            'free_limit_lesson'                 => GuestAccessSetting::getInt('free_limit_lesson', 5),
            'free_limit_core_theory'            => GuestAccessSetting::getInt('free_limit_core_theory', 4),
            'free_limit_fnh_architecture'       => GuestAccessSetting::getInt('free_limit_fnh_architecture', 1),
            'free_limit_advanced_insight'       => GuestAccessSetting::getInt('free_limit_advanced_insight', 0),
            'free_ear_training_beginner_levels'     => GuestAccessSetting::getInt('free_ear_training_beginner_levels', 2),
            'free_ear_training_intermediate_levels' => GuestAccessSetting::getInt('free_ear_training_intermediate_levels', 0),
            'free_ear_training_advanced_levels'     => GuestAccessSetting::getInt('free_ear_training_advanced_levels', 0),
            'hidden_categories'                 => GuestAccessSetting::getArray('hidden_categories', ['advanced_insight']),
        ];

        // Overview stats — single aggregation query (replaces 3 queries)
        $userStats = \DB::selectOne("
            SELECT
                COUNT(*) as total_users,
                SUM(CASE WHEN subscription_tier = 'free' OR subscription_tier IS NULL THEN 1 ELSE 0 END) as free_users
            FROM users WHERE role != 'Admin'
        ");
        $totalUsers      = (int) $userStats->total_users;
        $freeUsers       = (int) $userStats->free_users;
        $subscribedUsers = $totalUsers - $freeUsers;
        $guestSessionsToday = GuestActivityLog::today()->guests()
            ->distinct('session_id')->count('session_id');

        // Content counts
        $totalLearnings = Learning::where('is_published', true)
            ->whereIn('status', ['active', 'coming_soon'])->count();

        // All learnings for the per-item control table
        $learnings = Learning::where('is_published', true)
            ->whereIn('status', ['active', 'coming_soon'])
            ->orderBy('category')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        // All ear training levels
        $earTrainingLevels = EarTrainingLevel::orderBy('level')
            ->orderBy('id')
            ->get();

        // Case Study groups with premium status
        $caseStudyGroups = LearningGroup::where('category', 'case_study')
            ->orderBy('id')
            ->get();

        // FNH Architecture groups with premium status
        $fnhArchitectureGroups = LearningGroup::where('category', 'fnh_architecture')
            ->orderBy('id')
            ->get();

        // Available categories
        $categories = [
            'lesson'           => 'Lessons',
            'core_theory'      => 'Core Theory',
            'case_study'       => 'Case Studies',
            'fnh_architecture' => 'FNH Architecture',
            'advanced_insight' => 'Advanced Insights',
        ];

        return view('backend.layouts.guest-access.index', compact(
            'settings',
            'totalUsers',
            'freeUsers',
            'subscribedUsers',
            'guestSessionsToday',
            'totalLearnings',
            'learnings',
            'earTrainingLevels',
            'categories',
            'caseStudyGroups',
            'fnhArchitectureGroups'
        ));
    }

    /**
     * Update guest access settings.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'free_limit_lesson'                 => 'required|integer|min:0|max:100',
            'free_limit_core_theory'            => 'required|integer|min:0|max:100',

            'free_limit_advanced_insight'       => 'required|integer|min:0|max:100',
            // Ear training toggles — validated via has() in the save logic below
            // (checkboxes are not sent when unchecked)
            'hidden_categories'                 => 'nullable|array',
            'hidden_categories.*'               => 'string|in:lesson,core_theory,case_study,fnh_architecture,advanced_insight',
            'group_premium'                     => 'nullable|array',
            'group_premium.*'                   => 'boolean',
            'group_premium_fnh'                 => 'nullable|array',
            'group_premium_fnh.*'               => 'boolean',
        ]);

        try {
            // Save each limit setting
            $limitKeys = [
                'free_limit_lesson',
                'free_limit_core_theory',
                'free_limit_advanced_insight',
            ];

            foreach ($limitKeys as $key) {
                GuestAccessSetting::set($key, (string) $validated[$key]);
            }

            // Ear training toggle settings (checkboxes — not sent when unchecked → 0)
            foreach (['free_ear_training_beginner_levels', 'free_ear_training_intermediate_levels', 'free_ear_training_advanced_levels'] as $key) {
                GuestAccessSetting::set($key, $request->has($key) ? '1' : '0');
            }

            // Save case study group-level premium toggles
            // Reset all groups first (unchecked checkboxes aren't submitted)
            LearningGroup::where('category', 'case_study')->update(['is_premium' => false]);

            if ($request->has('group_premium')) {
                foreach ($request->input('group_premium') as $groupId => $isPremium) {
                    $group = LearningGroup::find((int) $groupId);
                    if ($group && $group->category === 'case_study') {
                        $group->update(['is_premium' => true]);
                    }
                }
            }

            // Save FNH Architecture group-level premium toggles
            LearningGroup::where('category', 'fnh_architecture')->update(['is_premium' => false]);

            if ($request->has('group_premium_fnh')) {
                foreach ($request->input('group_premium_fnh') as $groupId => $isPremium) {
                    $group = LearningGroup::find((int) $groupId);
                    if ($group && $group->category === 'fnh_architecture') {
                        $group->update(['is_premium' => true]);
                    }
                }
            }

            // Save hidden categories (array → JSON)
            GuestAccessSetting::set(
                'hidden_categories',
                $validated['hidden_categories'] ?? []
            );

            // Clear all caches to ensure changes take effect immediately
            GuestAccessSetting::clearCache();

            return redirect()->route('guest-access.index')
                ->with('t-success', 'Guest access settings updated successfully.');
        } catch (\Exception $e) {
            return redirect()->route('guest-access.index')
                ->with('t-error', 'Failed to update settings: ' . $e->getMessage());
        }
    }

    /**
     * AJAX: Toggle guest accessibility for an individual item.
     */
    public function toggleItem(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'type'  => 'required|in:learning,ear_training',
            'id'    => 'required|integer',
            'value' => 'required|in:null,true,false',
        ]);

        try {
            $newValue = match ($validated['value']) {
                'null'  => null,
                'true'  => true,
                'false' => false,
            };

            if ($validated['type'] === 'learning') {
                $item = Learning::findOrFail($validated['id']);
            } else {
                $item = EarTrainingLevel::findOrFail($validated['id']);
            }

            $item->is_guest_accessible = $newValue;
            $item->save();

            return response()->json([
                'success' => true,
                'message' => 'Guest access updated for: ' . ($item->title ?? $item->level),
                'value'   => $newValue,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * AJAX: Get content preview — what guests currently see.
     */
    public function contentPreview(): JsonResponse
    {
        $learnings = Learning::where('is_published', true)
            ->whereIn('status', ['active', 'coming_soon'])
            ->orderBy('category')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $categoryPositions = [];
        $learningsPreview = $learnings->map(function (Learning $learning) use (&$categoryPositions) {
            $cat = $learning->category;
            $categoryPositions[$cat] = ($categoryPositions[$cat] ?? 0) + 1;
            $position = $categoryPositions[$cat];

            $access = ContentAccessConfig::isLearningAccessible($learning, null, $position);

            return [
                'id'                  => $learning->id,
                'title'               => $learning->title,
                'category'            => $learning->category,
                'sort_order'          => $learning->sort_order,
                'position'            => $position,
                'is_locked'           => $access['is_locked'],
                'lock_reason'         => $access['lock_reason'],
                'is_guest_accessible' => $access['is_guest_accessible'],
                'is_hidden'           => $access['is_hidden'],
                'admin_override'      => $learning->is_guest_accessible,
            ];
        });

        // Ear Training Levels preview
        $levels = EarTrainingLevel::orderBy('level')->orderBy('id')->get();
        $difficultyPositions = [];
        $levelsPreview = $levels->map(function (EarTrainingLevel $level) use (&$difficultyPositions) {
            $diff = strtolower($level->level ?? '');
            $difficultyPositions[$diff] = ($difficultyPositions[$diff] ?? 0) + 1;
            $position = $difficultyPositions[$diff];

            $access = ContentAccessConfig::isEarTrainingLevelAccessible($level, null, $position);

            return [
                'id'                  => $level->id,
                'level'               => $level->level,
                'short_description'   => $level->short_description,
                'position'            => $position,
                'is_locked'           => $access['is_locked'],
                'lock_reason'         => $access['lock_reason'],
                'is_guest_accessible' => $access['is_guest_accessible'],
                'hide_sublisting'     => $access['hide_sublisting'],
                'admin_override'      => $level->is_guest_accessible,
            ];
        });

        return response()->json([
            'learnings'           => $learningsPreview,
            'ear_training_levels' => $levelsPreview,
        ]);
    }
}
