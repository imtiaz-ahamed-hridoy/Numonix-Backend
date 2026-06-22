<?php

namespace Database\Seeders;

use App\Models\Quiz;
use App\Models\QuizQuestion;
use App\Models\Learning;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class QuizSeeder extends Seeder
{
    public function run(): void
    {
        // Clear existing data to prevent duplicates on re-seed
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        QuizQuestion::truncate();
        Quiz::truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        $learning = Learning::first();
        if (!$learning) return;

        $quiz = Quiz::create([
            'learning_id' => $learning->id,
            'status' => 'published'
        ]);

        // 1. MCQ Question
        QuizQuestion::create([
            'quiz_id' => $quiz->id,
            'type' => 'mcq',
            'question_text' => 'How many distinct sounds are in the chromatic scale?',
            'options' => ['7', '10', '12', '14'],
            'correct_answer' => 2,
            'explanation' => '7 notes make up the diatonic scale, not the chromatic. The chromatic contains all 12 pitches.',
            'sort_order' => 1,
        ]);

        // 2. MCQ Question
        QuizQuestion::create([
            'quiz_id' => $quiz->id,
            'type' => 'mcq',
            'question_text' => 'What is the Tonic Core note in the pentatonic?',
            'options' => ['1', '3', '5', '6'],
            'correct_answer' => 1,
            'explanation' => 'Note 1 is a tonic supporter (lowercase t), not the Core. It supports the tonic field but cannot define it alone.',
            'sort_order' => 2,
        ]);

        // 3. MCQ Question
        QuizQuestion::create([
            'quiz_id' => $quiz->id,
            'type' => 'mcq',
            'question_text' => 'What does note 4 represent in the pentatonic?',
            'options' => ['Dominant anchor', 'Motion supporter (s/d)', 'Nothing special', 'Tonic core'],
            'correct_answer' => 1,
            'explanation' => 'Note 4 acts as a motion supporter between subdominant and dominant fields.',
            'sort_order' => 3,
        ]);

        // 4. Tap Order Question
        QuizQuestion::create([
            'quiz_id' => $quiz->id,
            'type' => 'tap_order',
            'question_text' => 'Place the primary cycle in the correct order:',
            'options' => ['D', 'T (end)', 'S', 'T (start)'],
            'correct_answer' => ['T (start)', 'S', 'D', 'T (end)'],
            'explanation' => 'The primary cycle is T → S → D → T: home → away → tension → home. This is the foundational motion pattern in FNH.',
            'sort_order' => 4,
        ]);
    }
}
