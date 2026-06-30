<?php

namespace App\Http\Controllers\API\UserProgress;

use App\Http\Controllers\Controller;
use App\Models\EarTrainingLevel;
use App\Models\EarTrainingQuizAttempt;
use App\Models\GuestDevice;
use App\Models\Learning;
use App\Models\LearningUserProgress;
use App\Services\ContentAccessConfig;
use App\Traits\ApiResponse;
use App\Traits\GeneratesGuestFingerprint;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserProgressController extends Controller
{
    use ApiResponse;
    use GeneratesGuestFingerprint;

    /**
     * Resolve a GuestDevice from request headers if present.
     */
    private function resolveGuestDeviceFromRequest(Request $request): ?GuestDevice
    {
        $deviceId = $request->header('X-Guest-Device-Id');
        $token    = $request->header('X-Guest-Token');

        if (!$deviceId || !$token) {
            return null;
        }

        return GuestDevice::where('device_id', $deviceId)
            ->where('token', $token)
            ->unmigrated()
            ->first();
    }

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
        $user = auth('sanctum')->user();
        $userId = $user ? $user->id : null;
        $guestDevice = $user ? null : $this->resolveGuestDeviceFromRequest($request);

        // ─── Lessons Progress ──────────────────────────────────────────────
        $learnings = Learning::where('is_published', true)
            ->whereIn('status', ['active', 'coming_soon'])
            ->withCount('pages')  // Eliminates N+1 for page counts
            ->orderBy('id')
            ->get();

        // Batch-load ALL user progress in 1 query (eliminates N+1)
        if ($user) {
            $allProgress = LearningUserProgress::where('user_id', $userId)->get()->keyBy('learning_id');
        } elseif ($guestDevice) {
            $allProgress = LearningUserProgress::where('guest_device_id', $guestDevice->id)->get()->keyBy('learning_id');
        } else {
            $allProgress = LearningUserProgress::where('guest_fingerprint', $this->getGuestFingerprint($request))
                ->whereNull('guest_device_id')
                ->get()
                ->keyBy('learning_id');
        }

        $completedLearningIds = $allProgress->filter(fn($p) => $p->is_completed)->keys()->toArray();

        // Track per-learning progress for the list — grouped by category
        $totalLessons = $learnings->count();
        $completedLessons = 0;

        // Category definitions matching the Flutter UI
        $categoryConfig = [
            'lesson'           => ['title' => 'Lessons',           'icon' => 'book',         'items' => [], 'completed' => 0, 'total' => 0],
            'core_theory'      => ['title' => 'Core Theory',       'icon' => 'lightbulb',    'items' => [], 'completed' => 0, 'total' => 0],
            'case_study'       => ['title' => 'Case Studies',      'icon' => 'cases',        'items' => [], 'completed' => 0, 'total' => 0],
            'fnh_architecture' => ['title' => 'FNH Architecture',  'icon' => 'architecture', 'items' => [], 'completed' => 0, 'total' => 0],
            'advanced_insight' => ['title' => 'Advanced Insights', 'icon' => 'insights',     'items' => [], 'completed' => 0, 'total' => 0],
        ];

        foreach ($learnings as $learning) {
            $cat = $learning->category;
            if (!isset($categoryConfig[$cat])) continue;

            $categoryConfig[$cat]['total']++;
            $itemIndex = $categoryConfig[$cat]['total'];

            // Use ContentAccessConfig for consistent gating
            $access = ContentAccessConfig::isLearningAccessible($learning, $user, $itemIndex);

            $isCompleted = in_array($learning->id, $completedLearningIds);

            if ($isCompleted) {
                $completedLessons++;
                $categoryConfig[$cat]['completed']++;
                $progressPercent = 100;
                $state = 'completed';
                $subtitle = $categoryConfig[$cat]['title'] . ' ' . $itemIndex . ' -- Complete';
            } else {
                // Check progress from pre-loaded map (zero extra queries)
                $hasProgress = isset($allProgress[$learning->id]);

                if ($hasProgress) {
                    $totalPages = $learning->pages_count; // From withCount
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
                'is_locked'           => $access['is_locked'],
                'lock_reason'         => $access['lock_reason'],
                'is_guest_accessible' => $access['is_guest_accessible'],
            ];
        }


        $lessonsPercent = $totalLessons > 0
            ? round(($completedLessons / $totalLessons) * 100)
            : 0;

        // ─── Ear Training Progress ─────────────────────────────────────────
        // Eager-load quizzes with question counts (eliminates N+1)
        $levels = EarTrainingLevel::where('status', 'published')
            ->with(['quizzes' => function ($q) {
                $q->where('status', 'published')
                    ->withCount('questions');
            }])
            ->orderBy('id')
            ->get();

        if ($user) {
            $userAttempts = EarTrainingQuizAttempt::where('user_id', $userId)->get();
        } elseif ($guestDevice) {
            $userAttempts = EarTrainingQuizAttempt::where('guest_device_id', $guestDevice->id)->get();
        } else {
            $userAttempts = EarTrainingQuizAttempt::where('guest_fingerprint', $this->getGuestFingerprint($request))
                ->whereNull('guest_device_id')
                ->get();
        }

        $totalExercisesOverall = 0;
        $completedExercisesOverall = 0;
        $earTrainingItems = [];
        $activeEarTrainingLevel = null;

        $difficultyPositions = [];

        foreach ($levels as $level) {
            $difficulty = strtolower($level->level ?? '');
            $difficultyPositions[$difficulty] = ($difficultyPositions[$difficulty] ?? 0) + 1;
            $positionInDifficulty = $difficultyPositions[$difficulty];

            // Use pre-loaded quizzes (zero extra queries)
            $levelQuizzes = $level->quizzes;
            $levelQuizIds = $levelQuizzes->pluck('id')->toArray();

            // Total exercises from pre-loaded questions_count
            $totalExercises = $levelQuizzes->sum('questions_count');
            $totalExercisesOverall += $totalExercises;

            $exercisesCompleted = 0;
            $levelAttempts = $userAttempts->whereIn('ear_training_quiz_id', $levelQuizIds);
            foreach ($levelAttempts as $attempt) {
                $exercisesCompleted += count($attempt->answered_question_ids ?? []);
            }
            $completedExercisesOverall += $exercisesCompleted;

            // Use ContentAccessConfig for consistent gating
            $access = ContentAccessConfig::isEarTrainingLevelAccessible($level, $user, $positionInDifficulty);

            if ($access['is_locked']) {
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
                'is_premium'          => $level->is_premium ?? ContentAccessConfig::isEarTrainingLevelPremium($difficulty),
                'is_locked'           => $access['is_locked'],
                'lock_reason'         => $access['lock_reason'],
                'is_guest_accessible' => $access['is_guest_accessible'] ?? false,
                'hide_sublisting'     => $access['hide_sublisting'] ?? false,
            ];
        }

        $earTrainingPercent = $totalExercisesOverall > 0
            ? round(($completedExercisesOverall / $totalExercisesOverall) * 100)
            : 0;

        // ─── Build Categories (Lessons + Ear Training) ───────────────────────────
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

        // Add Ear Training as the last category
        $categories[] = [
            'key'       => 'ear_training',
            'title'     => 'Ear Training',
            'icon'      => 'headphones',
            'subtitle'  => $activeEarTrainingLevel
                ?: $completedExercisesOverall . ' of ' . $totalExercisesOverall . ' exercises completed',
            'completed' => $completedExercisesOverall,
            'total'     => $totalExercisesOverall,
            'items'     => $earTrainingItems,
        ];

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
                'learnings' => [
                    'completed'  => $completedLessons,
                    'total'      => $totalLessons,
                    'fraction'   => $completedLessons . '/' . $totalLessons,
                    'percentage' => $lessonsPercent,
                ],
                'ear_training' => [
                    'completed'  => $completedExercisesOverall,
                    'total'      => $totalExercisesOverall,
                    'fraction'   => $completedExercisesOverall . '/' . $totalExercisesOverall,
                    'percentage' => $earTrainingPercent,
                ],
            ],
            'items' => [
                'categories' => $categories,
            ],
        ]);
    }
}
