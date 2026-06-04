<?php

namespace Database\Seeders;

use App\Models\Quiz;
use App\Models\QuizQuestion;
use App\Models\Learning;
use Illuminate\Database\Seeder;

class QuizSeeder extends Seeder
{
    public function run(): void
    {
        $learning = Learning::first();
        if (!$learning) return;

        $quiz = Quiz::create([
            'learning_id' => $learning->id,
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
