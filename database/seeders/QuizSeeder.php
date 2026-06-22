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
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        QuizQuestion::truncate();
        Quiz::truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        $lessons = Learning::where('category', 'lesson')
            ->where('is_published', true)
            ->orderBy('sort_order')
            ->take(3)
            ->get();

        if ($lessons->isEmpty()) {
            return;
        }

        // ── Lesson 1: Introduction to Functions ──────────────────────────────
        if (isset($lessons[0])) {
            $this->createQuizWithQuestions($lessons[0], [
                // MCQ 1
                [
                    'type'            => 'mcq',
                    'question_text'   => 'What is the core note of the Tonic (T) function?',
                    'options'         => ['1', '3', '5', '6'],
                    'correct_answer'  => 1,
                    'explanation'     => 'The core note of Tonic (T) is always 3. This is the anchor note that defines the Tonic family. Notes 1 and 5 support T but are not the core.',
                    'sort_order'      => 1,
                ],
                // MCQ 2
                [
                    'type'            => 'mcq',
                    'question_text'   => 'Which function feels stable, grounded, and at rest?',
                    'options'         => ['Tonic (T)', 'Subdominant (S)', 'Dominant (D)', 'All functions'],
                    'correct_answer'  => 0,
                    'explanation'     => 'Tonic (T) represents stability and rest. It is the point where harmony resolves. S and D create motion and tension respectively.',
                    'sort_order'      => 2,
                ],
                // MCQ 3
                [
                    'type'            => 'mcq',
                    'question_text'   => 'In the primary cycle T → S → D → T, which function follows Tonic?',
                    'options'         => ['Subdominant (S)', 'Dominant (D)', 'Tonic (T)', 'All three'],
                    'correct_answer'  => 0,
                    'explanation'     => 'The primary cycle moves T → S → D → T. Subdominant (S) is the first departure from home, creating a sense of motion.',
                    'sort_order'      => 3,
                ],
                // MCQ 4
                [
                    'type'            => 'mcq',
                    'question_text'   => 'What emotional quality does the Dominant (D) function create?',
                    'options'         => ['Tension and anticipation', 'Stability and rest', 'Motion and floating', 'Neutrality'],
                    'correct_answer'  => 0,
                    'explanation'     => 'Dominant (D) creates tension that drives back to Tonic for resolution. This tension-release cycle is fundamental to Western harmony.',
                    'sort_order'      => 4,
                ],
                // Tap Order
                [
                    'type'            => 'tap_order',
                    'question_text'   => 'Place the primary functional cycle in the correct order:',
                    'options'         => ['Dominant (D)', 'Subdominant (S)', 'Tonic (T) (start)', 'Tonic (T) (end)'],
                    'correct_answer'  => ['Tonic (T) (start)', 'Subdominant (S)', 'Dominant (D)', 'Tonic (T) (end)'],
                    'explanation'     => 'The primary cycle is T → S → D → T: home → departure → tension → resolution. This is the foundational motion pattern in FNH.',
                    'sort_order'      => 5,
                ],
            ]);
        }

        // ── Lesson 2: The Fixed Numeric Row ──────────────────────────────────
        if (isset($lessons[1])) {
            $this->createQuizWithQuestions($lessons[1], [
                // MCQ 1
                [
                    'type'            => 'mcq',
                    'question_text'   => 'How many positions are in the FNH fixed numeric row?',
                    'options'         => ['7', '10', '12', '14'],
                    'correct_answer'  => 2,
                    'explanation'     => 'The FNH numeric row has 12 fixed positions from 1 to 7#. Unlike traditional notation, there are no enharmonic equivalents — every pitch has exactly one name.',
                    'sort_order'      => 1,
                ],
                // MCQ 2
                [
                    'type'            => 'mcq',
                    'question_text'   => 'What is the core note of the Subdominant (S) function?',
                    'options'         => ['3', '5', '6', '1'],
                    'correct_answer'  => 2,
                    'explanation'     => 'The core note of Subdominant (S) is always 6. In FNH, S bridges T and D, and its core note 6 creates a floating, transitional feel.',
                    'sort_order'      => 2,
                ],
                // MCQ 3
                [
                    'type'            => 'mcq',
                    'question_text'   => 'Which function has core note 5?',
                    'options'         => ['Tonic (T)', 'Subdominant (S)', 'Dominant (D)', 'None of the above'],
                    'correct_answer'  => 2,
                    'explanation'     => 'Dominant (D) has core note 5. In FNH, 5 creates tension that drives resolution back to T (core note 3).',
                    'sort_order'      => 3,
                ],
                // MCQ 4
                [
                    'type'            => 'mcq',
                    'question_text'   => 'Why does FNH use no enharmonic equivalents?',
                    'options'         => ['Every pitch has one unique name', 'To make notation simpler', 'To match piano keys', 'It uses traditional notation'],
                    'correct_answer'  => 0,
                    'explanation'     => 'FNH uses a fixed numeric row where every pitch has exactly one name. For example, what would be B# or C♭ in traditional notation is simply called by its unique numeric label.',
                    'sort_order'      => 4,
                ],
                // Tap Order
                [
                    'type'            => 'tap_order',
                    'question_text'   => 'Arrange the core notes of T, S, D in ascending numeric order:',
                    'options'         => ['6 (Subdominant)', '5 (Dominant)', '3 (Tonic)'],
                    'correct_answer'  => ['3 (Tonic)', '5 (Dominant)', '6 (Subdominant)'],
                    'explanation'     => 'The core notes in ascending order are 3 (Tonic), 5 (Dominant), and 6 (Subdominant). Each anchors its respective functional family.',
                    'sort_order'      => 5,
                ],
            ]);
        }

        // ── Lesson 3: Functional Movement ────────────────────────────────────
        if (isset($lessons[2])) {
            $this->createQuizWithQuestions($lessons[2], [
                // MCQ 1
                [
                    'type'            => 'mcq',
                    'question_text'   => 'What drives the T → S → D → T cycle forward?',
                    'options'         => ['Harmonic movement and direction', 'Static chord holding', 'Random note selection', 'Melody alone'],
                    'correct_answer'  => 0,
                    'explanation'     => 'Harmonic movement creates direction. Each function has a unique emotional quality that drives the cycle: rest (T) → motion (S) → tension (D) → resolution (T).',
                    'sort_order'      => 1,
                ],
                // MCQ 2
                [
                    'type'            => 'mcq',
                    'question_text'   => 'Which function resolves tension and brings the cycle back to stability?',
                    'options'         => ['Tonic (T)', 'Subdominant (S)', 'Dominant (D)', 'All functions'],
                    'correct_answer'  => 0,
                    'explanation'     => 'Tonic (T) resolves tension by providing a stable harmonic home. The D → T resolution is the most powerful cadential movement in functional harmony.',
                    'sort_order'      => 2,
                ],
                // MCQ 3
                [
                    'type'            => 'mcq',
                    'question_text'   => 'What role does Subdominant (S) play between T and D?',
                    'options'         => ['A bridge that creates motion', 'A tension point', 'A resolution point', 'A static hold'],
                    'correct_answer'  => 0,
                    'explanation'     => 'Subdominant (S) acts as a bridge between Tonic and Dominant. It creates a sense of departure from home without the tension of Dominant.',
                    'sort_order'      => 3,
                ],
                // MCQ 4
                [
                    'type'            => 'mcq',
                    'question_text'   => 'What is the emotional arc of the full T → S → D → T progression?',
                    'options'         => ['Rest → Motion → Tension → Rest', 'Tension → Rest → Motion → Rest', 'Motion → Rest → Tension → Motion', 'Random emotions'],
                    'correct_answer'  => 0,
                    'explanation'     => 'The emotional arc is Rest (T) → Motion (S) → Tension (D) → Rest (T). This cycle is the foundation of emotional storytelling in Western music.',
                    'sort_order'      => 4,
                ],
                // Tap Order
                [
                    'type'            => 'tap_order',
                    'question_text'   => 'Order the emotional qualities of the functional cycle from start to finish:',
                    'options'         => ['Tension (Dominant)', 'Rest (Tonic resolution)', 'Motion (Subdominant)', 'Rest (Tonic start)'],
                    'correct_answer'  => ['Rest (Tonic start)', 'Motion (Subdominant)', 'Tension (Dominant)', 'Rest (Tonic resolution)'],
                    'explanation'     => 'The emotional journey: start at Rest (T), move to Motion (S), build to Tension (D), and resolve back to Rest (T). This arc is the heart of functional harmony.',
                    'sort_order'      => 5,
                ],
            ]);
        }
    }

    // =========================================================================
    // HELPER
    // =========================================================================

    /**
     * Create a quiz with questions for a specific learning.
     *
     * @param Learning $learning
     * @param array    $questions Array of question data arrays
     */
    private function createQuizWithQuestions(Learning $learning, array $questions): void
    {
        $quiz = Quiz::create([
            'learning_id' => $learning->id,
            'status'      => 'published',
        ]);

        foreach ($questions as $q) {
            QuizQuestion::create([
                'quiz_id'         => $quiz->id,
                'type'            => $q['type'],
                'question_text'   => $q['question_text'],
                'options'         => $q['options'],
                'correct_answer'  => $q['correct_answer'],
                'explanation'     => $q['explanation'],
                'sort_order'      => $q['sort_order'],
            ]);
        }
    }
}
