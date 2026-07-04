<?php

namespace Tests\Helpers;

use App\Models\EarTrainingLevel;
use App\Models\EarTrainingQuestion;
use App\Models\EarTrainingQuiz;
use App\Models\EarTrainingQuizAttempt;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

/**
 * Reusable test helpers for ear training tests.
 *
 * Provides factory methods with sensible defaults so tests stay
 * concise and focused on the behaviour being verified.
 */
trait EarTrainingTestHelpers
{
    // ─────────────────────────────────────────────────────────────────────────
    //  Factory: Level
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Create an ear training level with sensible defaults.
     */
    private function createLevel(array $overrides = []): EarTrainingLevel
    {
        return EarTrainingLevel::create(array_merge([
            'level'             => 'beginner',
            'short_description' => 'Test level',
            'description'       => 'Test description',
            'icon'              => 'music_note',
            'is_premium'        => null,
            'is_guest_accessible' => null,
            'status'            => 'published',
        ], $overrides));
    }

    /**
     * Create a level with pre-built quizzes and questions.
     *
     * @param  int   $quizCount         Number of quizzes to create
     * @param  int   $questionsPerQuiz  Questions per quiz
     * @param  array $levelOverrides    Overrides passed to createLevel()
     * @return EarTrainingLevel         The created level (quizzes are loaded)
     */
    private function createLevelWithQuizzes(
        int $quizCount = 3,
        int $questionsPerQuiz = 2,
        array $levelOverrides = []
    ): EarTrainingLevel {
        $level = $this->createLevel($levelOverrides);

        for ($i = 1; $i <= $quizCount; $i++) {
            $quiz = $this->createQuiz($level, ['title' => "Quiz {$i}"]);

            for ($q = 1; $q <= $questionsPerQuiz; $q++) {
                $this->createQuestion($quiz);
            }
        }

        return $level->load('quizzes.questions');
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  Factory: Quiz
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Create a quiz belonging to a level.
     */
    private function createQuiz(EarTrainingLevel $level, array $overrides = []): EarTrainingQuiz
    {
        return EarTrainingQuiz::create(array_merge([
            'ear_training_level_id' => $level->id,
            'title'                 => 'Test Quiz',
            'description'           => 'Test quiz description',
            'status'                => 'published',
        ], $overrides));
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  Factory: Question
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Create a question belonging to a quiz.
     */
    private function createQuestion(EarTrainingQuiz $quiz, array $overrides = []): EarTrainingQuestion
    {
        return EarTrainingQuestion::create(array_merge([
            'ear_training_quiz_id'        => $quiz->id,
            'question_text'               => 'Which flow do you hear?',
            'audio_url'                   => 'https://example.com/audio.mp3',
            'tonic_root_hint'             => 'TONIC ROOT 1 (Tonic)',
            'tonic_root_hint_description' => 'Listen for the home chord and the direction of motion.',
            'options'                     => ['T -> S -> T', 'T -> D -> T', 'S -> T -> S', 'T -> S -> D -> T'],
            'correct_answer'              => 0,
            'correct_answer_description'  => 'Tonic is home.',
        ], $overrides));
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  Factory: Quiz Attempt
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Create a quiz attempt (defaults to in_progress).
     */
    private function createAttempt(User $user, EarTrainingQuiz $quiz, array $overrides = []): EarTrainingQuizAttempt
    {
        return EarTrainingQuizAttempt::create(array_merge([
            'user_id'                => $user->id,
            'ear_training_quiz_id'   => $quiz->id,
            'total_questions'        => 0,
            'correct_answers'        => 0,
            'current_question_index' => 0,
            'score'                  => 0,
            'status'                 => 'in_progress',
            'answered_question_ids'  => [],
            'hint_used_question_ids' => [],
            'total_hints_used'       => 0,
        ], $overrides));
    }

    /**
     * Create a completed quiz attempt in one call.
     *
     * This is the most common ergonomic shortcut: it sets all required
     * fields so the attempt is immediately recognised as "completed".
     *
     * @param  int  $score          0–100 score
     * @param  int  $totalQuestions Number of questions the quiz has
     * @param  int  $correctAnswers Number of correctly answered questions
     */
    private function completeAttempt(
        User $user,
        EarTrainingQuiz $quiz,
        int $score = 100,
        int $totalQuestions = 10,
        int $correctAnswers = 10,
        array $overrides = []
    ): EarTrainingQuizAttempt {
        $answeredIds = [];
        for ($i = 1; $i <= $totalQuestions; $i++) {
            $answeredIds[] = $i;
        }

        return $this->createAttempt($user, $quiz, array_merge([
            'total_questions'       => $totalQuestions,
            'correct_answers'       => $correctAnswers,
            'score'                 => $score,
            'status'                => 'completed',
            'answered_question_ids' => $answeredIds,
        ], $overrides));
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  Auth
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Create and authenticate a user for the test.
     */
    private function actingAsUser(bool $subscribed = false): User
    {
        $user = User::factory()->create([
            'is_subscribed' => $subscribed,
        ]);
        Sanctum::actingAs($user);

        return $user;
    }
    /**
     * Create and authenticate a user with a specific subscription tier.
     * Valid tiers: 'tier_1', 'tier_2', 'tier_3'
     */
    private function actingAsTierUser(string $tier = 'tier_1'): User
    {
        $user = User::factory()->create([
            'subscription_tier' => $tier,
            'is_subscribed'     => $tier !== 'tier_1',
            'plan_name'         => ucfirst(str_replace('_', ' ', $tier)),
        ]);
        Sanctum::actingAs($user);

        return $user;
    }
}
