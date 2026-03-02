<?php

namespace App\Http\Controllers\API\Lesson;

use App\Http\Controllers\Controller;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use App\Models\Lesson;
use App\Models\LessonUserProgress;
use App\Models\Quiz;
use Illuminate\Support\Facades\Auth;

class LessonController extends Controller
{
    use ApiResponse;
    /**
     * GET /api/v1/lessons
     * Public list: published lessons only
     */
    public function index()
    {
        try {
            $lessons = Lesson::query()
                ->where('is_published', true)
                ->whereIn('status', ['active', 'coming_soon'])
                ->orderBy('sort_order', 'ASC')
                ->orderBy('id', 'asc')
                ->get();

            return $this->success('Lessons fetched successfully.', [
                'lessons' => $lessons,
            ]);
        } catch (\Exception $e) {
            return $this->error('Lessons not found.', 404);
        }
    }

    /**
     * GET /api/v1/lessons/{lesson}
     * Public details: published lesson only
     */
    public function show($id)
    {
        try {
            $lesson = Lesson::with(['contents', 'quizzes'])->findOrFail($id);
            if (!$lesson->is_published || !in_array($lesson->status, ['active', 'coming_soon'], true)) {
                return $this->error('Lesson not available.', 404);
            }

            // For convenience, send the first quiz if it exists
            $quiz = $lesson->quizzes->first();

            return $this->success('Lesson fetched successfully.', [
                'lesson' => $lesson,
                'quiz'   => $quiz,
            ]);
        } catch (\Exception $e) {
            return $this->error('Lesson not found.', 404);
        }
    }

    /**
     * GET /api/v1/lessons/{lesson}/summary
     * Public details: published lesson summary only
     */
    public function summary($id)
    {
        try {
            $lesson = Lesson::findOrFail($id);

            if (!$lesson->is_published || !in_array($lesson->status, ['active'], true)) {
                return $this->error('Lesson not available.', 404);
            }

            return $this->success('Lesson summary fetched successfully.', [
                'lesson_id' => $lesson->id,
                'summary' => $lesson->summary,
            ]);
        } catch (\Exception $e) {
            return $this->error('Lesson not found.', 404);
        }
    }

    /**
     * POST /api/v1/lessons/{lesson}/complete
     */
    public function complete(Request $request)
    {
        $validated = $request->validate([
            'lesson_id' => 'required|exists:lessons,id',
        ]);

        try {
            /** @var \App\Models\User $user */
            $user = Auth::user();
            $lesson = Lesson::findOrFail($validated['lesson_id']);

            $progress = LessonUserProgress::updateOrCreate(
                [
                    'user_id' => $user->id,
                    'lesson_id' =>  $lesson->id,
                ],
                [
                    'is_completed' => true,
                ]
            );

            // Send notification
            $user->notify(new \App\Notifications\AppNotification(
                'Lesson Completed!',
                "You've finished: {$lesson->title}",
                ['lesson_id' => $lesson->id],
                'lesson_completed'
            ));

            // Fetch the next lesson
            $nextLesson = Lesson::query()
                ->where('is_published', true)
                ->whereIn('status', ['active', 'coming_soon'])
                ->where(function ($query) use ($lesson) {
                    $query->where('sort_order', '>', $lesson->sort_order)
                        ->orWhere(function ($query) use ($lesson) {
                            $query->where('sort_order', $lesson->sort_order)
                                ->where('id', '>', $lesson->id);
                        });
                })
                ->orderBy('sort_order', 'ASC')
                ->orderBy('id', 'ASC')
                ->first();

            // Fetch the quiz for the completed lesson
            $quiz = Quiz::where('lesson_id', $lesson->id)->first();

            return $this->success('Progress updated.', [
                'progress'    => $progress,
                'next_lesson' => $nextLesson,
                'quiz'        => $quiz,
            ]);
        } catch (\Exception $e) {
            return $this->error('Progress not updated.', 400);
        }
    }

    /**
     * GET /api/v1/lessons/{lesson}/next
     * Auth required: get next lesson in same module by sort_order, id
     */
    public function nextLesson(Request $request)
    {
        $validated = $request->validate([
            'lesson_id' => 'required|exists:lessons,id',
        ]);

        try {
            $lesson = Lesson::findOrFail($validated['lesson_id']);

            if (!$lesson->is_published || !in_array($lesson->status, ['active', 'coming_soon'], true)) {
                return $this->error('Lesson not available.', 404);
            }

            $nextLessons = Lesson::query()
                ->where('is_published', true)
                ->whereIn('status', ['active', 'coming_soon'])
                ->where(function ($query) use ($lesson) {
                    $query->where('sort_order', '>', $lesson->sort_order)
                        ->orWhere(function ($query) use ($lesson) {
                            $query->where('sort_order', $lesson->sort_order)
                                ->where('id', '>', $lesson->id);
                        });
                })
                ->orderBy('sort_order', 'ASC')
                ->orderBy('id', 'ASC')
                ->limit(2)
                ->get();

            return $this->success('Next lessons loaded.', [
                'next_lesson_1' => $nextLessons->get(0) ?? null,
                'next_lesson_2' => $nextLessons->get(1) ?? null,
            ]);
        } catch (\Exception $e) {
            return $this->error('Next lesson not found.', 404);
        }
    }

    /**
     * POST /api/v1/lessons/previous
     * Auth required: get previous lesson in same module by sort_order, id
     */
    public function previousLesson(Request $request)
    {
        $validated = $request->validate([
            'lesson_id' => 'required|exists:lessons,id',
        ]);

        try {
            $lesson = Lesson::findOrFail($validated['lesson_id']);

            if (!$lesson->is_published || !in_array($lesson->status, ['active', 'coming_soon'], true)) {
                return $this->error('Lesson not available.', 404);
            }

            $previousLessons = Lesson::query()
                ->where('is_published', true)
                ->whereIn('status', ['active', 'coming_soon'])
                ->where(function ($query) use ($lesson) {
                    $query->where('sort_order', '<', $lesson->sort_order)
                        ->orWhere(function ($query) use ($lesson) {
                            $query->where('sort_order', $lesson->sort_order)
                                ->where('id', '<', $lesson->id);
                        });
                })
                ->orderBy('sort_order', 'DESC')
                ->orderBy('id', 'DESC')
                ->limit(2)
                ->get();

            return $this->success('Previous lessons loaded.', [
                'previous_lesson_1' => $previousLessons->get(0) ?? null,
                'previous_lesson_2' => $previousLessons->get(1) ?? null,
            ]);
        } catch (\Exception $e) {
            return $this->error('Previous lesson not found.', 404);
        }
    }
}
