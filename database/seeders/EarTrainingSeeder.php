<?php

namespace Database\Seeders;

use App\Models\EarTrainingLevel;
use App\Models\EarTrainingQuestion;
use App\Models\EarTrainingQuiz;
use App\Models\EarTrainingQuizAttempt;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class EarTrainingSeeder extends Seeder
{
    private const AUDIO_URLS = [
        'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-1.mp3',
        'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-2.mp3',
        'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-3.mp3',
        'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-4.mp3',
        'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-5.mp3',
    ];

    public function run(): void
    {
        $this->disableForeignKeyChecks();
        EarTrainingQuizAttempt::truncate();
        EarTrainingQuestion::truncate();
        EarTrainingQuiz::truncate();
        EarTrainingLevel::truncate();

        foreach ($this->levels() as $levelData) {
            $quizzes = $levelData['quizzes'];
            unset($levelData['quizzes']);

            $level = EarTrainingLevel::create($levelData);

            foreach ($quizzes as $quizData) {
                $this->createQuizWithQuestions(
                    $level,
                    $quizData['title'],
                    $quizData['description'],
                    $quizData['focus']
                );
            }
        }

        $this->enableForeignKeyChecks();
    }

    private function disableForeignKeyChecks(): void
    {
        if (DB::connection()->getDriverName() === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = OFF');
            return;
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=0');
    }

    private function enableForeignKeyChecks(): void
    {
        if (DB::connection()->getDriverName() === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = ON');
            return;
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }

    private function levels(): array
    {
        return [
            [
                'level' => 'beginner',
                'short_description' => 'Core chord movements for beginners',
                'description' => 'Recognise core movements. T-S-T, T-D-T, S-T-S. Short progressions. Limited chords.',
                'completion_title' => 'Level complete',
                'completion_description' => 'You have worked through every exercise at this stage.|Come back and run these exercises again; each pass strengthens the instinct.',
                'motivational_quote' => 'Accuracy measures answers. Awareness measures growth. Both matter.',
                'is_premium' => null,
                'icon' => 'music_note',
                'is_guest_accessible' => true,
                'status' => 'published',
                'quizzes' => [
                    ['title' => 'T and S', 'description' => 'Hear home, departure, and return.', 'focus' => ['T', 'S']],
                    ['title' => 'T, S and D', 'description' => 'Hear home, departure, tension, and resolution.', 'focus' => ['T', 'S', 'D']],
                    ['title' => 'Four-Step Chains', 'description' => 'Hear the full T-S-D-T arc.', 'focus' => ['T', 'S', 'D', 'T']],
                ],
            ],
            [
                'level' => 'intermediate',
                'short_description' => 'Secondary dominants and borrowed chords',
                'description' => 'Add secondary dominants and borrowed chords. Focus on voice leading and extended progressions.',
                'completion_title' => 'Intermediate ear training complete',
                'completion_description' => 'The harmonic landscape is expanding.|Each review sharpens that instinct further.',
                'motivational_quote' => 'The ear that hears colour hears deeper than the ear that hears only notes.',
                'is_premium' => null,
                'icon' => 'graphic_eq',
                'is_guest_accessible' => null,
                'status' => 'published',
                'quizzes' => [
                    ['title' => 'Secondary Dominants', 'description' => 'Hear added tension before resolution.', 'focus' => ['V/V', 'V', 'I']],
                    ['title' => 'Borrowed Chords', 'description' => 'Recognise chords borrowed from parallel minor.', 'focus' => ['I', 'bVII', 'IV']],
                    ['title' => 'Extended Progressions', 'description' => 'Combine secondary dominants and borrowed chords.', 'focus' => ['I', 'V/V', 'V', 'bVI']],
                ],
            ],
            [
                'level' => 'advance',
                'short_description' => 'Modulations and jazz harmony',
                'description' => 'Complex modulations, tritone substitutions, and jazz harmony ear training.',
                'completion_title' => 'Master level complete',
                'completion_description' => 'Modulations and jazz harmony are now part of your vocabulary.|Continue practising to maintain and deepen your mastery.',
                'motivational_quote' => 'Mastery is a daily practice of listening deeper than yesterday.',
                'is_premium' => null,
                'icon' => 'piano',
                'is_guest_accessible' => null,
                'status' => 'published',
                'quizzes' => [
                    ['title' => 'Modulations', 'description' => 'Hear key changes and tonal centre shifts.', 'focus' => ['I', 'pivot', 'V']],
                    ['title' => 'Tritone Substitutions', 'description' => 'Identify tritone substitutions and chromatic bass movement.', 'focus' => ['ii7', 'bII7', 'I']],
                    ['title' => 'Jazz Harmony', 'description' => 'Hear extensions, altered dominants, and turnarounds.', 'focus' => ['ii7', 'V7alt', 'Imaj7']],
                ],
            ],
        ];
    }

    private function createQuizWithQuestions(
        EarTrainingLevel $level,
        string $title,
        string $description,
        array $focus
    ): void {
        $quiz = $level->quizzes()->create([
            'title' => $title,
            'description' => $description,
            'is_premium' => (bool) $level->is_premium,
            'status' => 'published',
        ]);

        for ($i = 1; $i <= 10; $i++) {
            $correct = ($i - 1) % 4;
            $options = $this->optionsFor($focus, $correct);

            EarTrainingQuestion::create([
                'ear_training_quiz_id' => $quiz->id,
                'question_text' => $title . ': identify pattern ' . $i . '.',
                'audio_url' => self::AUDIO_URLS[($i - 1) % count(self::AUDIO_URLS)],
                'tonic_root_hint' => 'TONIC ROOT ' . $i . ' (Tonic)<br>Listen for the home chord and the direction of motion.',
                'options' => $options,
                'correct_answer' => $correct,
            ]);
        }
    }

    private function optionsFor(array $focus, int $correct): array
    {
        $pattern = implode(' -> ', $focus);
        $options = [
            $pattern,
            implode(' -> ', array_reverse($focus)),
            'T -> D -> S -> T',
            'S -> T -> D -> S',
        ];

        $answer = $options[0];
        $options[0] = $options[$correct];
        $options[$correct] = $answer;

        return $options;
    }
}
