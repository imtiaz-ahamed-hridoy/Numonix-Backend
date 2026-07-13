<?php

namespace Tests\Feature\EarTraining;

use App\Models\EarTrainingLevel;
use App\Models\EarTrainingQuestion;
use App\Models\EarTrainingQuiz;
use App\Models\EarTrainingQuizAttempt;
use App\Models\GuestDevice;
use App\Models\User;
use App\Services\GuestFingerprintService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Comprehensive end-to-end test suite for Ear Training APIs.
 *
 * Covers:
 *   1. Guest flow: identify → levels → quizzes → questions → submit → verify stats
 *   2. Authenticated user flow (same sequence via Sanctum)
 *   3. Accuracy consistency across all read endpoints after submit
 *   4. Best-score tracking across multiple attempts
 *   5. Partial / zero score edge cases
 *   6. User progress endpoint verification
 *   7. Level-complete endpoint verification
 *   8. Auth enforcement (missing headers, invalid IDs)
 */
class EarTrainingApiTest extends TestCase
{
    use RefreshDatabase;

    private GuestFingerprintService $fingerprintService;
    private User $user;
    private EarTrainingLevel $level;
    private EarTrainingQuiz $quiz;
    private int $totalQuestions;

    // Guest fixtures
    private string $guestDeviceId;
    private string $guestToken;
    private string $guestFingerprint;
    private array $guestHeaders;
    private GuestDevice $guestDevice;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fingerprintService = app(GuestFingerprintService::class);

        // Clear ContentAccessConfig in-memory cache between tests
        \App\Services\ContentAccessConfig::clearCache();

        // ── Seed ear training data ───────────────────────────────────────
        $this->level = EarTrainingLevel::create([
            'level'               => 'beginner',
            'short_description'   => 'Core chord movements for beginners',
            'description'         => 'Recognise core movements: T-S-T, T-D-T, S-T-S.',
            'status'              => 'published',
            'is_premium'          => null,
            'is_guest_accessible' => null,
        ]);

        $this->quiz = EarTrainingQuiz::create([
            'ear_training_level_id' => $this->level->id,
            'title'                 => 'T and S',
            'description'           => 'Hear home, departure, and return.',
            'status'                => 'published',
        ]);

        // Create 5 questions with known correct answers
        $this->totalQuestions = 5;
        for ($i = 1; $i <= $this->totalQuestions; $i++) {
            $correctIndex = ($i - 1) % 4;
            EarTrainingQuestion::create([
                'ear_training_quiz_id' => $this->quiz->id,
                'question_text'        => "Pattern {$i}: identify the function.",
                'options'              => ['T → S → T', 'S → D → T', 'D → T → S', 'T → D → T'],
                'correct_answer'       => $correctIndex,
                'correct_answer_description' => "The correct answer was option {$correctIndex}.",
            ]);
        }

        // ── Create a reusable authenticated user ─────────────────────────
        $this->user = User::factory()->create(['subscription_tier' => 'tier_1']);

        // ── Create a reusable guest device ───────────────────────────────
        $this->guestDeviceId        = 'test_et_device_' . uniqid();
        $this->guestToken           = 'test_et_token_' . uniqid();
        $this->guestFingerprint     = $this->fingerprintService->compute($this->guestDeviceId, $this->guestToken);

        $this->guestDevice = GuestDevice::create([
            'device_id'         => $this->guestDeviceId,
            'token'             => $this->guestToken,
            'guest_fingerprint' => $this->guestFingerprint,
        ]);

        $this->guestHeaders = [
            'X-Guest-Device-Id'   => $this->guestDeviceId,
            'X-Guest-Token'       => $this->guestToken,
            'X-Guest-Fingerprint' => $this->guestFingerprint,
        ];
    }

    /* ==================================================================
     * HELPERS
     * ================================================================*/

    /**
     * Build correct answers for all questions in the seeded quiz.
     */
    private function correctAnswers(): array
    {
        $questions = EarTrainingQuestion::where('ear_training_quiz_id', $this->quiz->id)
            ->orderBy('id')
            ->get();

        $answers = [];
        foreach ($questions as $q) {
            $answers[] = [
                'question_id' => $q->id,
                'answer'      => $q->correct_answer,
            ];
        }
        return $answers;
    }

    /**
     * Build answers where N are correct and the rest are wrong.
     */
    private function partialAnswers(int $correctCount): array
    {
        $questions = EarTrainingQuestion::where('ear_training_quiz_id', $this->quiz->id)
            ->orderBy('id')
            ->get();

        $answers = [];
        foreach ($questions as $i => $q) {
            if ($i < $correctCount) {
                // Correct answer
                $answers[] = ['question_id' => $q->id, 'answer' => $q->correct_answer];
            } else {
                // Wrong answer — pick an incorrect option
                $wrongOption = ((int) $q->correct_answer + 1) % 4;
                $answers[] = ['question_id' => $q->id, 'answer' => $wrongOption];
            }
        }
        return $answers;
    }

    /**
     * Extract the numeric score value from the submit response.
     * Score in DB = correct/total*100, raw_score in response = same.
     */
    private function extractSubmitResult(array $responseData): array
    {
        return $responseData['data']['result'];
    }

    /* ==================================================================
     * GROUP 1: GUEST FLOW
     * ================================================================*/

    /** @test */
    public function guest_flow_levels_returns_initial_zero_stats(): void
    {
        $response = $this->withHeaders($this->guestHeaders)
            ->getJson('/api/ear-training/levels');

        $response->assertStatus(200);
        $response->assertJsonPath('message', 'Ear training levels fetched successfully.');

        $levelData = $response->json('data.levels.0');
        $this->assertNotNull($levelData, 'Level data should not be null');
        $this->assertEquals(0, $levelData['accuracy'], 'Initial accuracy should be 0');
        $this->assertEquals(0, $levelData['exercises_completed'], 'Initial exercises completed should be 0');
        $this->assertEquals(0, $levelData['quizzes_completed'], 'Initial quizzes completed should be 0');
        $this->assertNull($levelData['bestScore'], 'Initial bestScore should be null');
        $this->assertEquals('not-started', $levelData['status'], 'Initial status should be not-started');
        $this->assertEquals('published', $levelData['is_locked'] ? 'locked' : 'published', 'Level should not be locked');
    }

    /** @test */
    public function guest_flow_quizzes_by_level_returns_quiz_data(): void
    {
        $response = $this->withHeaders($this->guestHeaders)
            ->getJson("/api/ear-training/levels/quizzes/{$this->level->id}");

        $response->assertStatus(200);

        $quizzes = $response->json('data.quizzes');
        $this->assertNotEmpty($quizzes, 'Should return at least one quiz');
        $this->assertEquals($this->quiz->id, $quizzes[0]['id'], 'Quiz ID should match');
        $this->assertEquals($this->totalQuestions, $quizzes[0]['exercises'], 'Exercises count should match');
        $this->assertEquals(0, $quizzes[0]['accuracy'], 'Initial quiz accuracy should be 0');
        $this->assertNull($quizzes[0]['bestScore'], 'Initial quiz bestScore should be null');
    }

    /** @test */
    public function guest_flow_questions_by_quiz_returns_questions(): void
    {
        $response = $this->withHeaders($this->guestHeaders)
            ->getJson("/api/ear-training/quizzes/questions/{$this->quiz->id}");

        $response->assertStatus(200);
        $questions = $response->json('data');
        $this->assertCount($this->totalQuestions, $questions, 'Should return all questions');
        $this->assertArrayHasKey('correct_answer', $questions[0], 'Questions should include correct_answer');
    }

    /** @test */
    public function guest_flow_submit_correct_returns_100_accuracy(): void
    {
        $answers = $this->correctAnswers();

        $response = $this->withHeaders($this->guestHeaders)
            ->postJson("/api/ear-training/submit/{$this->quiz->id}", [
                'answers' => $answers,
            ]);

        $response->assertStatus(200);
        $result = $this->extractSubmitResult($response->json());
        $this->assertEquals(100, $result['accuracy'], 'Submit accuracy should be 100%');
        $this->assertEquals(10, $result['score'], 'Submit score should be 10/10');
        $this->assertEquals($this->totalQuestions, $result['correct_answers'], 'All answers should be correct');
        $this->assertEquals(1, $result['total_attempts'], 'Total attempts should be 1');
        $this->assertTrue($result['is_guest'], 'Should be identified as guest');
    }

    /** @test */
    public function guest_flow_levels_updates_after_submit(): void
    {
        // Submit with correct answers first
        $this->withHeaders($this->guestHeaders)
            ->postJson("/api/ear-training/submit/{$this->quiz->id}", [
                'answers' => $this->correctAnswers(),
            ]);

        // Now verify levels API sees the update
        $response = $this->withHeaders($this->guestHeaders)
            ->getJson('/api/ear-training/levels');

        $response->assertStatus(200);
        $levelData = $response->json('data.levels.0');

        $this->assertEquals(100, $levelData['accuracy'], 'Accuracy should be 100% after perfect submit');
        $this->assertEquals($this->totalQuestions, $levelData['exercises_completed'], 'Exercises completed should match total');
        $this->assertEquals(1, $levelData['quizzes_completed'], 'Quizzes completed should be 1');
        $this->assertEquals(10, $levelData['bestScore'], 'BestScore out of 10 should be 10');
        $this->assertTrue($levelData['passed'], 'Should be marked as passed');
        $this->assertNotNull($levelData['lastPractised'], 'lastPractised should be set');
    }

    /** @test */
    public function guest_flow_quiz_stats_updates_after_submit(): void
    {
        // Submit with correct answers
        $this->withHeaders($this->guestHeaders)
            ->postJson("/api/ear-training/submit/{$this->quiz->id}", [
                'answers' => $this->correctAnswers(),
            ]);

        // Verify quizzesByLevel sees the updated stats
        $response = $this->withHeaders($this->guestHeaders)
            ->getJson("/api/ear-training/levels/quizzes/{$this->level->id}");

        $response->assertStatus(200);
        $quizData = $response->json('data.quizzes.0');

        $this->assertEquals(100, $quizData['accuracy'], 'Quiz accuracy should be 100%');
        $this->assertEquals(10, $quizData['bestScore'], 'Quiz bestScore should be 10');
        $this->assertEquals('practised', $quizData['status'], 'Quiz status should be practised');
        $this->assertEquals(1, $quizData['total_attempts'], 'Quiz total_attempts should be 1');
        $this->assertEquals(1, $quizData['completed_attempts'], 'Quiz completed_attempts should be 1');
    }

    /** @test */
    public function guest_flow_level_complete_returns_accurate_stats(): void
    {
        // Submit with correct answers
        $this->withHeaders($this->guestHeaders)
            ->postJson("/api/ear-training/submit/{$this->quiz->id}", [
                'answers' => $this->correctAnswers(),
            ]);

        // Verify levelComplete endpoint
        $response = $this->withHeaders($this->guestHeaders)
            ->getJson("/api/ear-training/level-complete/{$this->level->id}");

        $response->assertStatus(200);
        $stats = collect($response->json('data.stats'));

        $accuracyStat = $stats->firstWhere('key', 'accuracy');
        $this->assertNotNull($accuracyStat, 'Accuracy stat should be present');
        $this->assertEquals('100%', $accuracyStat['value'], 'Level complete accuracy should be 100%');

        $correctStat = $stats->firstWhere('key', 'correct');
        $this->assertNotNull($correctStat, 'Correct stat should be present');
        $this->assertEquals("{$this->totalQuestions}/{$this->totalQuestions}", $correctStat['value'], 'Correct fraction should match total questions');
    }

    /** @test */
    public function guest_flow_user_progress_updated_after_submit(): void
    {
        // Submit with correct answers
        $this->withHeaders($this->guestHeaders)
            ->postJson("/api/ear-training/submit/{$this->quiz->id}", [
                'answers' => $this->correctAnswers(),
            ]);

        // Verify user progress
        $response = $this->withHeaders($this->guestHeaders)
            ->getJson('/api/user/progress');

        $response->assertStatus(200);

        $earTrainingSummary = $response->json('data.summary.ear_training');
        $this->assertNotNull($earTrainingSummary, 'Ear training summary should be present');
        $this->assertEquals($this->totalQuestions, $earTrainingSummary['completed'], 'Exercises completed should match');
        $this->assertEquals($this->totalQuestions, $earTrainingSummary['total'], 'Total exercises should match');
    }

    /* ==================================================================
     * GROUP 2: BEST SCORE & ACCURACY TRACKING
     * ================================================================*/

    /** @test */
    public function best_score_tracks_highest_across_multiple_attempts(): void
    {
        // Attempt 1: score 60% (3/5 correct)
        $this->withHeaders($this->guestHeaders)
            ->postJson("/api/ear-training/submit/{$this->quiz->id}", [
                'answers' => $this->partialAnswers(3),
            ]);

        // Attempt 2: score 100% (5/5 correct) — should become best score
        $this->withHeaders($this->guestHeaders)
            ->postJson("/api/ear-training/submit/{$this->quiz->id}", [
                'answers' => $this->correctAnswers(),
            ]);

        // Attempt 3: score 40% (2/5 correct) — should NOT replace best score
        $this->withHeaders($this->guestHeaders)
            ->postJson("/api/ear-training/submit/{$this->quiz->id}", [
                'answers' => $this->partialAnswers(2),
            ]);

        // Verify levels API shows best score = 100%
        $response = $this->withHeaders($this->guestHeaders)
            ->getJson('/api/ear-training/levels');

        $response->assertStatus(200);
        $levelData = $response->json('data.levels.0');
        $this->assertEquals(10, $levelData['bestScore'], 'BestScore should be 10 (best of 6, 10, 4)');
        $this->assertEquals(100, $levelData['accuracy'], 'Accuracy should use best attempt (100%)');

        // Verify quizzesByLevel shows best score
        $quizResponse = $this->withHeaders($this->guestHeaders)
            ->getJson("/api/ear-training/levels/quizzes/{$this->level->id}");
        $quizData = $quizResponse->json('data.quizzes.0');
        $this->assertEquals(10, $quizData['bestScore'], 'Quiz bestScore should be 10');
        $this->assertEquals(100, $quizData['accuracy'], 'Quiz accuracy should be from best attempt');
        $this->assertEquals(3, $quizData['total_attempts'], 'Total attempts should be 3');
    }

    /** @test */
    public function partial_score_shows_partial_accuracy(): void
    {
        // Submit with 3/5 correct = 60% score, 60% accuracy (all attempted)
        $this->withHeaders($this->guestHeaders)
            ->postJson("/api/ear-training/submit/{$this->quiz->id}", [
                'answers' => $this->partialAnswers(3),
            ]);

        $response = $this->withHeaders($this->guestHeaders)
            ->getJson('/api/ear-training/levels');

        $response->assertStatus(200);
        $levelData = $response->json('data.levels.0');
        $this->assertEquals(60, $levelData['accuracy'], 'Accuracy should be 60% (3/5)');
        $this->assertEquals(6, $levelData['bestScore'], 'BestScore should be 6 (60/10)');
        $this->assertFalse($levelData['passed'], 'Should not be passed (score < 8)');
    }

    /** @test */
    public function zero_score_returns_zero_accuracy(): void
    {
        // All wrong answers
        $questions = EarTrainingQuestion::where('ear_training_quiz_id', $this->quiz->id)->get();
        $answers = [];
        foreach ($questions as $q) {
            $wrongOption = ((int) $q->correct_answer + 1) % 4;
            $answers[] = ['question_id' => $q->id, 'answer' => $wrongOption];
        }

        $this->withHeaders($this->guestHeaders)
            ->postJson("/api/ear-training/submit/{$this->quiz->id}", [
                'answers' => $answers,
            ]);

        $response = $this->withHeaders($this->guestHeaders)
            ->getJson('/api/ear-training/levels');

        $response->assertStatus(200);
        $levelData = $response->json('data.levels.0');
        $this->assertEquals(0, $levelData['accuracy'], 'Accuracy should be 0%');
        $this->assertEquals(0, $levelData['bestScore'], 'BestScore should be 0');
    }

    /** @test */
    public function higher_score_replaces_lower_best_score(): void
    {
        // Attempt 1: 40%
        $this->withHeaders($this->guestHeaders)
            ->postJson("/api/ear-training/submit/{$this->quiz->id}", [
                'answers' => $this->partialAnswers(2),
            ]);

        // Verify best score = 4
        $resp1 = $this->withHeaders($this->guestHeaders)->getJson('/api/ear-training/levels');
        $this->assertEquals(4, $resp1->json('data.levels.0.bestScore'));

        // Attempt 2: 80%
        $this->withHeaders($this->guestHeaders)
            ->postJson("/api/ear-training/submit/{$this->quiz->id}", [
                'answers' => $this->partialAnswers(4),
            ]);

        // Verify best score NOW = 8 (higher)
        $resp2 = $this->withHeaders($this->guestHeaders)->getJson('/api/ear-training/levels');
        $this->assertEquals(8, $resp2->json('data.levels.0.bestScore'), 'Best score should update to higher value');
    }

    /** @test */
    public function lower_score_does_not_replace_higher_best_score(): void
    {
        // Attempt 1: 100%
        $this->withHeaders($this->guestHeaders)
            ->postJson("/api/ear-training/submit/{$this->quiz->id}", [
                'answers' => $this->correctAnswers(),
            ]);

        // Attempt 2: 60% (lower)
        $this->withHeaders($this->guestHeaders)
            ->postJson("/api/ear-training/submit/{$this->quiz->id}", [
                'answers' => $this->partialAnswers(3),
            ]);

        // Verify best score remains 10
        $response = $this->withHeaders($this->guestHeaders)->getJson('/api/ear-training/levels');
        $this->assertEquals(10, $response->json('data.levels.0.bestScore'), 'Best score should NOT decrease');
        $this->assertEquals(100, $response->json('data.levels.0.accuracy'), 'Accuracy should use best attempt');
    }

    /* ==================================================================
     * GROUP 3: AUTHENTICATED USER FLOW
     * ================================================================*/

    /** @test */
    public function authenticated_user_can_submit_and_see_updated_stats(): void
    {
        Sanctum::actingAs($this->user);

        // Submit with correct answers
        $response = $this->postJson("/api/ear-training/submit/{$this->quiz->id}", [
            'answers' => $this->correctAnswers(),
        ]);

        $response->assertStatus(200);
        $result = $this->extractSubmitResult($response->json());
        $this->assertEquals(100, $result['accuracy']);
        $this->assertEquals(10, $result['score']);
        $this->assertFalse($result['is_guest'], 'Authenticated user should not be marked as guest');

        // Verify levels
        $levelsRes = $this->getJson('/api/ear-training/levels');
        $levelsRes->assertStatus(200);
        $this->assertEquals(100, $levelsRes->json('data.levels.0.accuracy'));
        $this->assertEquals(10, $levelsRes->json('data.levels.0.bestScore'));
    }

    /** @test */
    public function authenticated_user_progress_updated(): void
    {
        Sanctum::actingAs($this->user);

        $this->postJson("/api/ear-training/submit/{$this->quiz->id}", [
            'answers' => $this->correctAnswers(),
        ]);

        $response = $this->getJson('/api/user/progress');
        $response->assertStatus(200);

        $etSummary = $response->json('data.summary.ear_training');
        $this->assertEquals($this->totalQuestions, $etSummary['completed']);
    }

    /* ==================================================================
     * GROUP 4: CONSISTENCY ACROSS ALL READ APIS
     * ================================================================*/

    /** @test */
    public function accuracy_is_consistent_across_all_endpoints_after_submit(): void
    {
        $this->withHeaders($this->guestHeaders)
            ->postJson("/api/ear-training/submit/{$this->quiz->id}", [
                'answers' => $this->partialAnswers(4), // 4/5 = 80%
            ]);

        // Levels accuracy
        $levelsRes = $this->withHeaders($this->guestHeaders)->getJson('/api/ear-training/levels');
        $levelsAccuracy = $levelsRes->json('data.levels.0.accuracy');

        // Quiz accuracy
        $quizRes = $this->withHeaders($this->guestHeaders)
            ->getJson("/api/ear-training/levels/quizzes/{$this->level->id}");
        $quizAccuracy = $quizRes->json('data.quizzes.0.accuracy');

        // Level complete accuracy
        $lcRes = $this->withHeaders($this->guestHeaders)
            ->getJson("/api/ear-training/level-complete/{$this->level->id}");
        $lcAccuracy = (int) rtrim(collect($lcRes->json('data.stats'))->firstWhere('key', 'accuracy')['value'], '%');

        // All three should be 80%
        $this->assertEquals(80, $levelsAccuracy, 'Levels accuracy should be 80%');
        $this->assertEquals(80, $quizAccuracy, 'Quiz accuracy should be 80%');
        $this->assertEquals(80, $lcAccuracy, 'Level complete accuracy should be 80%');
    }

    /* ==================================================================
     * GROUP 5: EDGE CASES & ERROR HANDLING
     * ================================================================*/

    /** @test */
    public function submit_without_guest_headers_returns_422(): void
    {
        $response = $this->postJson("/api/ear-training/submit/{$this->quiz->id}", [
            'answers' => $this->correctAnswers(),
        ]);

        $response->assertStatus(422);
    }

    /** @test */
    public function levels_without_guest_headers_returns_422(): void
    {
        $response = $this->getJson('/api/ear-training/levels');
        $response->assertStatus(422);
    }

    /** @test */
    public function submit_with_invalid_quiz_id_returns_404(): void
    {
        $response = $this->withHeaders($this->guestHeaders)
            ->postJson('/api/ear-training/submit/99999', [
                'answers' => [['question_id' => 1, 'answer' => 0]],
            ]);

        $response->assertStatus(404);
    }

    /** @test */
    public function submit_with_empty_answers_returns_422(): void
    {
        $response = $this->withHeaders($this->guestHeaders)
            ->postJson("/api/ear-training/submit/{$this->quiz->id}", [
                'answers' => [],
            ]);

        $response->assertStatus(422);
    }

    /** @test */
    public function level_complete_with_invalid_level_returns_404(): void
    {
        $response = $this->withHeaders($this->guestHeaders)
            ->getJson('/api/ear-training/level-complete/99999');

        $response->assertStatus(404);
    }

    /** @test */
    public function questions_with_invalid_quiz_returns_404(): void
    {
        $response = $this->withHeaders($this->guestHeaders)
            ->getJson('/api/ear-training/quizzes/questions/99999');

        $response->assertStatus(404);
    }

    /** @test */
    public function quizzes_with_locked_level_returns_403(): void
    {
        // Create a level that is explicitly locked for guests
        $lockedLevel = EarTrainingLevel::create([
            'level'               => 'intermediate',
            'short_description'   => 'Locked level',
            'status'              => 'published',
            'is_premium'          => true,  // Explicitly premium/locked
            'is_guest_accessible' => false,
        ]);

        $response = $this->withHeaders($this->guestHeaders)
            ->getJson("/api/ear-training/levels/quizzes/{$lockedLevel->id}");

        $response->assertStatus(403);
    }

    /** @test */
    public function submit_on_locked_level_returns_403(): void
    {
        // Create a locked level with a quiz
        $lockedLevel = EarTrainingLevel::create([
            'level'               => 'intermediate',
            'short_description'   => 'Locked level',
            'status'              => 'published',
            'is_premium'          => true,
            'is_guest_accessible' => false,
        ]);

        $lockedQuiz = EarTrainingQuiz::create([
            'ear_training_level_id' => $lockedLevel->id,
            'title'                 => 'Locked Quiz',
            'status'                => 'published',
        ]);

        $response = $this->withHeaders($this->guestHeaders)
            ->postJson("/api/ear-training/submit/{$lockedQuiz->id}", [
                'answers' => [['question_id' => 1, 'answer' => 0]],
            ]);

        $response->assertStatus(403);
    }

    /** @test */
    public function attempt_is_appended_not_overwritten(): void
    {
        Sanctum::actingAs($this->user);

        // Submit twice
        $this->postJson("/api/ear-training/submit/{$this->quiz->id}", [
            'answers' => $this->partialAnswers(3),
        ]);
        $this->postJson("/api/ear-training/submit/{$this->quiz->id}", [
            'answers' => $this->correctAnswers(),
        ]);

        // There should be exactly 2 attempts in the DB
        $attemptCount = EarTrainingQuizAttempt::where('user_id', $this->user->id)
            ->where('ear_training_quiz_id', $this->quiz->id)
            ->count();

        $this->assertEquals(2, $attemptCount, 'Attempts should append, not overwrite');
    }

    /** @test */
    public function guest_and_authenticated_attempts_are_separate(): void
    {
        // Guest submits
        $this->withHeaders($this->guestHeaders)
            ->postJson("/api/ear-training/submit/{$this->quiz->id}", [
                'answers' => $this->correctAnswers(),
            ]);

        // Authenticated user (different person) submits
        Sanctum::actingAs($this->user);
        $this->postJson("/api/ear-training/submit/{$this->quiz->id}", [
            'answers' => $this->partialAnswers(3),
        ]);

        // Verify guest sees 100%
        $this->app['auth']->forgetGuards();
        $guestLevels = $this->withHeaders($this->guestHeaders)
            ->getJson('/api/ear-training/levels');
        $this->assertEquals(100, $guestLevels->json('data.levels.0.accuracy'));

        // Reset default headers (set by withHeaders above) and re-authenticate for user check
        $this->defaultHeaders = [];
        Sanctum::actingAs($this->user);
        $userLevels = $this->getJson('/api/ear-training/levels');
        $this->assertEquals(60, $userLevels->json('data.levels.0.accuracy'));
    }

    /** @test */
    public function overall_progress_reflects_correct_data(): void
    {
        $this->withHeaders($this->guestHeaders)
            ->postJson("/api/ear-training/submit/{$this->quiz->id}", [
                'answers' => $this->correctAnswers(),
            ]);

        $response = $this->withHeaders($this->guestHeaders)
            ->getJson('/api/ear-training/levels');

        $response->assertStatus(200);
        $overall = $response->json('data.overall_progress');
        $this->assertNotNull($overall, 'Overall progress should be present');
        $this->assertEquals($this->totalQuestions, $overall['answered'], 'Overall answered should match');
        $this->assertEquals($this->totalQuestions, $overall['total'], 'Overall total should match');
        $this->assertEquals(100, $overall['percent'], 'Overall percent should be 100%');
    }

    /** @test */
    public function level_progress_in_submit_response_is_correct(): void
    {
        $response = $this->withHeaders($this->guestHeaders)
            ->postJson("/api/ear-training/submit/{$this->quiz->id}", [
                'answers' => $this->correctAnswers(),
            ]);

        $response->assertStatus(200);
        $levelProgress = $response->json('data.level_progress');
        $this->assertNotNull($levelProgress, 'Level progress should be present in submit response');
        $this->assertEquals(1, $levelProgress['practised'], 'Should have 1 practised quiz');
        $this->assertEquals(100, $levelProgress['percent'], 'Level progress percent should be 100%');
        $this->assertEquals('1/1 practised', $levelProgress['progress_text']);
    }
}
