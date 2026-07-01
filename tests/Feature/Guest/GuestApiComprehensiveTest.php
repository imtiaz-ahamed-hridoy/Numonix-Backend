<?php

namespace Tests\Feature\Guest;

use App\Models\EarTrainingLevel;
use App\Models\EarTrainingQuestion;
use App\Models\EarTrainingQuiz;
use App\Models\GuestDevice;
use App\Models\Learning;
use App\Models\LearningPage;
use App\Models\LearningPageElement;
use App\Models\Quiz;
use App\Models\QuizQuestion;
use App\Services\GuestFingerprintService;
use Database\Seeders\GuestAccessSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Helpers\EarTrainingTestHelpers;
use Tests\TestCase;

/**
 * Comprehensive test suite for all guest-aware API routes.
 *
 * Every guest request MUST include all three headers:
 *   X-Guest-Device-Id
 *   X-Guest-Token
 *   X-Guest-Fingerprint  (HMAC-SHA256 of device_id|token with APP_KEY)
 *
 * Tests cover:
 *   1. Middleware validation (missing/empty/wrong headers)
 *   2. Learning routes (index, categories, show, complete, checklist)
 *   3. Ear training routes (levels, quizzes, submit, next-question, hints)
 *   4. Quiz routes (byLearning, check-answer, submit, review, retry)
 *   5. User progress route
 *   6. Cookie settings routes
 *   7. Registration sync with guest data
 *   8. Guest device GET endpoint
 */
class GuestApiComprehensiveTest extends TestCase
{
    use RefreshDatabase, EarTrainingTestHelpers;

    protected GuestDevice $device;
    protected string $deviceId;
    protected string $token;
    protected string $fingerprint;
    private GuestFingerprintService $fingerprintService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fingerprintService = app(GuestFingerprintService::class);
        $this->seed(GuestAccessSettingSeeder::class);

        // Create a single reusable guest device for tests that need valid credentials
        $this->deviceId   = 'test_device_' . Str::random(8);
        $this->token      = 'test_token_' . Str::random(8);
        $this->fingerprint = $this->fingerprintService->compute($this->deviceId, $this->token);

        $this->device = GuestDevice::create([
            'device_id'         => $this->deviceId,
            'token'             => $this->token,
            'guest_fingerprint' => $this->fingerprint,
        ]);
    }

    /**
     * Get the headers array with all 3 guest headers.
     */
    private function guestHeaders(): array
    {
        return [
            'X-Guest-Device-Id'   => $this->deviceId,
            'X-Guest-Token'       => $this->token,
            'X-Guest-Fingerprint' => $this->fingerprint,
        ];
    }

    /**
     * Get headers with an invalid (wrong) fingerprint.
     */
    private function wrongFingerprintHeaders(): array
    {
        return [
            'X-Guest-Device-Id'   => $this->deviceId,
            'X-Guest-Token'       => $this->token,
            'X-Guest-Fingerprint' => 'invalid_fingerprint_here',
        ];
    }

    /* ==================================================================
     * SECTION 1: Middleware Validation
     *
     * The ValidateGuestHeaders middleware MUST reject requests that:
     *   - Omit any of the 3 headers → 422
     *   - Send empty headers → 422
     *   - Send a wrong fingerprint → 422
     *   - Provide credentials for a non-existent device → 401
     *   - Try to use a migrated device → 409
     * ================================================================*/

    /** @test */
    public function missing_all_headers_returns_422(): void
    {
        $response = $this->getJson('/api/learnings');
        $response->assertStatus(422);
        $response->assertJsonPath('status', 422);
        $response->assertJsonStructure(['message', 'errors', 'status']);
    }

    /** @test */
    public function missing_device_id_header_returns_422(): void
    {
        $response = $this->withHeaders([
            'X-Guest-Token'       => $this->token,
            'X-Guest-Fingerprint' => $this->fingerprint,
        ])->getJson('/api/learnings');

        $response->assertStatus(422);
    }

    /** @test */
    public function missing_token_header_returns_422(): void
    {
        $response = $this->withHeaders([
            'X-Guest-Device-Id'   => $this->deviceId,
            'X-Guest-Fingerprint' => $this->fingerprint,
        ])->getJson('/api/learnings');

        $response->assertStatus(422);
    }

    /** @test */
    public function missing_fingerprint_header_returns_422(): void
    {
        $response = $this->withHeaders([
            'X-Guest-Device-Id' => $this->deviceId,
            'X-Guest-Token'     => $this->token,
        ])->getJson('/api/learnings');

        $response->assertStatus(422);
    }

    /** @test */
    public function wrong_fingerprint_returns_422(): void
    {
        $response = $this->withHeaders($this->wrongFingerprintHeaders())
            ->getJson('/api/learnings');

        $response->assertStatus(422);
        $response->assertJsonPath('status', 422);
        $response->assertJsonPath('errors.X-Guest-Fingerprint.0', 'The provided fingerprint is invalid. It must match the HMAC-SHA256 of device_id and token signed with APP_KEY.');
    }

    /** @test */
    public function fingerprint_header_whitespace_is_normalized(): void
    {
        $response = $this->withHeaders([
            'X-Guest-Device-Id'   => '  ' . $this->deviceId . '  ',
            'X-Guest-Token'       => "\t" . $this->token . "\n",
            'X-Guest-Fingerprint' => '  ' . $this->fingerprint . '  ',
        ])->getJson('/api/learnings');

        $response->assertStatus(200);
    }

    /** @test */
    public function non_existent_device_returns_401(): void
    {
        $response = $this->withHeaders([
            'X-Guest-Device-Id'   => 'non_existent_device',
            'X-Guest-Token'       => 'non_existent_token',
            'X-Guest-Fingerprint' =>        $this->fingerprintService->compute('non_existent_device', 'non_existent_token'),
        ])->getJson('/api/learnings');

        $response->assertStatus(401);
        $response->assertJsonPath('status', 401);
        $response->assertJsonPath('message', 'Invalid guest credentials.');
    }

    /** @test */
    public function migrated_device_returns_409(): void
    {
        $user = \App\Models\User::factory()->create();
        $this->device->update(['user_id' => $user->id]);

        $response = $this->withHeaders($this->guestHeaders())
            ->getJson('/api/learnings');

        $response->assertStatus(409);
        $response->assertJsonPath('status', 409);
        $response->assertJsonPath('message', 'This guest device has already been registered to a user.');
    }

    /* ==================================================================
     * SECTION 2: Learning Routes
     *
     * All learning routes require the 3 guest headers and must return
     * proper learning data with access control flags.
     * ================================================================*/

    /** @test */
    public function guest_can_fetch_learnings_index(): void
    {
        // Create some learnings
        Learning::create([
            'title'        => 'Test Lesson',
            'subtitle'     => 'Test subtitle',
            'slug'         => 'test-lesson',
            'category'     => 'lesson',
            'read_time'    => '5 min',
            'summary'      => 'Test summary',
            'is_published' => true,
            'status'       => 'active',
        ]);

        $response = $this->withHeaders($this->guestHeaders())
            ->getJson('/api/learnings');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                'categories',
                'learnings' => [
                    '*' => [
                        'id', 'title', 'category', 'is_locked', 'is_premium',
                        'is_guest_accessible', 'is_completed',
                    ],
                ],
            ],
        ]);
        $this->assertCount(1, $response->json('data.learnings'));
    }

    /** @test */
    public function guest_can_fetch_lessons_category(): void
    {
        Learning::create([
            'title'        => 'Test Lesson',
            'subtitle'     => 'Test subtitle',
            'slug'         => 'test-lesson',
            'category'     => 'lesson',
            'read_time'    => '5 min',
            'summary'      => 'Test summary',
            'is_published' => true,
            'status'       => 'active',
        ]);

        $response = $this->withHeaders($this->guestHeaders())
            ->getJson('/api/learnings/lessons');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                'category_info',
                'learnings',
            ],
        ]);
    }

    /** @test */
    public function guest_can_fetch_core_theory(): void
    {
        Learning::create([
            'title'        => 'Test Core Theory',
            'subtitle'     => 'Test',
            'slug'         => 'test-core',
            'category'     => 'core_theory',
            'read_time'    => '5 min',
            'summary'      => 'Test',
            'is_published' => true,
            'status'       => 'active',
        ]);

        $response = $this->withHeaders($this->guestHeaders())
            ->getJson('/api/learnings/core-theory');

        $response->assertStatus(200);
        $response->assertJsonPath('data.is_hidden', false);
    }

    /** @test */
    public function guest_can_fetch_learning_detail(): void
    {
        $learning = Learning::create([
            'title'        => 'Detail Test',
            'subtitle'     => 'Test',
            'slug'         => 'detail-test',
            'category'     => 'lesson',
            'read_time'    => '5 min',
            'summary'      => 'Test',
            'is_published' => true,
            'status'       => 'active',
        ]);
        $page = LearningPage::create([
            'learning_id' => $learning->id,
            'page_number' => 1,
            'title'       => 'Page 1',
        ]);
        LearningPageElement::create([
            'learning_page_id' => $page->id,
            'type'             => 'text',
            'data'             => json_encode(['text' => 'Hello world']),
        ]);

        $response = $this->withHeaders($this->guestHeaders())
            ->getJson("/api/learnings/show/{$learning->id}");

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                'learning' => [
                    'id', 'title', 'tabs', 'pages', 'is_guest_accessible',
                ],
            ],
        ]);
    }

    /** @test */
    public function guest_can_fetch_learning_summary(): void
    {
        $learning = Learning::create([
            'title'        => 'Summary Test',
            'subtitle'     => 'Test',
            'slug'         => 'summary-test',
            'category'     => 'lesson',
            'read_time'    => '5 min',
            'summary'      => 'Takeaway 1|Takeaway 2',
            'is_published' => true,
            'status'       => 'active',
        ]);

        $response = $this->withHeaders($this->guestHeaders())
            ->getJson("/api/learnings/summary/{$learning->id}");

        $response->assertStatus(200);
        $response->assertJsonPath('data.learning_title', 'Summary Test');
    }

    /** @test */
    public function guest_can_mark_learning_as_completed(): void
    {
        $learning = Learning::create([
            'title'        => 'Complete Test',
            'subtitle'     => 'Test',
            'slug'         => 'complete-test',
            'category'     => 'lesson',
            'read_time'    => '5 min',
            'summary'      => 'Test',
            'is_published' => true,
            'status'       => 'active',
        ]);

        $response = $this->withHeaders($this->guestHeaders())
            ->postJson('/api/learnings/completed', [
                'learning_id' => $learning->id,
            ]);

        $response->assertStatus(200);
        $response->assertJsonPath('data.is_guest', true);
        $response->assertJsonPath('data.is_completed', true);

        // Verify progress was persisted with guest_device_id
        $this->assertDatabaseHas('learning_user_progress', [
            'learning_id'     => $learning->id,
            'guest_device_id' => $this->device->id,
            'is_completed'    => true,
        ]);
    }

    /** @test */
    public function guest_learning_completion_is_idempotent(): void
    {
        $learning = Learning::create([
            'title'        => 'Idempotent Test',
            'subtitle'     => 'Test',
            'slug'         => 'idempotent-test',
            'category'     => 'lesson',
            'read_time'    => '5 min',
            'summary'      => 'Test',
            'is_published' => true,
            'status'       => 'active',
        ]);

        // Complete twice
        $this->withHeaders($this->guestHeaders())
            ->postJson('/api/learnings/completed', ['learning_id' => $learning->id])
            ->assertStatus(200);

        $this->withHeaders($this->guestHeaders())
            ->postJson('/api/learnings/completed', ['learning_id' => $learning->id])
            ->assertStatus(200);

        // Should only have ONE progress record
        $this->assertEquals(1, \App\Models\LearningUserProgress::count());
    }

    /* ==================================================================
     * SECTION 3: Home Route
     * ================================================================*/

    /** @test */
    public function guest_can_fetch_home(): void
    {
        $response = $this->withHeaders($this->guestHeaders())
            ->getJson('/api/home');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                'greeting', 'headline', 'modules',
            ],
        ]);
        // Guest should not have continue_learning (only for authenticated users)
        $this->assertNull($response->json('data.continue_learning'));
    }

    /* ==================================================================
     * SECTION 4: Ear Training Routes
     * ================================================================*/

    /** @test */
    public function guest_can_fetch_ear_training_levels(): void
    {
        $this->createLevelWithQuizzes(1, 2, ['level' => 'beginner']);

        $response = $this->withHeaders($this->guestHeaders())
            ->getJson('/api/ear-training/levels');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                'overall_progress',
                'levels' => [
                    '*' => [
                        'id', 'name', 'is_locked', 'is_guest_accessible',
                        'status',
                    ],
                ],
            ],
        ]);
    }

    /** @test */
    public function guest_can_fetch_level_quizzes(): void
    {
        $level = $this->createLevelWithQuizzes(1, 2, ['level' => 'beginner']);

        $response = $this->withHeaders($this->guestHeaders())
            ->getJson("/api/ear-training/levels/quizzes/{$level->id}");

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                'quizzes' => [
                    '*' => [
                        'id', 'title', 'exercises',
                    ],
                ],
            ],
        ]);
    }

    /** @test */
    public function guest_can_fetch_quiz_questions(): void
    {
        $level = $this->createLevelWithQuizzes(1, 2, ['level' => 'beginner']);
        $quiz = $level->quizzes->first();

        $response = $this->withHeaders($this->guestHeaders())
            ->getJson("/api/ear-training/quizzes/questions/{$quiz->id}");

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                '*' => [
                    'id', 'question_text', 'options',
                ],
            ],
        ]);
    }

    /** @test */
    public function guest_can_submit_ear_training_quiz(): void
    {
        $level = $this->createLevelWithQuizzes(1, 2, ['level' => 'beginner']);
        $quiz = $level->quizzes->first();
        $question = $quiz->questions->first();

        $response = $this->withHeaders($this->guestHeaders())
            ->postJson("/api/ear-training/submit/{$quiz->id}", [
                'answers' => [
                    ['question_id' => $question->id, 'answer' => 0],
                ],
            ]);

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                'result' => [
                    'score', 'correct_answers', 'total_questions',
                    'attempt_id', 'is_guest',
                ],
            ],
        ]);
        $response->assertJsonPath('data.result.is_guest', true);

        // Verify attempt was linked to guest_device_id
        $this->assertDatabaseHas('ear_training_quiz_attempts', [
            'ear_training_quiz_id' => $quiz->id,
            'guest_device_id'      => $this->device->id,
        ]);
    }

    /** @test */
    public function guest_can_start_and_navigate_ear_training_quiz(): void
    {
        $level = $this->createLevelWithQuizzes(1, 3, ['level' => 'beginner']);
        $quiz = $level->quizzes->first();
        $question1 = $quiz->questions[0];
        $question2 = $quiz->questions[1];

        // Step 1: Next question (start quiz)
        $response = $this->withHeaders($this->guestHeaders())
            ->postJson('/api/ear-training/next-question', [
                'quiz_id'     => $quiz->id,
                'question_id' => $question1->id,
                'answer'      => 0,
            ]);

        $response->assertStatus(200);
        $this->assertFalse($response->json('data.quiz_completed'));

        // Step 2: Go to next question
        $response = $this->withHeaders($this->guestHeaders())
            ->postJson('/api/ear-training/next-question', [
                'quiz_id'     => $quiz->id,
                'question_id' => $question2->id,
                'answer'      => 0,
            ]);

        $response->assertStatus(200);

        // Step 3: Go back to previous question
        $response = $this->withHeaders($this->guestHeaders())
            ->postJson('/api/ear-training/previous-question', [
                'quiz_id'     => $quiz->id,
                'question_id' => $question2->id,
            ]);

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                'previous_question' => [
                    'id', 'question_text',
                ],
            ],
        ]);
    }

    /** @test */
    public function guest_can_get_tonic_root_hint(): void
    {
        $level = $this->createLevelWithQuizzes(1, 2, ['level' => 'beginner']);
        $quiz = $level->quizzes->first();
        $question = $quiz->questions->first();

        $response = $this->withHeaders($this->guestHeaders())
            ->getJson("/api/ear-training/tonic-root-hint/{$question->id}");

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                'tonic_root_hint',
            ],
        ]);
    }

    /** @test */
    public function guest_can_get_level_complete(): void
    {
        $level = $this->createLevelWithQuizzes(1, 2, ['level' => 'beginner']);

        $response = $this->withHeaders($this->guestHeaders())
            ->getJson("/api/ear-training/level-complete/{$level->id}");

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                'title', 'level', 'stats',
            ],
        ]);
    }

    /* ==================================================================
     * SECTION 5: Quiz Routes
     * ================================================================*/

    /** @test */
    public function guest_can_fetch_quiz_by_learning(): void
    {
        $learning = Learning::create([
            'title'        => 'Quiz Learning',
            'subtitle'     => 'Test',
            'slug'         => 'quiz-learning',
            'category'     => 'lesson',
            'read_time'    => '5 min',
            'summary'      => 'Test',
            'is_published' => true,
            'status'       => 'active',
        ]);
        $quiz = Quiz::create([
            'learning_id' => $learning->id,
            'status'      => 'published',
        ]);
        QuizQuestion::create([
            'quiz_id'        => $quiz->id,
            'type'           => 'mcq',
            'question_text'  => 'What is T?',
            'options'        => ['Tonic', 'Subdominant', 'Dominant'],
            'correct_answer' => 0,
        ]);

        $response = $this->withHeaders($this->guestHeaders())
            ->getJson("/api/quiz/by-learning/{$learning->id}");

        $response->assertStatus(200);
        $response->assertJsonPath('data.quiz.is_guest', true);
        $response->assertJsonStructure([
            'data' => [
                'quiz', 'questions',
            ],
        ]);
    }

    /** @test */
    public function guest_can_check_single_answer(): void
    {
        $learning = Learning::create([
            'title'        => 'Check Answer',
            'subtitle'     => 'Test',
            'slug'         => 'check-answer',
            'category'     => 'lesson',
            'read_time'    => '5 min',
            'summary'      => 'Test',
            'is_published' => true,
            'status'       => 'active',
        ]);
        $quiz = Quiz::create(['learning_id' => $learning->id, 'status' => 'published']);
        $question = QuizQuestion::create([
            'quiz_id'        => $quiz->id,
            'type'           => 'mcq',
            'question_text'  => 'What is T?',
            'options'        => ['Tonic', 'Subdominant', 'Dominant'],
            'correct_answer' => 0,
        ]);

        $response = $this->withHeaders($this->guestHeaders())
            ->postJson('/api/quiz/check-answer', [
                'question_id' => $question->id,
                'answer'      => 0,
            ]);

        $response->assertStatus(200);
        $response->assertJsonPath('data.is_correct', true);
    }

    /** @test */
    public function guest_can_submit_quiz(): void
    {
        $learning = Learning::create([
            'title'        => 'Submit Quiz',
            'subtitle'     => 'Test',
            'slug'         => 'submit-quiz',
            'category'     => 'lesson',
            'read_time'    => '5 min',
            'summary'      => 'Test',
            'is_published' => true,
            'status'       => 'active',
        ]);
        $quiz = Quiz::create(['learning_id' => $learning->id, 'status' => 'published']);
        $question = QuizQuestion::create([
            'quiz_id'        => $quiz->id,
            'type'           => 'mcq',
            'question_text'  => 'What is T?',
            'options'        => ['Tonic', 'Subdominant', 'Dominant'],
            'correct_answer' => 0,
        ]);

        $response = $this->withHeaders($this->guestHeaders())
            ->postJson("/api/quiz/submit/{$learning->id}", [
                'answers' => [
                    ['question_id' => $question->id, 'answer' => 0],
                ],
            ]);

        $response->assertStatus(200);
        $response->assertJsonPath('data.result.is_guest', true);
        $response->assertJsonPath('data.result.score', 100);

        // Verify attempt was linked to guest_device_id
        $this->assertDatabaseHas('quiz_attempts', [
            'quiz_id'        => $quiz->id,
            'guest_device_id' => $this->device->id,
        ]);
    }

    /** @test */
    public function guest_can_review_attempt(): void
    {
        $learning = Learning::create([
            'title'        => 'Review Quiz',
            'subtitle'     => 'Test',
            'slug'         => 'review-quiz',
            'category'     => 'lesson',
            'read_time'    => '5 min',
            'summary'      => 'Test',
            'is_published' => true,
            'status'       => 'active',
        ]);
        $quiz = Quiz::create(['learning_id' => $learning->id, 'status' => 'published']);
        $question = QuizQuestion::create([
            'quiz_id'        => $quiz->id,
            'type'           => 'mcq',
            'question_text'  => 'What is T?',
            'options'        => ['Tonic', 'Subdominant', 'Dominant'],
            'correct_answer' => 0,
        ]);

        // Submit first to create an attempt
        $submitResponse = $this->withHeaders($this->guestHeaders())
            ->postJson("/api/quiz/submit/{$learning->id}", [
                'answers' => [
                    ['question_id' => $question->id, 'answer' => 0],
                ],
            ]);

        $attemptId = $submitResponse->json('data.result.attempt_id');

        // Then review
        $response = $this->withHeaders($this->guestHeaders())
            ->getJson("/api/quiz/review/{$attemptId}");

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                'title', 'score', 'correct_answers', 'total_questions', 'items',
            ],
        ]);
    }

    /** @test */
    public function guest_can_review_by_learning(): void
    {
        $learning = Learning::create([
            'title'        => 'Review By Learning',
            'subtitle'     => 'Test',
            'slug'         => 'review-by-learning',
            'category'     => 'lesson',
            'read_time'    => '5 min',
            'summary'      => 'Test',
            'is_published' => true,
            'status'       => 'active',
        ]);
        $quiz = Quiz::create(['learning_id' => $learning->id, 'status' => 'published']);
        $question = QuizQuestion::create([
            'quiz_id'        => $quiz->id,
            'type'           => 'mcq',
            'question_text'  => 'What is T?',
            'options'        => ['Tonic', 'Subdominant', 'Dominant'],
            'correct_answer' => 0,
        ]);

        // Submit to create attempt
        $this->withHeaders($this->guestHeaders())
            ->postJson("/api/quiz/submit/{$learning->id}", [
                'answers' => [
                    ['question_id' => $question->id, 'answer' => 0],
                ],
            ]);

        // Review by learning
        $response = $this->withHeaders($this->guestHeaders())
            ->getJson("/api/quiz/review-by-learning/{$learning->id}");

        $response->assertStatus(200);
    }

    /** @test */
    public function guest_can_get_attempt_details(): void
    {
        $learning = Learning::create([
            'title'        => 'Attempt Details',
            'subtitle'     => 'Test',
            'slug'         => 'attempt-details',
            'category'     => 'lesson',
            'read_time'    => '5 min',
            'summary'      => 'Test',
            'is_published' => true,
            'status'       => 'active',
        ]);
        $quiz = Quiz::create(['learning_id' => $learning->id, 'status' => 'published']);
        $question = QuizQuestion::create([
            'quiz_id'        => $quiz->id,
            'type'           => 'mcq',
            'question_text'  => 'What is T?',
            'options'        => ['Tonic', 'Subdominant', 'Dominant'],
            'correct_answer' => 0,
        ]);

        $submitResponse = $this->withHeaders($this->guestHeaders())
            ->postJson("/api/quiz/submit/{$learning->id}", [
                'answers' => [
                    ['question_id' => $question->id, 'answer' => 0],
                ],
            ]);

        $attemptId = $submitResponse->json('data.result.attempt_id');

        $response = $this->withHeaders($this->guestHeaders())
            ->getJson("/api/quiz/attempt-details/{$attemptId}");

        $response->assertStatus(200);
    }

    /** @test */
    public function guest_can_retry_quiz(): void
    {
        $learning = Learning::create([
            'title'        => 'Retry Quiz',
            'subtitle'     => 'Test',
            'slug'         => 'retry-quiz',
            'category'     => 'lesson',
            'read_time'    => '5 min',
            'summary'      => 'Test',
            'is_published' => true,
            'status'       => 'active',
        ]);
        $quiz = Quiz::create(['learning_id' => $learning->id, 'status' => 'published']);
        QuizQuestion::create([
            'quiz_id'        => $quiz->id,
            'type'           => 'mcq',
            'question_text'  => 'What is T?',
            'options'        => ['Tonic', 'Subdominant', 'Dominant'],
            'correct_answer' => 0,
        ]);

        // Submit once
        $this->withHeaders($this->guestHeaders())
            ->postJson("/api/quiz/submit/{$learning->id}", [
                'answers' => [
                    ['question_id' => 1, 'answer' => 0],
                ],
            ]);

        // Retry
        $response = $this->withHeaders($this->guestHeaders())
            ->postJson("/api/quiz/retry/{$learning->id}");

        $response->assertStatus(200);

        // Old attempt should be deleted
        $this->assertEquals(0, \App\Models\QuizAttempt::count());
    }

    /* ==================================================================
     * SECTION 6: User Progress Route
     * ================================================================*/

    /** @test */
    public function guest_can_fetch_user_progress(): void
    {
        $response = $this->withHeaders($this->guestHeaders())
            ->getJson('/api/user/progress');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                'summary' => [
                    'total_percentage',
                    'learnings',
                    'ear_training',
                ],
                'items' => [
                    'categories',
                ],
            ],
        ]);
    }

    /* ==================================================================
     * SECTION 7: Cookie Settings Routes
     * ================================================================*/

    /** @test */
    public function guest_can_fetch_cookie_settings(): void
    {
        $response = $this->withHeaders($this->guestHeaders())
            ->getJson('/api/cookie-settings-show');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                'settings' => [
                    '*' => ['key', 'label', 'value', 'is_toggleable'],
                ],
            ],
        ]);
    }

    /** @test */
    public function guest_can_update_cookie_settings(): void
    {
        $response = $this->withHeaders($this->guestHeaders())
            ->postJson('/api/cookie-settings-update', [
                'analytics_cookies' => false,
            ]);

        $response->assertStatus(200);

        // Verify cookie setting was stored against guest fingerprint
        $this->assertDatabaseHas('user_cookie_settings', [
            'guest_fingerprint' => $this->fingerprint,
            'analytics_cookies' => 0,
        ]);
    }

    /** @test */
    public function guest_can_use_cookie_preset(): void
    {
        $response = $this->withHeaders($this->guestHeaders())
            ->postJson('/api/cookie-settings-update', [
                'preset' => 'essential_only',
            ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('user_cookie_settings', [
            'guest_fingerprint' => $this->fingerprint,
            'analytics_cookies' => 0,
        ]);
    }

    /* ==================================================================
     * SECTION 8: Guest Device GET Endpoint
     * ================================================================*/

    /** @test */
    public function guest_can_fetch_own_device_info(): void
    {
        $response = $this->withHeaders($this->guestHeaders())
            ->getJson('/api/guest/device');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                'guest_device_id', 'device_id', 'has_activity', 'is_migrated',
            ],
        ]);
        $response->assertJsonPath('data.is_migrated', false);
    }

    /** @test */
    public function guest_device_endpoint_without_headers_returns_422(): void
    {
        $response = $this->getJson('/api/guest/device');
        $response->assertStatus(422);
    }

    /* ==================================================================
     * SECTION 9: Registration with Guest Data Sync
     * ================================================================*/

    /** @test */
    public function registration_syncs_guest_data_via_body(): void
    {
        // Create guest data (ear training attempt)
        $level = $this->createLevelWithQuizzes(1, 2, ['level' => 'beginner']);
        $quiz = $level->quizzes->first();

        \App\Models\EarTrainingQuizAttempt::create([
            'guest_device_id'      => $this->device->id,
            'ear_training_quiz_id' => $quiz->id,
            'total_questions'      => 10,
            'correct_answers'      => 8,
            'score'                => 80,
            'status'               => 'completed',
        ]);

        // Register with all 3 credentials in the body
        $response = $this->postJson('/api/register', [
            'name'                  => 'Sync Test User',
            'email'                 => 'synctest_' . Str::random(6) . '@example.com',
            'password'              => 'Password123!',
            'password_confirmation' => 'Password123!',
            'is_age_verified'       => true,
            'device_id'             => $this->deviceId,
            'token'                 => $this->token,
            'guest_fingerprint'     => $this->fingerprint,
        ]);

        $response->assertStatus(201);
        $response->assertJsonPath('data.guest_synced', true);

        // Attempt should now belong to user
        $userId = $response->json('data.user.id');
        $this->assertDatabaseHas('ear_training_quiz_attempts', [
            'ear_training_quiz_id' => $quiz->id,
            'user_id'              => $userId,
        ]);

        // Guest device should be deleted
        $this->assertDatabaseMissing('guest_devices', ['id' => $this->device->id]);
    }

    /** @test */
    public function registration_syncs_guest_data_via_headers(): void
    {
        // Create guest data
        $level = $this->createLevelWithQuizzes(1, 2, ['level' => 'beginner']);
        $quiz = $level->quizzes->first();

        \App\Models\EarTrainingQuizAttempt::create([
            'guest_device_id'      => $this->device->id,
            'ear_training_quiz_id' => $quiz->id,
            'total_questions'      => 10,
            'correct_answers'      => 7,
            'score'                => 70,
            'status'               => 'completed',
        ]);

        // Register with credentials in HEADERS instead of body
        $response = $this->withHeaders([
            'X-Guest-Device-Id'   => $this->deviceId,
            'X-Guest-Token'       => $this->token,
            'X-Guest-Fingerprint' => $this->fingerprint,
        ])->postJson('/api/register', [
            'name'                  => 'Header Sync User',
            'email'                 => 'headersync_' . Str::random(6) . '@example.com',
            'password'              => 'Password123!',
            'password_confirmation' => 'Password123!',
            'is_age_verified'       => true,
        ]);

        $response->assertStatus(201);
        $response->assertJsonPath('data.guest_synced', true);
    }

    /** @test */
    public function registration_without_guest_credentials_does_not_sync(): void
    {
        $response = $this->postJson('/api/register', [
            'name'                  => 'No Sync User',
            'email'                 => 'nosync_' . Str::random(6) . '@example.com',
            'password'              => 'Password123!',
            'password_confirmation' => 'Password123!',
            'is_age_verified'       => true,
        ]);

        $response->assertStatus(201);
        $response->assertJsonPath('data.guest_synced', false);
    }

    /* ==================================================================
     * SECTION 10: Security and Invariants
     * ================================================================*/

    /** @test */
    public function same_credentials_always_return_same_device(): void
    {
        // Identify twice — should get same device_id back
        $response1 = $this->postJson('/api/guest/identify', [
            'device_id' => 'invariant_device',
            'token'     => 'invariant_token',
        ]);

        $response2 = $this->postJson('/api/guest/identify', [
            'device_id' => 'invariant_device',
            'token'     => 'invariant_token',
        ]);

        $response1->assertStatus(201);
        $response2->assertStatus(200);

        $this->assertEquals(
            $response1->json('data.guest_device_id'),
            $response2->json('data.guest_device_id')
        );
        $this->assertEquals(
            $response1->json('data.guest_fingerprint'),
            $response2->json('data.guest_fingerprint')
        );
    }

    /** @test */
    public function different_devices_get_different_ids(): void
    {
        $r1 = $this->postJson('/api/guest/identify', [
            'device_id' => 'device_a', 'token' => 'token_a',
        ]);
        $r2 = $this->postJson('/api/guest/identify', [
            'device_id' => 'device_b', 'token' => 'token_b',
        ]);

        $this->assertNotEquals(
            $r1->json('data.guest_device_id'),
            $r2->json('data.guest_device_id')
        );
    }

    /** @test */
    public function fingerprint_is_deterministic_hmac(): void
    {
        $expected = $this->fingerprintService->compute('deterministic_test', 'deterministic_token');

        $response = $this->postJson('/api/guest/identify', [
            'device_id' => 'deterministic_test',
            'token'     => 'deterministic_token',
        ]);

        $this->assertEquals($expected, $response->json('data.guest_fingerprint'));
        $this->assertEquals(64, strlen($response->json('data.guest_fingerprint')));
    }

    /** @test */
    public function same_device_id_with_different_token_returns_403(): void
    {
        $this->postJson('/api/guest/identify', [
            'device_id' => 'conflict_device', 'token' => 'original_token',
        ])->assertStatus(201);

        $response = $this->postJson('/api/guest/identify', [
            'device_id' => 'conflict_device', 'token' => 'different_token',
        ]);

        $response->assertStatus(403);
    }

    /** @test */
    public function same_token_with_different_device_id_returns_409(): void
    {
        $this->postJson('/api/guest/identify', [
            'device_id' => 'first_device', 'token' => 'shared_token',
        ])->assertStatus(201);

        $response = $this->postJson('/api/guest/identify', [
            'device_id' => 'second_device', 'token' => 'shared_token',
        ]);

        $response->assertStatus(409);
    }

    /** @test */
    public function middleware_rejects_wrong_device_id_for_existing_token(): void
    {
        // Create device with device_a + token_a
        $this->postJson('/api/guest/identify', [
            'device_id' => 'header_test_a', 'token' => 'header_token',
        ])->assertStatus(201);

        // Try to access a guest route with device_b + header_token
        // This should fail because the device_id + token combo doesn't match any record
        $wrongFingerprint = $this->fingerprintService->compute('header_test_b', 'header_token');
        $response = $this->withHeaders([
            'X-Guest-Device-Id'   => 'header_test_b',
            'X-Guest-Token'       => 'header_token',
            'X-Guest-Fingerprint' => $wrongFingerprint,
        ])->getJson('/api/learnings');

        $response->assertStatus(401);
    }

    /** @test */
    public function unauthenticated_user_without_headers_gets_422_on_all_guest_routes(): void
    {
        $guestRoutes = [
            ['GET', '/api/home'],
            ['GET', '/api/learnings'],
            ['GET', '/api/learnings/lessons'],
            ['GET', '/api/learnings/core-theory'],
            ['GET', '/api/ear-training/levels'],
            ['GET', '/api/user/progress'],
            ['GET', '/api/cookie-settings-show'],
        ];

        foreach ($guestRoutes as [$method, $uri]) {
            $response = $this->json($method, $uri);
            $response->assertStatus(422);
        }
    }

    /** @test */
    public function authenticated_users_bypass_guest_header_validation(): void
    {
        $user = \App\Models\User::factory()->create();
        \Laravel\Sanctum\Sanctum::actingAs($user);

        $response = $this->getJson('/api/learnings');
        $response->assertStatus(200);
    }
}
