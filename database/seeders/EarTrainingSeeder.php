<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class EarTrainingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Create Beginner Level
        $beginner = \App\Models\EarTrainingLevel::create([
            'level' => 'beginner',
            'short_description' => 'Core chord movements for beginners',
            'description' => 'Recognise core movements. T-S-T, T-D-T, S-T-S. Short progressions. Limited chords. Great for starting out or refreshing basics.',
            'status' => 'published',
        ]);

        // 2. Create Quizzes for Beginner Level
        $quizzes = [
            [
                'title' => 'Level 1 -- T and S only',
                'description' => 'Two-function movements. Hear the contrast between home and departure.',
                'order' => 1,
                'is_premium' => false,
            ],
            [
                'title' => 'Level 2 -- T, S and D',
                'description' => 'Three-function movements. Hear the contrast between home, departure and tension.',
                'order' => 2,
                'is_premium' => false,
            ],
            [
                'title' => 'Level 3 -- Four-step chains',
                'description' => 'Four-step movements. Hear the contrast between home, departure and tension.',
                'order' => 3,
                'is_premium' => false,
            ],
            [
                'title' => 'Level 4 -- Mixed functions',
                'description' => 'Mixed movements. Hear the contrast between home, departure and tension.',
                'order' => 4,
                'is_premium' => true,
            ],
            [
                'title' => 'Level 5 -- Speed rounds',
                'description' => 'Speed rounds. Hear the contrast between home, departure and tension.',
                'order' => 5,
                'is_premium' => true,
            ],
        ];

        foreach ($quizzes as $quizData) {
            $quiz = $beginner->quizzes()->create([
                'title' => $quizData['title'],
                'description' => $quizData['description'],
                'order' => $quizData['order'],
                'is_premium' => $quizData['is_premium'],
                'status' => 'published',
            ]);

            // Add 10 dummy questions for each quiz
            for ($i = 1; $i <= 3; $i++) {
                \App\Models\EarTrainingQuestion::create([
                    'ear_training_quiz_id' => $quiz->id,
                    'question_text' => 'Which flow do you hear?',
                    'audio_url' => 'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-1.mp3', // Placeholder audio
                    'tonic_root_hint' => 'TONIC ROOT 1 (Tonic)<br>Listen for the resolution to the home chord.',
                    'options' => [
                        'T > S > T',
                        'T > D > T',
                        'S > T > S',
                        'T > S > D > T'
                    ],
                    'correct_answer' => rand(0, 3), // Random correct answer between 0 and 3
                ]);
            }
        }

        // 3. Create Intermediate Level
        \App\Models\EarTrainingLevel::create([
            'level' => 'intermediate',
            'short_description' => 'Secondary dominants & borrowed chords',
            'description' => 'Add secondary dominants and borrowed chords. Focus on voice leading and extended progressions.',
            'is_premium' => true,
            'status' => 'published',
        ]);

        // 4. Create Advanced Level
        \App\Models\EarTrainingLevel::create([
            'level' => 'advance',
            'short_description' => 'Modulations & jazz harmony',
            'description' => 'Complex modulations, tritone substitutions, and jazz harmony ear training.',
            'is_premium' => true,
            'status' => 'published',
        ]);
    }
}
