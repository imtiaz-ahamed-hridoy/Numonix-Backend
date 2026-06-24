<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tests\Helpers\EarTrainingTestHelpers;

class EarTrainingPremiumLockedTest extends TestCase
{
    use RefreshDatabase;
    use EarTrainingTestHelpers;

    // ─────────────────────────────────────────────────────────────────────────
    //  LEVELS API – Structure & Progress
    // ─────────────────────────────────────────────────────────────────────────

    /** @test */
    public function levels_api_returns_levels_with_structure()
    {
        $this->actingAsUser(false);
        $this->createLevel();

        $response = $this->getJson('/api/ear-training/levels');
        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'overall_progress' => ['answered', 'total', 'percent'],
                    'levels' => [
                        '*' => [
                            'id',
                            'name',
                            'level',
                            'subtitle',
                            'short_description',
                            'description',
                            'icon',
                            'level_number',
                            'is_locked',
                            'lock_reason',
                            'accuracy',
                            'exercises_completed',
                            'total_exercises',
                            'best_score',
                            'passed',
                            'last_practised',
                            'state',
                        ],
                    ],
                ],
                'message',
                'status',
            ]);
    }

    /** @test */
    public function draft_level_is_excluded_from_api_response()
    {
        $this->actingAsUser(false);
        $this->createLevel(['status' => 'draft']);
        $this->createLevel(['level' => 'intermediate', 'status' => 'published']);

        $response = $this->getJson('/api/ear-training/levels');
        $response->assertStatus(200);

        $levels = $response->json('data.levels');
        $this->assertCount(1, $levels);
        $this->assertEquals('intermediate', $levels[0]['level']);
    }

    /** @test */
    public function level_exercises_and_accuracy_are_calculated_correctly()
    {
        $user = $this->actingAsUser(false);
        $level = $this->createLevel();
        $quiz = $this->createQuiz($level);
        $q1 = $this->createQuestion($quiz);
        $q2 = $this->createQuestion($quiz);

        // User answered 1 of 2 questions correctly
        $this->completeAttempt($user, $quiz, score: 50, totalQuestions: 2, correctAnswers: 1);

        $response = $this->getJson('/api/ear-training/levels');
        $response->assertStatus(200);

        $levelData = $response->json('data.levels.0');
        $this->assertEquals(2, $levelData['total_exercises']);
        $this->assertEquals(2, $levelData['exercises_completed']);
        $this->assertEquals(50, $levelData['accuracy']);
        $this->assertEquals('practised', $levelData['state']);
        $this->assertEquals(5, $levelData['best_score']);
        $this->assertFalse($levelData['passed']);
        $this->assertNotNull($levelData['last_practised']);
        $this->assertEquals(1, $levelData['level_number']);
        $this->assertEquals($level->level, $levelData['name']);
    }

    /** @test */
    public function level_with_partial_quizzes_has_state_practised()
    {
        $user = $this->actingAsUser(false);

        // Creates a level with 3 quizzes pre-built
        $level = $this->createLevelWithQuizzes(quizCount: 3, questionsPerQuiz: 0);
        $quiz1 = $level->quizzes->first();

        // Complete only quiz 1 — leave quiz 2 and 3 untouched
        $this->completeAttempt($user, $quiz1, score: 80);

        $response = $this->getJson('/api/ear-training/levels');
        $response->assertStatus(200);

        $levelData = $response->json('data.levels.0');
        $this->assertEquals('practised', $levelData['state']);
        $this->assertEquals(8, $levelData['best_score']);
        $this->assertTrue($levelData['passed']);
        $this->assertNotNull($levelData['last_practised']);
        $this->assertEquals(3, $levelData['total_quizzes']);
        $this->assertEquals(1, $levelData['quizzes_completed']);
    }

    /** @test */
    public function level_with_no_attempts_has_state_not_started()
    {
        $this->actingAsUser(false);
        $this->createLevel();

        $response = $this->getJson('/api/ear-training/levels');
        $response->assertStatus(200);

        $levelData = $response->json('data.levels.0');
        $this->assertEquals('not-started', $levelData['state']);
        $this->assertNull($levelData['best_score']);
        $this->assertFalse($levelData['passed']);
        $this->assertNull($levelData['last_practised']);
        $this->assertEquals(0, $levelData['exercises_completed']);
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  QUIZZES BY LEVEL API – Structure & State
    // ─────────────────────────────────────────────────────────────────────────

    /** @test */
    public function quizzes_api_returns_quizzes_with_structure()
    {
        $this->actingAsUser(false);
        $level = $this->createLevel();
        $this->createQuiz($level);

        $response = $this->getJson("/api/ear-training/levels/quizzes/{$level->id}");
        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'level_progress' => ['practised', 'total', 'progress_text'],
                    'quizzes' => [
                        '*' => [
                            'id',
                            'title',
                            'subtitle',
                            'description',
                            'level_id',
                            'level_name',
                            'quiz_number',
                            'is_locked',
                            'lock_reason',
                            'total_questions',
                            'answered_questions',
                            'practised_count',
                            'state',
                            'best_score',
                            'passed',
                            'last_practised',
                            'score',
                        ],
                    ],
                ],
                'message',
                'status',
            ]);
    }

    /** @test */
    public function draft_quiz_is_excluded_from_quizzes_response()
    {
        $this->actingAsUser(false);
        $level = $this->createLevel();
        $this->createQuiz($level, ['title' => 'Published Quiz', 'status' => 'published']);
        $this->createQuiz($level, ['title' => 'Draft Quiz', 'status' => 'draft']);

        $response = $this->getJson("/api/ear-training/levels/quizzes/{$level->id}");
        $response->assertStatus(200);

        $quizzes = $response->json('data.quizzes');
        $this->assertCount(1, $quizzes);
        $this->assertEquals('Published Quiz', $quizzes[0]['title']);
    }

    /** @test */
    public function quizzes_are_ordered_by_id()
    {
        $this->actingAsUser(false);
        $level = $this->createLevel();
        $first = $this->createQuiz($level, ['title' => 'First']);
        $second = $this->createQuiz($level, ['title' => 'Second']);
        $third = $this->createQuiz($level, ['title' => 'Third']);

        $response = $this->getJson("/api/ear-training/levels/quizzes/{$level->id}");
        $response->assertStatus(200);

        $quizzes = $response->json('data.quizzes');
        $this->assertCount(3, $quizzes);
        $this->assertEquals([$first->id, $second->id, $third->id], array_column($quizzes, 'id'));
        // Verify quiz_number matches position
        $this->assertEquals(1, $quizzes[0]['quiz_number']);
        $this->assertEquals(2, $quizzes[1]['quiz_number']);
        $this->assertEquals(3, $quizzes[2]['quiz_number']);
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  QUIZZES BY LEVEL – State transitions
    // ─────────────────────────────────────────────────────────────────────────

    /** @test */
    public function quiz_without_attempt_has_state_not_started()
    {
        $this->actingAsUser(false);
        $level = $this->createLevel();
        $this->createQuiz($level);

        $response = $this->getJson("/api/ear-training/levels/quizzes/{$level->id}");
        $response->assertStatus(200);

        $quiz = $response->json('data.quizzes.0');
        $this->assertEquals('not-started', $quiz['state']);
        $this->assertEquals(0, $quiz['score']);
        $this->assertNull($quiz['best_score']);
        $this->assertFalse($quiz['passed']);
        $this->assertNull($quiz['last_practised']);
        $this->assertEquals(0, $quiz['practised_count']);
        $this->assertEquals(0, $quiz['answered_questions']);
    }

    /** @test */
    public function quiz_with_completed_attempt_has_state_practised()
    {
        $user = $this->actingAsUser(false);
        $level = $this->createLevel();
        $quiz = $this->createQuiz($level);

        $this->completeAttempt($user, $quiz, score: 50, totalQuestions: 10, correctAnswers: 5);

        $response = $this->getJson("/api/ear-training/levels/quizzes/{$level->id}");
        $response->assertStatus(200);

        $quizData = $response->json('data.quizzes.0');
        $this->assertEquals('practised', $quizData['state']);
        $this->assertEquals(5, $quizData['score']);
        $this->assertEquals(5, $quizData['best_score']);
        $this->assertFalse($quizData['passed']);
        $this->assertNotNull($quizData['last_practised']);
        $this->assertEquals(1, $quizData['practised_count']);
        $this->assertEquals(10, $quizData['answered_questions']);
    }

    /** @test */
    public function quiz_with_in_progress_attempt_has_state_practised()
    {
        $user = $this->actingAsUser(false);
        $level = $this->createLevel();
        $quiz = $this->createQuiz($level);

        $this->createAttempt($user, $quiz, [
            'correct_answers' => 2,
            'total_questions' => 10,
            'answered_question_ids' => [1, 2, 3],
            'score' => 20,
            'status' => 'in_progress',
        ]);

        $response = $this->getJson("/api/ear-training/levels/quizzes/{$level->id}");
        $response->assertStatus(200);

        $quizData = $response->json('data.quizzes.0');
        $this->assertEquals('practised', $quizData['state']);
        $this->assertEquals(2, $quizData['score']);
        $this->assertEquals(2, $quizData['best_score']);
        $this->assertFalse($quizData['passed']);
        $this->assertEquals(1, $quizData['practised_count']);
        $this->assertEquals(3, $quizData['answered_questions']);
    }

    /** @test */
    public function level_progress_is_calculated_correctly_for_quizzes()
    {
        $user = $this->actingAsUser(false);
        $level = $this->createLevel();
        $quiz1 = $this->createQuiz($level, ['title' => 'Quiz 1']);
        $quiz2 = $this->createQuiz($level, ['title' => 'Quiz 2']);

        // Complete only quiz 1
        $this->completeAttempt($user, $quiz1, score: 100);

        $response = $this->getJson("/api/ear-training/levels/quizzes/{$level->id}");
        $response->assertStatus(200);

        $progress = $response->json('data.level_progress');
        $this->assertEquals(1, $progress['practised']);
        $this->assertEquals(2, $progress['total']);
        $this->assertEquals('1/2 practised', $progress['progress_text']);
        $this->assertEquals(50, $progress['percent']);
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  QUESTIONS BY QUIZ API
    // ─────────────────────────────────────────────────────────────────────────

    /** @test */
    public function questions_by_quiz_returns_questions()
    {
        $this->actingAsUser(false);
        $level = $this->createLevel();
        $quiz = $this->createQuiz($level);
        $this->createQuestion($quiz, ['question_text' => 'Test question?']);

        $response = $this->getJson("/api/ear-training/quizzes/questions/{$quiz->id}");
        $response->assertStatus(200);

        $questions = $response->json('data');
        $this->assertCount(1, $questions);
        $this->assertEquals('Test question?', $questions[0]['question_text']);
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  RETRY & BEST SCORE
    // ─────────────────────────────────────────────────────────────────────────

    /** @test */
    public function best_score_reflects_highest_attempt_after_multiple_retries()
    {
        $user = $this->actingAsUser(false);
        $level = $this->createLevel();
        $quiz = $this->createQuiz($level);

        // First attempt: score 50
        $this->completeAttempt($user, $quiz, score: 50, totalQuestions: 10, correctAnswers: 5);

        // Second attempt (retry): score 90 — higher, should become best_score
        $this->completeAttempt($user, $quiz, score: 90, totalQuestions: 10, correctAnswers: 9);

        // ── Verify on the levels endpoint ──────────────────────────
        $levelsResponse = $this->getJson('/api/ear-training/levels');
        $levelsResponse->assertStatus(200);

        $levelData = $levelsResponse->json('data.levels.0');
        $this->assertEquals(9, $levelData['best_score'], 'best_score should be 9 (highest attempt, /10)');
        $this->assertTrue($levelData['passed']);
        $this->assertNotNull($levelData['last_practised']);
        $this->assertEquals('practised', $levelData['state']);

        // ── Verify on the quizzes endpoint ─────────────────────────
        $quizzesResponse = $this->getJson("/api/ear-training/levels/quizzes/{$level->id}");
        $quizzesResponse->assertStatus(200);

        $quizData = $quizzesResponse->json('data.quizzes.0');
        $this->assertEquals(9, $quizData['best_score'], 'best_score should be 9 (highest of 5 and 9, /10)');
        $this->assertEquals(9, $quizData['score'], 'score should reflect latest attempt (9 = 90/10)');
        $this->assertTrue($quizData['passed']);
        $this->assertEquals(2, $quizData['practised_count'], 'two retries means practised_count = 2');
        $this->assertEquals(10, $quizData['answered_questions']);
        $this->assertEquals('practised', $quizData['state']);
    }

    /** @test */
    public function best_score_does_not_decrease_on_lower_retry()
    {
        $user = $this->actingAsUser(false);
        $level = $this->createLevel();
        $quiz = $this->createQuiz($level);

        // First attempt: score 100 (perfect)
        $this->completeAttempt($user, $quiz, score: 100);

        // Second attempt: score 40 — worse, best_score should stay 100
        $this->completeAttempt($user, $quiz, score: 40, totalQuestions: 10, correctAnswers: 4);

        $response = $this->getJson('/api/ear-training/levels');
        $response->assertStatus(200);

        $levelData = $response->json('data.levels.0');
        $this->assertEquals(10, $levelData['best_score'], 'best_score should remain 10 after a lower retry');
        $this->assertTrue($levelData['passed']);
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  OVERALL PROGRESS FROM LEVELS API
    // ─────────────────────────────────────────────────────────────────────────

    /** @test */
    public function overall_progress_is_calculated_correctly()
    {
        $user = $this->actingAsUser(false);
        $level = $this->createLevel();
        $quiz = $this->createQuiz($level);
        $this->createQuestion($quiz);
        $this->createQuestion($quiz);

        // User answered 1 question
        $this->createAttempt($user, $quiz, [
            'correct_answers' => 1,
            'total_questions' => 2,
            'answered_question_ids' => [1],
            'score' => 50,
            'status' => 'in_progress',
        ]);

        $response = $this->getJson('/api/ear-training/levels');
        $response->assertStatus(200);

        $progress = $response->json('data.overall_progress');
        $this->assertEquals(1, $progress['answered']);
        $this->assertEquals(2, $progress['total']);
        $this->assertEquals(50, $progress['percent']);
    }
}
