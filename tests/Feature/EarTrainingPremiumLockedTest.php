<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;
use App\Models\EarTrainingLevel;
use App\Models\EarTrainingQuiz;
use App\Models\EarTrainingQuestion;
use App\Models\EarTrainingQuizAttempt;
use Laravel\Sanctum\Sanctum;

class EarTrainingPremiumLockedTest extends TestCase
{
    use RefreshDatabase;

    private function createLevel(array $overrides = []): EarTrainingLevel
    {
        return EarTrainingLevel::create(array_merge([
            'level' => 'beginner',
            'short_description' => 'Test level',
            'description' => 'Test description',
            'status' => 'published',
        ], $overrides));
    }

    private function createQuiz(EarTrainingLevel $level, array $overrides = []): EarTrainingQuiz
    {
        return EarTrainingQuiz::create(array_merge([
            'ear_training_level_id' => $level->id,
            'title' => 'Test Quiz',
            'description' => 'Test quiz description',
            'order' => 1,
            'status' => 'published',
        ], $overrides));
    }

    private function createQuestion(EarTrainingQuiz $quiz, array $overrides = []): EarTrainingQuestion
    {
        return EarTrainingQuestion::create(array_merge([
            'ear_training_quiz_id' => $quiz->id,
            'question_text' => 'Which flow do you hear?',
            'audio_url' => 'https://example.com/audio.mp3',
            'tonic_root_hint' => 'TONIC ROOT 1 (Tonic)',
            'options' => ['T > S > T', 'T > D > T', 'S > T > S', 'T > S > D > T'],
            'correct_answer' => 0,
        ], $overrides));
    }

    private function createAttempt(User $user, EarTrainingQuiz $quiz, array $overrides = []): EarTrainingQuizAttempt
    {
        return EarTrainingQuizAttempt::create(array_merge([
            'user_id' => $user->id,
            'ear_training_quiz_id' => $quiz->id,
            'total_questions' => 0,
            'correct_answers' => 0,
            'current_question_index' => 0,
            'score' => 0,
            'status' => 'in_progress',
            'answered_question_ids' => [],
            'hint_used_question_ids' => [],
            'total_hints_used' => 0,
        ], $overrides));
    }

    private function actingAsUser(bool $subscribed = false): User
    {
        $user = User::factory()->create([
            'is_subscribed' => $subscribed,
        ]);
        Sanctum::actingAs($user);
        return $user;
    }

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
                    'overall_progress' => ['completed', 'total'],
                    'levels' => [
                        '*' => [
                            'id',
                            'level',
                            'short_description',
                            'description',
                            'is_locked',
                            'lock_reason',
                            'accuracy',
                            'exercises_completed',
                            'total_exercises',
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
        $this->createAttempt($user, $quiz, [
            'correct_answers' => 1,
            'total_questions' => 2,
            'answered_question_ids' => [$q1->id, $q2->id],
            'score' => 50,
            'status' => 'completed',
        ]);

        $response = $this->getJson('/api/ear-training/levels');
        $response->assertStatus(200);

        $levelData = $response->json('data.levels.0');
        $this->assertEquals(2, $levelData['total_exercises']);
        $this->assertEquals(2, $levelData['exercises_completed']);
        $this->assertEquals(50, $levelData['accuracy']);
        $this->assertEquals('completed', $levelData['state']);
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
                'success',
                'level_progress' => ['completed', 'total', 'progress_text'],
                'quizzes' => [
                    '*' => [
                        'id',
                        'title',
                        'description',
                        'order',
                        'is_locked',
                        'lock_reason',
                        'total_questions',
                        'state',
                        'score',
                    ],
                ],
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

        $quizzes = $response->json('quizzes');
        $this->assertCount(1, $quizzes);
        $this->assertEquals('Published Quiz', $quizzes[0]['title']);
    }

    /** @test */
    public function quizzes_are_ordered_by_order_field()
    {
        $this->actingAsUser(false);
        $level = $this->createLevel();
        $this->createQuiz($level, ['title' => 'Second', 'order' => 2]);
        $this->createQuiz($level, ['title' => 'First', 'order' => 1]);
        $this->createQuiz($level, ['title' => 'Third', 'order' => 3]);

        $response = $this->getJson("/api/ear-training/levels/quizzes/{$level->id}");
        $response->assertStatus(200);

        $quizzes = $response->json('quizzes');
        $this->assertCount(3, $quizzes);
        $this->assertEquals('First', $quizzes[0]['title']);
        $this->assertEquals('Second', $quizzes[1]['title']);
        $this->assertEquals('Third', $quizzes[2]['title']);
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

        $quiz = $response->json('quizzes.0');
        $this->assertEquals('not started', $quiz['state']);
        $this->assertEquals(0, $quiz['score']);
    }

    /** @test */
    public function quiz_with_completed_attempt_has_state_completed()
    {
        $user = $this->actingAsUser(false);
        $level = $this->createLevel();
        $quiz = $this->createQuiz($level);

        $this->createAttempt($user, $quiz, [
            'correct_answers' => 5,
            'total_questions' => 10,
            'answered_question_ids' => [1, 2, 3, 4, 5, 6, 7, 8, 9, 10],
            'score' => 50,
            'status' => 'completed',
        ]);

        $response = $this->getJson("/api/ear-training/levels/quizzes/{$level->id}");
        $response->assertStatus(200);

        $quizData = $response->json('quizzes.0');
        $this->assertEquals('completed', $quizData['state']);
        $this->assertEquals(50, $quizData['score']);
    }

    /** @test */
    public function quiz_with_in_progress_attempt_has_state_in_progress()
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

        $quizData = $response->json('quizzes.0');
        $this->assertEquals('in progress', $quizData['state']);
        $this->assertEquals(20, $quizData['score']);
    }

    /** @test */
    public function level_progress_is_calculated_correctly_for_quizzes()
    {
        $user = $this->actingAsUser(false);
        $level = $this->createLevel();
        $quiz1 = $this->createQuiz($level, ['title' => 'Quiz 1', 'order' => 1]);
        $quiz2 = $this->createQuiz($level, ['title' => 'Quiz 2', 'order' => 2]);

        // Complete only quiz 1
        $this->createAttempt($user, $quiz1, [
            'correct_answers' => 10,
            'total_questions' => 10,
            'answered_question_ids' => [1, 2, 3, 4, 5, 6, 7, 8, 9, 10],
            'score' => 100,
            'status' => 'completed',
        ]);

        $response = $this->getJson("/api/ear-training/levels/quizzes/{$level->id}");
        $response->assertStatus(200);

        $progress = $response->json('level_progress');
        $this->assertEquals(1, $progress['completed']);
        $this->assertEquals(2, $progress['total']);
        $this->assertEquals('1/2 completed', $progress['progress_text']);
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
        $this->assertEquals(1, $progress['completed']);
        $this->assertEquals(2, $progress['total']);
    }
}
