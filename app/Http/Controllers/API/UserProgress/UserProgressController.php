<?php

namespace App\Http\Controllers\API\UserProgress;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Models\Lesson;
use App\Models\LessonUserProgress;
use App\Models\QuizAttempt;
use GPBMetadata\Google\Api\Auth;

class UserProgressController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $user = Auth::user();

        //  Fetch all published lessons with published quizzes
        $lessons = Lesson::with(['quizzes' => function ($q) {
            $q->where('status', 'published');
        }])
            ->where('is_published', true)
            ->whereIn('status', ['active', 'coming_soon'])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        //  Fetch User Progress Data
        $completedLessonIds = LessonUserProgress::where('user_id', $user->id)
            ->where('is_completed', true)
            ->pluck('lesson_id')
            ->toArray();

        $attemptedQuizIds = QuizAttempt::where('user_id', $user->id)
            ->distinct()
            ->pluck('quiz_id')
            ->toArray();

        //  Initialize Counters
        $totalLessons = $lessons->count();
        $totalQuizzes = 0;
        $totalCompletedLessons = 0;
        $totalCompletedQuizzes = 0;

        $lessonCompletedList = [];
        $quizzesTakenList = [];

        foreach ($lessons as $lesson) {

            $isLessonCompleted = in_array($lesson->id, $completedLessonIds);

            if ($isLessonCompleted) {
                $totalCompletedLessons++;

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

                    $quizzesTakenList[] = [
                        'quiz_id' => $quiz->id,
                        'title' => $quiz->title,
                        'progress_percentage' => 100,
                        'status' => 'Quiz Completed'
                    ];
                }
            }
        }

        //  Calculate Percentages Safely
        $totalItems = $totalLessons + $totalQuizzes;
        $totalCompleted = $totalCompletedLessons + $totalCompletedQuizzes;

        $overallProgress = $totalItems > 0
            ? round(($totalCompleted / $totalItems) * 100)
            : 0;

        $lessonsDonePercentage = $totalLessons > 0
            ? round(($totalCompletedLessons / $totalLessons) * 100)
            : 0;

        $quizzesDonePercentage = $totalQuizzes > 0
            ? round(($totalCompletedQuizzes / $totalQuizzes) * 100)
            : 0;

        //  Final Response
        return response()->json([
            'status' => true,
            'data' => [
                'total_progress' => $overallProgress,
                'progress_fraction' => "$totalCompleted/$totalItems",

                'lessons_done' => "$totalCompletedLessons/$totalLessons",
                'lessons_done_percentage' => $lessonsDonePercentage,

                'quizzes_done' => "$totalCompletedQuizzes/$totalQuizzes",
                'quizzes_done_percentage' => $quizzesDonePercentage,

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
