<?php

namespace App\Http\Controllers\API\UserProgress;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Models\Learning;
use App\Models\LearningUserProgress;
use App\Models\QuizAttempt;

class UserProgressController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $user = auth()->user();

        // 1️⃣ Fetch all published learnings with published quizzes
        $learnings = Learning::with(['quizzes' => function ($q) {
                $q->where('status', 'published');
            }])
            ->where('is_published', true)
            ->whereIn('status', ['active', 'coming_soon'])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        // 2️⃣ Fetch User Progress Data
        $completedLearningIds = LearningUserProgress::where('user_id', $user->id)
            ->where('is_completed', true)
            ->pluck('learning_id')
            ->toArray();

        $attemptedQuizIds = QuizAttempt::where('user_id', $user->id)
            ->distinct()
            ->pluck('quiz_id')
            ->toArray();

        // 3️⃣ Initialize Counters
        $totalLearnings = $learnings->count();
        $totalQuizzes = 0;
        $totalCompletedLearnings = 0;
        $totalCompletedQuizzes = 0;

        $learningCompletedList = [];
        $quizzesTakenList = [];

        foreach ($learnings as $learning) {

            $isLearningCompleted = in_array($learning->id, $completedLearningIds);

            if ($isLearningCompleted) {
                $totalCompletedLearnings++;

                $learningCompletedList[] = [
                    'learning_id' => $learning->id,
                    'title' => $learning->title,
                    'progress_percentage' => 100,
                    'status' => 'Learning Completed'
                ];
            }

            $quizzes = $learning->quizzes;
            $totalQuizzes += $quizzes->count();

            foreach ($quizzes as $quiz) {

                $isQuizCompleted = in_array($quiz->id, $attemptedQuizIds);

                if ($isQuizCompleted) {
                    $totalCompletedQuizzes++;

                    $quizzesTakenList[] = [
                        'quiz_id' => $quiz->id,
                        'title' => $learning->title . ' Quiz',
                        'progress_percentage' => 100,
                        'status' => 'Quiz Completed'
                    ];
                }
            }
        }

        // 4️⃣ Calculate Percentages Safely
        $totalItems = $totalLearnings + $totalQuizzes;
        $totalCompleted = $totalCompletedLearnings + $totalCompletedQuizzes;

        $overallProgress = $totalItems > 0
            ? round(($totalCompleted / $totalItems) * 100)
            : 0;

        $learningsDonePercentage = $totalLearnings > 0
            ? round(($totalCompletedLearnings / $totalLearnings) * 100)
            : 0;

        $quizzesDonePercentage = $totalQuizzes > 0
            ? round(($totalCompletedQuizzes / $totalQuizzes) * 100)
            : 0;

        // 5️⃣ Final Response
        return response()->json([
            'status' => true,
            'data' => [
                'total_progress' => $overallProgress,
                'progress_fraction' => "$totalCompleted/$totalItems",

                'lessons_done' => "$totalCompletedLearnings/$totalLearnings",
                'lessons_done_percentage' => $learningsDonePercentage,

                'quizzes_done' => "$totalCompletedQuizzes/$totalQuizzes",
                'quizzes_done_percentage' => $quizzesDonePercentage,

                'lesson_completed' => [
                    'summary' => "$totalCompletedLearnings of $totalLearnings completed",
                    'items' => $learningCompletedList
                ],

                'quizzes_taken' => [
                    'summary' => "$totalCompletedQuizzes of $totalQuizzes Quizzes taken",
                    'items' => $quizzesTakenList
                ],
            ]
        ]);
    }
}
