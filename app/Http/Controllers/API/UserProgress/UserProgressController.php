<?php

namespace App\Http\Controllers\API\UserProgress;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Models\Lesson;
use App\Models\LessonUserProgress;
use App\Models\QuizAttempt;

class UserProgressController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $user = auth()->user();

        // 1. Fetch all published lessons and quizzes
        $lessons = Lesson::with(['quizzes' => function ($q) {
            $q->where('status', 'published');
        }])
            ->where('is_published', true)
            ->whereIn('status', ['active', 'coming_soon'])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        // 2. Fetch User's Progress Data
        $completedLessonIds = LessonUserProgress::where('user_id', $user->id)
            ->where('is_completed', true)
            ->pluck('lesson_id')
            ->toArray();

        // Get unique quizzes attempted by the user
        $attemptedQuizIds = QuizAttempt::where('user_id', $user->id)
            ->distinct()
            ->pluck('quiz_id')
            ->toArray();

        // 3. Calculate Overall Stats and Build Detailed Lists
        $totalLessons = $lessons->count();
        $totalQuizzes = 0;
        $totalCompletedLessons = 0;
        $totalCompletedQuizzes = 0;

        $lessonCompletedList = [];
        $quizzesTakenList = [];

        foreach ($lessons as $lesson) {
            $isLessonCompleted = in_array($lesson->id, $completedLessonIds);

            // Check if lesson is completed
            if ($isLessonCompleted) {
                $totalCompletedLessons++;

                // Add to lesson completed list
                $lessonCompletedList[] = [
                    'lesson_id' => $lesson->id,
                    'title' => $lesson->title,
                    'progress_percentage' => 100,
                    'status' => 'Lesson Completed'
                ];
            }

            $quizzes = $lesson->quizzes;
            $totalQuizzes += $quizzes->count();

            foreach ($quizzes as $quiz) {
                $isQuizCompleted = in_array($quiz->id, $attemptedQuizIds);

                if ($isQuizCompleted) {
                    $totalCompletedQuizzes++;

                    // Add to quizzes taken list
                    $quizzesTakenList[] = [
                        'quiz_id' => $quiz->id,
                        'title' => $quiz->title,
                        'progress_percentage' => 100,
                        'status' => 'Quizzes Completed'
                    ];
                }
            }
        }

        // Overall Progress
        $totalItems = $totalLessons + $totalQuizzes;
        $totalCompleted = $totalCompletedLessons + $totalCompletedQuizzes;
        $overallProgress = $totalItems > 0 ? round(($totalCompleted / $totalItems) * 100) : 0;

        return response()->json([
            'status' => true,
            'data' => [
                'total_progress' => $overallProgress,
                'progress_fraction' => "$totalCompleted/$totalItems",
                'lessons_done' => "$totalCompletedLessons/$totalLessons",
                'quizzes_done' => "$totalCompletedQuizzes/$totalQuizzes",
                'lesson_completed' => [
                    'summary' => "$totalCompletedLessons of $totalLessons Lessons completed",
                    'items' => $lessonCompletedList
                ],
                'quizzes_taken' => [
                    'summary' => "$totalCompletedQuizzes of $totalQuizzes Quizzes taken",
                    'items' => $quizzesTakenList
                ],
            ]
        ]);
    }
}
