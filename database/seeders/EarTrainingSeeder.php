<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class EarTrainingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Clear existing data to prevent duplicates on re-seed
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        \App\Models\EarTrainingQuizAttempt::truncate();
        \App\Models\EarTrainingQuestion::truncate();
        \App\Models\EarTrainingQuiz::truncate();
        \App\Models\EarTrainingLevel::truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        // 1. Create Beginner Level
        $beginner = \App\Models\EarTrainingLevel::create([
            'level' => 'beginner',
            'short_description' => 'Core chord movements for beginners',
            'description' => 'Recognise core movements. T-S-T, T-D-T, S-T-S. Short progressions. Limited chords. Great for starting out or refreshing basics.',
            'completion_title' => 'Level complete',
            'completion_description' => 'You have worked through every exercise at this stage. Your ear is building its vocabulary of functional motion -- T, S, and D are becoming sounds you recognise, not just labels you read.|This kind of hearing deepens with repetition. Come back and run these exercises again -- each pass strengthens the instinct.',
            'motivational_quote' => 'Accuracy measures answers. Awareness measures growth. Both matter -- one you can track, the other you will feel.',
            'status' => 'published',
        ]);

        // 2. Create Quizzes for Beginner Level
        $quizzes = [
            [
                'title' => 'Level 1 -- T and S only',
                'description' => 'Two-function movements. Hear the contrast between home and departure.',
                'order' => 1,
            ],
            [
                'title' => 'Level 2 -- T, S and D',
                'description' => 'Three-function movements. Hear the contrast between home, departure and tension.',
                'order' => 2,
            ],
            [
                'title' => 'Level 3 -- Four-step chains',
                'description' => 'Four-step movements. Hear the contrast between home, departure and tension.',
                'order' => 3,
            ],
            [
                'title' => 'Level 4 -- Mixed functions',
                'description' => 'Mixed movements. Hear the contrast between home, departure and tension.',
                'order' => 4,
            ],
            [
                'title' => 'Level 5 -- Speed rounds',
                'description' => 'Speed rounds. Hear the contrast between home, departure and tension.',
                'order' => 5,
            ],
        ];

        foreach ($quizzes as $quizData) {
            $quiz = $beginner->quizzes()->create([
                'title' => $quizData['title'],
                'description' => $quizData['description'],
                'order' => $quizData['order'],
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
            'completion_title' => 'Level complete',
            'completion_description' => 'You have navigated through secondary dominants and borrowed chords -- the harmonic landscape is expanding.|Your ears are beginning to recognise colour changes within familiar progressions. Each review sharpens that instinct further.',
            'motivational_quote' => 'The ear that hears colour hears deeper than the ear that hears only notes.',
            'is_premium' => true,
            'status' => 'published',
        ]);

        // 4. Create Advanced Level
        \App\Models\EarTrainingLevel::create([
            'level' => 'advance',
            'short_description' => 'Modulations & jazz harmony',
            'description' => 'Complex modulations, tritone substitutions, and jazz harmony ear training.',
            'completion_title' => 'Level complete',
            'completion_description' => 'You have reached the highest level of functional ear training. Modulations, tritone substitutions, and jazz harmony are now part of your vocabulary.|Continue practising to maintain and deepen your mastery. The best ears never stop listening.',
            'motivational_quote' => 'Mastery is not a destination. It is a daily practice of listening deeper than yesterday.',
            'is_premium' => true,
            'status' => 'published',
        ]);
    }
}
