<?php

namespace App\Http\Controllers\API\UserProgress;

use App\Http\Controllers\Controller;
use App\Models\EarTrainingLevel;
use App\Models\EarTrainingQuizAttempt;
use App\Models\Learning;
use App\Models\LearningUserProgress;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserProgressController extends Controller
{
    use ApiResponse;

    /**
     * GET /api/user/progress
     *
     * Returns the full "Your Progress" screen payload matching the Flutter UI:
     *  - summary card (total %, lessons fraction + %, ear training fraction + %)
     *  - lessons section (per-learning progress)
     *  - ear_training section (per-level progress)
     */
    public function __invoke(Request $request): JsonResponse
    {
        $user = auth()->user();
        $userId = $user->id;
        $isSubscribed = $user->hasActiveSubscription();

        // ─── Lessons Progress ──────────────────────────────────────────────
        $learnings = Learning::where('is_published', true)
            ->whereIn('status', ['active', 'coming_soon'])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $completedLearningIds = LearningUserProgress::where('user_id', $userId)
            ->where('is_completed', true)
            ->pluck('learning_id')
            ->toArray();

        // Track per-learning progress for the list — grouped by category
        $totalLessons = $learnings->count();
        $completedLessons = 0;

        // Category definitions matching the Flutter UI
        $categoryConfig = [
            'lesson'           => ['title' => 'Lessons',           'icon' => 'book',         'items' => [], 'completed' => 0, 'total' => 0],
            'core_theory'      => ['title' => 'Core Theory',       'icon' => 'lightbulb',    'items' => [], 'completed' => 0, 'total' => 0],
            'advanced_insight' => ['title' => 'Advanced Insights',  'icon' => 'insights',     'items' => [], 'completed' => 0, 'total' => 0],
        ];

        foreach ($learnings as $learning) {
            $cat = $learning->category;
            if (!isset($categoryConfig[$cat])) continue;

            $categoryConfig[$cat]['total']++;
            $itemIndex = $categoryConfig[$cat]['total'];

            $isCompleted = in_array($learning->id, $completedLearningIds);

            if ($isCompleted) {
                $completedLessons++;
                $categoryConfig[$cat]['completed']++;
                $progressPercent = 100;
                $state = 'completed';
                $subtitle = $categoryConfig[$cat]['title'] . ' ' . $itemIndex . ' -- Complete';
            } else {
                $hasProgress = LearningUserProgress::where('user_id', $userId)
                    ->where('learning_id', $learning->id)
                    ->exists();

                if ($hasProgress) {
                    $totalPages = $learning->pages()->count();
                    $progressPercent = $totalPages > 0 ? round((1 / $totalPages) * 100) : 0;
                    $state = 'in_progress';
                    $subtitle = $categoryConfig[$cat]['title'] . ' ' . $itemIndex . ' -- In Progress';
                } else {
                    $progressPercent = 0;
                    $state = 'not_started';
                    $subtitle = $categoryConfig[$cat]['title'] . ' ' . $itemIndex . ' -- Not started';
                }
            }

            $categoryConfig[$cat]['items'][] = [
                'id'                  => $learning->id,
                'title'               => $learning->title,
                'subtitle'            => $subtitle,
                'progress_percentage' => $progressPercent,
                'state'               => $state,
                'is_premium'          => (bool) $learning->is_premium,
                'is_locked'           => $learning->is_premium && !$isSubscribed,
            ];
        }

        // Build categories array for response
        $categories = [];
        foreach ($categoryConfig as $key => $config) {
            $categories[] = [
                'key'       => $key,
                'title'     => $config['title'],
                'icon'      => $config['icon'],
                'subtitle'  => $config['completed'] . ' of ' . $config['total'] . ' completed',
                'completed' => $config['completed'],
                'total'     => $config['total'],
                'items'     => $config['items'],
            ];
        }

        $lessonsPercent = $totalLessons > 0
            ? round(($completedLessons / $totalLessons) * 100)
            : 0;

        // ─── Ear Training Progress ─────────────────────────────────────────
        $levels = EarTrainingLevel::where('status', 'published')
            ->orderBy('id')
            ->get();

        $userAttempts = EarTrainingQuizAttempt::where('user_id', $userId)->get();

        $totalExercisesOverall = 0;
        $completedExercisesOverall = 0;
        $earTrainingItems = [];
        $activeEarTrainingLevel = null;

        foreach ($levels as $level) {
            $levelQuizzes = $level->quizzes()->where('status', 'published')->get();
            $levelQuizIds = $levelQuizzes->pluck('id')->toArray();

            // Count total exercises in this level
            $totalExercises = 0;
            foreach ($levelQuizzes as $quiz) {
                $totalExercises += $quiz->questions()->count();
            }
            $totalExercisesOverall += $totalExercises;

            // Count completed exercises in this level
            $exercisesCompleted = 0;
            $levelAttempts = $userAttempts->whereIn('ear_training_quiz_id', $levelQuizIds);
            foreach ($levelAttempts as $attempt) {
                $exercisesCompleted += count($attempt->answered_question_ids ?? []);
            }
            $completedExercisesOverall += $exercisesCompleted;

            // Determine state
            $isPremium = (bool) $level->is_premium;
            $isLocked = $isPremium && !$isSubscribed;

            if ($isLocked) {
                $state = 'locked';
                $subtitle = 'Locked';
                $progressPercent = 0;
            } elseif ($exercisesCompleted >= $totalExercises && $totalExercises > 0) {
                $state = 'completed';
                $subtitle = $exercisesCompleted . ' / ' . $totalExercises . ' exercises';
                $progressPercent = 100;
            } elseif ($exercisesCompleted > 0) {
                $state = 'in_progress';
                $subtitle = $exercisesCompleted . ' / ' . $totalExercises . ' exercises';
                $progressPercent = $totalExercises > 0 ? round(($exercisesCompleted / $totalExercises) * 100) : 0;
                if (!$activeEarTrainingLevel) {
                    $activeEarTrainingLevel = ucfirst($level->level) . ' level in progress';
                }
            } else {
                $state = 'not_started';
                $subtitle = 'Not started';
                $progressPercent = 0;
            }

            $earTrainingItems[] = [
                'id'                  => $level->id,
                'title'               => ucfirst($level->level),
                'subtitle'            => $subtitle,
                'progress_percentage' => $progressPercent,
                'state'               => $state,
                'is_premium'          => $isPremium,
                'is_locked'           => $isLocked,
            ];
        }

        $earTrainingPercent = $totalExercisesOverall > 0
            ? round(($completedExercisesOverall / $totalExercisesOverall) * 100)
            : 0;

        // ─── Overall Summary ───────────────────────────────────────────────
        $totalItems = $totalLessons + $totalExercisesOverall;
        $totalCompleted = $completedLessons + $completedExercisesOverall;
        $overallPercent = $totalItems > 0
            ? round(($totalCompleted / $totalItems) * 100)
            : 0;

        // ─── Final Response ────────────────────────────────────────────────
        return $this->success('User progress fetched successfully.', [
            'summary' => [
                'total_percentage' => $overallPercent,
                'learnings'        => [
                    'completed'  => $completedLessons,
                    'total'      => $totalLessons,
                    'fraction'   => $completedLessons . '/' . $totalLessons,
                    'percentage' => $lessonsPercent,
                ],
                'ear_training'     => [
                    'completed'  => $completedExercisesOverall,
                    'total'      => $totalExercisesOverall,
                    'fraction'   => $completedExercisesOverall . '/' . $totalExercisesOverall,
                    'percentage' => $earTrainingPercent,
                ],
            ],
            'learnings' => [
                'title'      => 'Learnings',
                'icon'       => 'book',
                'subtitle'   => $completedLessons . ' of ' . $totalLessons . ' learnings completed',
                'categories' => $categories,
            ],
            'ear_training' => [
                'title'    => 'Ear Training',
                'icon'     => 'headphones',
                'subtitle' => $activeEarTrainingLevel ?? 'Not started',
                'items'    => $earTrainingItems,
            ],
        ]);
    }
}
