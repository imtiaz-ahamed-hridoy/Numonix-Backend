<?php

namespace Database\Seeders;

use App\Models\Quiz;
use App\Models\QuizQuestion;
use App\Models\Lesson;
use Illuminate\Database\Seeder;

class QuizSeeder extends Seeder
{
    public function run(): void
    {
        $lesson = Lesson::first();
        if (!$lesson) return;

        $quiz = Quiz::create([
            'lesson_id' => $lesson->id,
            'title' => 'Music Theory Quiz',
            'description' => 'Test your knowledge on musical functions.',
            'status' => 'published'
        ]);

        // MCQ Question
        QuizQuestion::create([
            'quiz_id' => $quiz->id,
            'type' => 'mcq',
            'question_text' => 'What is the tonic function?',
            'options' => [
                'Creates musical tension',
                'Resolves musical tension',
                'Acts as the home base of a key',
                'Leads to modulation',
            ],
            'correct_answer' => 2, // Index 2
            'sort_order' => 1,
        ]);

        // Drag & Drop Question
        QuizQuestion::create([
            'quiz_id' => $quiz->id,
            'type' => 'drag_drop',
            'question_text' => 'Drag the correct functions into each beat to create a balanced phrase.',
            'options' => [
                'tokens' => ['T', 'S', 'D', 'T#', 'Db'],
                'slots' => ['Beat 1', 'Beat 2', 'Beat 3', 'Beat 4', 'Beat 5']
            ],
            'correct_answer' => ['0' => 0, '1' => 1, '2' => 2, '3' => 3, '4' => 4],
            'sort_order' => 2,
        ]);

        // Tap Order Question
        QuizQuestion::create([
            'quiz_id' => $quiz->id,
            'type' => 'tap_order',
            'question_text' => 'Tap the Notes in correct chromatic order.',
            'options' => ['A', 'B', 'G', 'C', 'F'],
            'correct_answer' => [0, 1, 2, 3, 4], // Simplified example order
            'sort_order' => 3,
        ]);
    }
}
