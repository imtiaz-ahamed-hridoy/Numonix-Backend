<?php

namespace Tests\Feature\Guest;

use App\Models\EarTrainingLevel;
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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Helpers\EarTrainingTestHelpers;
use Tests\TestCase;

/**
 * PROFILER: Guest Authentication Flow — Query counts & response times.
 *
 * Measures every key guest API endpoint with:
 *   - Database query count (via DB::enableQueryLog)
 *   - Response time (hrtime precision)
 *   - Memory usage
 *   - Response status code
 *
 * Uses a static accumulator so the consolidated report prints ONCE
 * after all tests in this class have executed (via __destruct).
 *
 * Run: vendor/bin/pest --filter=GuestAuthProfilerTest
 */
class GuestAuthProfilerTest extends TestCase
{
    use RefreshDatabase, EarTrainingTestHelpers;

    private GuestFingerprintService $fingerprintService;
    private GuestDevice $device;
    private string $deviceId;
    private string $token;
    private string $fingerprint;

    /** @var array<int, array<string, mixed>> */
    private static array $allResults = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->fingerprintService = app(GuestFingerprintService::class);
        $this->seed(GuestAccessSettingSeeder::class);

        $this->deviceId   = 'profiler_device_' . Str::random(6);
        $this->token      = 'profiler_token_' . Str::random(6);
        $this->fingerprint = $this->fingerprintService->compute($this->deviceId, $this->token);

        $this->device = GuestDevice::create([
            'device_id'         => $this->deviceId,
            'token'             => $this->token,
            'guest_fingerprint' => $this->fingerprint,
        ]);
    }

    protected function tearDown(): void
    {
        // Print accumulated report after each test.
        // The static accumulator self::$allResults grows across all test instances,
        // so the FINAL output block contains the complete report for all 30 endpoints.
        if (!empty(self::$allResults)) {
            echo $this->buildReport(self::$allResults);
        }
        parent::tearDown();
    }

    /* ------------------------------------------------------------------
     * Profiling helpers
     * ----------------------------------------------------------------*/

    private function guestHeaders(): array
    {
        return [
            'X-Guest-Device-Id'   => $this->deviceId,
            'X-Guest-Token'       => $this->token,
            'X-Guest-Fingerprint' => $this->fingerprint,
        ];
    }

    /**
     * Profile a single API call: measure queries, time, memory.
     */
    private function profile(string $label, string $method, string $uri, array $data = [], array $headers = []): void
    {
        DB::enableQueryLog();
        DB::flushQueryLog();

        $startTime = hrtime(true);

        if (empty($headers)) {
            $headers = $this->guestHeaders();
        }

        $response = match (strtoupper($method)) {
            'GET'    => $this->withHeaders($headers)->getJson($uri),
            'POST'   => $this->withHeaders($headers)->postJson($uri, $data),
            default  => $this->withHeaders($headers)->getJson($uri),
        };

        $endTime    = hrtime(true);
        $queries    = DB::getQueryLog();
        $queryCount = count($queries);

        self::$allResults[] = [
            'label'            => $label,
            'method'           => $method,
            'uri'              => $uri,
            'status'           => $response->getStatusCode(),
            'queries'          => $queryCount,
            'query_time_ms'    => round(array_sum(array_column($queries, 'time')), 2),
            'response_time_ms' => round(($endTime - $startTime) / 1e6, 2),
            'slow_queries'     => count(array_filter($queries, fn($q) => $q['time'] > 100)),
        ];

        // Verify the request succeeded unless it's an intentional error test
        $isErrorTest = str_contains($label, '→');
        if (!$isErrorTest) {
            $response->assertSuccessful();
        }
    }

    /**
     * Build the formatted profiler report table.
     */
    private function buildReport(array $results): string
    {
        $pad = 42;
        $sep = '+'.str_repeat('-', $pad).'+'.str_repeat('-', 8).'+'.str_repeat('-', 10).'+'.str_repeat('-', 16).'+'.str_repeat('-', 14)."+\n";

        $out = "\n━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
        $out .= "  GUEST AUTHENTICATION FLOW — END-TO-END PROFILER REPORT\n";
        $out .= "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

        $out .= $sep;
        $out .= sprintf(" %-{$pad}s | %6s | %8s | %14s | %12s |\n", 'Endpoint', 'Status', 'Queries', 'Query Time', 'Response');
        $out .= sprintf(" %-{$pad}s | %6s | %8s | %14s | %12s |\n", str_repeat('─', $pad), str_repeat('─', 6), str_repeat('─', 8), str_repeat('─', 14), str_repeat('─', 12));
        $out .= $sep;

        $totalQueries = 0;
        $totalTime    = 0.0;
        $maxQueries   = 0;
        $maxQueryLabel = '';
        $warnings     = [];

        foreach ($results as $r) {
            $maxLabel  = strlen($r['label']) > $pad ? substr($r['label'], 0, $pad - 3) . '..' : $r['label'];
            $slowIcon  = $r['slow_queries'] > 0 ? ' ⚠' : '  ';

            $out .= sprintf(
                " %-{$pad}s | %6d | %8d%s | %12.2f ms | %10.2f ms |\n",
                str_pad($maxLabel, $pad),
                $r['status'], $r['queries'], $slowIcon,
                $r['query_time_ms'], $r['response_time_ms']
            );

            $totalQueries += $r['queries'];
            $totalTime    += $r['response_time_ms'];

            if ($r['queries'] > $maxQueries) {
                $maxQueries    = $r['queries'];
                $maxQueryLabel = $r['label'];
            }
            if ($r['queries'] > 15) {
                $warnings[] = "  ⚠ {$r['label']} — {$r['queries']} queries (consider eager loading)";
            }
            if ($r['slow_queries'] > 0) {
                $warnings[] = "  ⚠ {$r['label']} — {$r['slow_queries']} slow query(ies) >100ms";
            }
        }

        $out .= $sep;
        $out .= sprintf(" %-{$pad}s | %6s | %8d | %14s | %10.2f ms |\n",
            'TOTALS', '', $totalQueries, '', $totalTime
        );
        $out .= $sep;

        $count = count($results);
        $out .= sprintf("\n  Averages:  %.1f queries/request  |  %.2f ms response time\n",
            $totalQueries / $count, $totalTime / $count
        );
        $out .= sprintf("  Heaviest:  %s (%d queries)\n", $maxQueryLabel, $maxQueries);

        if (!empty($warnings)) {
            $out .= "\n  ── Optimisation Opportunities ──\n";
            $out .= implode("\n", array_unique($warnings)) . "\n";
        }

        $out .= "\n━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";

        return $out;
    }

    /* ==================================================================
     *  1. Guest Registration  (POST /api/guest/identify)
     * ================================================================*/

    /** @test */
    public function profile_guest_identify_new_device(): void
    {
        $this->profile('POST /api/guest/identify (new)', 'POST', '/api/guest/identify',
            ['device_id' => 'profiled_new_dev', 'token' => 'profiled_new_tok'], []);
    }

    /** @test */
    public function profile_guest_identify_existing(): void
    {
        $this->profile('POST /api/guest/identify (existing)', 'POST', '/api/guest/identify',
            ['device_id' => $this->deviceId, 'token' => $this->token], []);
    }

    /** @test */
    public function profile_guest_identify_invalid(): void
    {
        $this->profile('POST /api/guest/identify (validation error) → 422', 'POST', '/api/guest/identify',
            ['device_id' => '', 'token' => ''], []);
    }

    /* ==================================================================
     *  2. Middleware Validation
     * ================================================================*/

    /** @test */
    public function profile_middleware_missing_headers(): void
    {
        // Send no headers at all to a guest-protected route
        DB::enableQueryLog();
        DB::flushQueryLog();
        $start   = hrtime(true);
        $resp    = $this->getJson('/api/learnings');
        $end     = hrtime(true);
        $queries = DB::getQueryLog();

        self::$allResults[] = [
            'label'            => 'GET /api/learnings (no headers) → 422',
            'method'           => 'GET',
            'uri'              => '/api/learnings',
            'status'           => $resp->getStatusCode(),
            'queries'          => count($queries),
            'query_time_ms'    => round(array_sum(array_column($queries, 'time')), 2),
            'response_time_ms' => round(($end - $start) / 1e6, 2),
            'slow_queries'     => 0,
        ];
    }

    /** @test */
    public function profile_middleware_wrong_fingerprint(): void
    {
        DB::enableQueryLog();
        DB::flushQueryLog();
        $start = hrtime(true);
        $resp  = $this->withHeaders([
            'X-Guest-Device-Id'   => $this->deviceId,
            'X-Guest-Token'       => $this->token,
            'X-Guest-Fingerprint' => 'wrong_fingerprint',
        ])->getJson('/api/learnings');
        $end     = hrtime(true);
        $queries = DB::getQueryLog();

        self::$allResults[] = [
            'label'            => 'GET /api/learnings (wrong fingerprint) → 422',
            'method'           => 'GET',
            'uri'              => '/api/learnings',
            'status'           => $resp->getStatusCode(),
            'queries'          => count($queries),
            'query_time_ms'    => round(array_sum(array_column($queries, 'time')), 2),
            'response_time_ms' => round(($end - $start) / 1e6, 2),
            'slow_queries'     => 0,
        ];
    }

    /** @test */
    public function profile_middleware_nonexistent_device(): void
    {
        $fp = $this->fingerprintService->compute('no_such', 'no_such');

        DB::enableQueryLog();
        DB::flushQueryLog();
        $start = hrtime(true);
        $resp  = $this->withHeaders([
            'X-Guest-Device-Id'   => 'no_such',
            'X-Guest-Token'       => 'no_such',
            'X-Guest-Fingerprint' => $fp,
        ])->getJson('/api/learnings');
        $end     = hrtime(true);
        $queries = DB::getQueryLog();

        self::$allResults[] = [
            'label'            => 'GET /api/learnings (no device) → 401',
            'method'           => 'GET',
            'uri'              => '/api/learnings',
            'status'           => $resp->getStatusCode(),
            'queries'          => count($queries),
            'query_time_ms'    => round(array_sum(array_column($queries, 'time')), 2),
            'response_time_ms' => round(($end - $start) / 1e6, 2),
            'slow_queries'     => 0,
        ];
    }

    /** @test */
    public function profile_middleware_migrated_device(): void
    {
        $user = \App\Models\User::factory()->create();
        $this->device->update(['user_id' => $user->id]);

        DB::enableQueryLog();
        DB::flushQueryLog();
        $start = hrtime(true);
        $resp  = $this->withHeaders($this->guestHeaders())->getJson('/api/learnings');
        $end     = hrtime(true);
        $queries = DB::getQueryLog();

        self::$allResults[] = [
            'label'            => 'GET /api/learnings (migrated device) → 409',
            'method'           => 'GET',
            'uri'              => '/api/learnings',
            'status'           => $resp->getStatusCode(),
            'queries'          => count($queries),
            'query_time_ms'    => round(array_sum(array_column($queries, 'time')), 2),
            'response_time_ms' => round(($end - $start) / 1e6, 2),
            'slow_queries'     => 0,
        ];
    }

    /* ==================================================================
     *  3. Learning Routes
     * ================================================================*/

    /** @test */
    public function profile_learnings_index(): void
    {
        for ($i = 0; $i < 20; $i++) {
            Learning::create([
                'title' => "Lesson {$i}", 'subtitle' => 'Test',
                'slug' => "test-{$i}", 'category' => 'lesson',
                'read_time' => '5 min', 'summary' => 'Test',
                'is_published' => true, 'status' => 'active',
            ]);
        }
        $this->profile('GET /api/learnings (20 items)', 'GET', '/api/learnings');
    }

    /** @test */
    public function profile_learnings_category(): void
    {
        Learning::create([
            'title' => 'Cat Lesson', 'subtitle' => 'Test',
            'slug' => 'cat-test', 'category' => 'core_theory',
            'read_time' => '5 min', 'summary' => 'Test',
            'is_published' => true, 'status' => 'active',
        ]);
        $this->profile('GET /api/learnings/core-theory', 'GET', '/api/learnings/core-theory');
    }

    /** @test */
    public function profile_learning_detail(): void
    {
        $learning = Learning::create([
            'title' => 'Detail', 'subtitle' => 'Test',
            'slug' => 'detail', 'category' => 'lesson',
            'read_time' => '5 min', 'summary' => 'Test',
            'is_published' => true, 'status' => 'active',
        ]);
        $page = LearningPage::create([
            'learning_id' => $learning->id, 'page_number' => 1, 'title' => 'Page 1',
        ]);
        for ($i = 0; $i < 5; $i++) {
            LearningPageElement::create([
                'learning_page_id' => $page->id, 'type' => 'text',
                'data' => json_encode(['text' => "E{$i}"]),
            ]);
        }
        $this->profile('GET /api/learnings/show/{id}', 'GET', "/api/learnings/show/{$learning->id}");
    }

    /** @test */
    public function profile_learning_summary(): void
    {
        $learning = Learning::create([
            'title' => 'Summary', 'subtitle' => 'Test',
            'slug' => 'sum', 'category' => 'lesson',
            'read_time' => '5 min', 'summary' => 'A|B',
            'is_published' => true, 'status' => 'active',
        ]);
        $this->profile('GET /api/learnings/summary/{id}', 'GET', "/api/learnings/summary/{$learning->id}");
    }

    /** @test */
    public function profile_learning_complete(): void
    {
        $learning = Learning::create([
            'title' => 'Complete', 'subtitle' => 'Test',
            'slug' => 'comp', 'category' => 'lesson',
            'read_time' => '5 min', 'summary' => 'Test',
            'is_published' => true, 'status' => 'active',
        ]);
        $this->profile('POST /api/learnings/completed', 'POST', '/api/learnings/completed',
            ['learning_id' => $learning->id]);
    }

    /* ==================================================================
     *  4. Ear Training Routes
     * ================================================================*/

    /** @test */
    public function profile_ear_training_levels(): void
    {
        $this->createLevelWithQuizzes(1, 3, ['level' => 'beginner']);
        $this->createLevelWithQuizzes(2, 2, ['level' => 'intermediate']);
        $this->profile('GET /api/ear-training/levels (5 quizzes)', 'GET', '/api/ear-training/levels');
    }

    /** @test */
    public function profile_ear_training_quizzes_by_level(): void
    {
        $level = $this->createLevelWithQuizzes(1, 3, ['level' => 'beginner']);
        $this->profile('GET /api/ear-training/levels/quizzes/{id}', 'GET', "/api/ear-training/levels/quizzes/{$level->id}");
    }

    /** @test */
    public function profile_ear_training_quiz_questions(): void
    {
        $level  = $this->createLevelWithQuizzes(1, 1, ['level' => 'beginner']);
        $quiz   = $level->quizzes->first();
        $this->profile('GET /api/ear-training/quizzes/questions/{id}', 'GET', "/api/ear-training/quizzes/questions/{$quiz->id}");
    }

    /** @test */
    public function profile_ear_training_submit(): void
    {
        $level    = $this->createLevelWithQuizzes(1, 1, ['level' => 'beginner']);
        $quiz     = $level->quizzes->first();
        $question = $quiz->questions->first();
        $this->profile('POST /api/ear-training/submit/{id}', 'POST', "/api/ear-training/submit/{$quiz->id}",
            ['answers' => [['question_id' => $question->id, 'answer' => 0]]]);
    }

    /** @test */
    public function profile_ear_training_next_question(): void
    {
        $level = $this->createLevelWithQuizzes(1, 3, ['level' => 'beginner']);
        $quiz  = $level->quizzes->first();
        $q1    = $quiz->questions[0];
        $q2    = $quiz->questions[1];
        $this->profile('POST /api/ear-training/next-question (start)', 'POST', '/api/ear-training/next-question',
            ['quiz_id' => $quiz->id, 'question_id' => $q1->id, 'answer' => 0]);
        $this->profile('POST /api/ear-training/next-question (advance)', 'POST', '/api/ear-training/next-question',
            ['quiz_id' => $quiz->id, 'question_id' => $q2->id, 'answer' => 0]);
    }

    /** @test */
    public function profile_ear_training_previous_question(): void
    {
        $level = $this->createLevelWithQuizzes(1, 2, ['level' => 'beginner']);
        $quiz  = $level->quizzes->first();
        $q1    = $quiz->questions[0];
        $q2    = $quiz->questions[1];

        $this->withHeaders($this->guestHeaders())->postJson('/api/ear-training/next-question',
            ['quiz_id' => $quiz->id, 'question_id' => $q1->id, 'answer' => 0]);

        $this->profile('POST /api/ear-training/previous-question', 'POST', '/api/ear-training/previous-question',
            ['quiz_id' => $quiz->id, 'question_id' => $q2->id]);
    }

    /** @test */
    public function profile_ear_training_tonic_root_hint(): void
    {
        $level    = $this->createLevelWithQuizzes(1, 1, ['level' => 'beginner']);
        $quiz     = $level->quizzes->first();
        $question = $quiz->questions->first();
        $this->profile('GET /api/ear-training/tonic-root-hint/{id}', 'GET', "/api/ear-training/tonic-root-hint/{$question->id}");
    }

    /** @test */
    public function profile_ear_training_level_complete(): void
    {
        $level = $this->createLevelWithQuizzes(1, 2, ['level' => 'beginner']);
        $this->profile('GET /api/ear-training/level-complete/{id}', 'GET', "/api/ear-training/level-complete/{$level->id}");
    }

    /* ==================================================================
     *  5. Quiz Routes
     * ================================================================*/

    /** @test */
    public function profile_quiz_by_learning(): void
    {
        $learning = Learning::create([
            'title' => 'Quiz', 'subtitle' => 'Test',
            'slug' => 'quizp', 'category' => 'lesson',
            'read_time' => '5 min', 'summary' => 'Test',
            'is_published' => true, 'status' => 'active',
        ]);
        $quiz = Quiz::create(['learning_id' => $learning->id, 'status' => 'published']);
        for ($i = 0; $i < 5; $i++) {
            QuizQuestion::create([
                'quiz_id' => $quiz->id, 'type' => 'mcq',
                'question_text' => "Q{$i}?", 'options' => ['A', 'B', 'C'],
                'correct_answer' => 0,
            ]);
        }
        $this->profile('GET /api/quiz/by-learning/{id} (5 Qs)', 'GET', "/api/quiz/by-learning/{$learning->id}");
    }

    /** @test */
    public function profile_quiz_check_answer(): void
    {
        $learning = Learning::create([
            'title' => 'Check', 'subtitle' => 'Test',
            'slug' => 'chk', 'category' => 'lesson',
            'read_time' => '5 min', 'summary' => 'Test',
            'is_published' => true, 'status' => 'active',
        ]);
        $quiz     = Quiz::create(['learning_id' => $learning->id, 'status' => 'published']);
        $question = QuizQuestion::create([
            'quiz_id' => $quiz->id, 'type' => 'mcq',
            'question_text' => 'What is T?', 'options' => ['A', 'B', 'C'],
            'correct_answer' => 0,
        ]);
        $this->profile('POST /api/quiz/check-answer', 'POST', '/api/quiz/check-answer',
            ['question_id' => $question->id, 'answer' => 0]);
    }

    /** @test */
    public function profile_quiz_submit(): void
    {
        $learning = Learning::create([
            'title' => 'Submit', 'subtitle' => 'Test',
            'slug' => 'sub', 'category' => 'lesson',
            'read_time' => '5 min', 'summary' => 'Test',
            'is_published' => true, 'status' => 'active',
        ]);
        $quiz     = Quiz::create(['learning_id' => $learning->id, 'status' => 'published']);
        $question = QuizQuestion::create([
            'quiz_id' => $quiz->id, 'type' => 'mcq',
            'question_text' => 'Q?', 'options' => ['A', 'B'],
            'correct_answer' => 0,
        ]);
        $this->profile('POST /api/quiz/submit/{id}', 'POST', "/api/quiz/submit/{$learning->id}",
            ['answers' => [['question_id' => $question->id, 'answer' => 0]]]);
    }

    /** @test */
    public function profile_quiz_review(): void
    {
        $learning = Learning::create([
            'title' => 'Review', 'subtitle' => 'Test',
            'slug' => 'rev', 'category' => 'lesson',
            'read_time' => '5 min', 'summary' => 'Test',
            'is_published' => true, 'status' => 'active',
        ]);
        $quiz     = Quiz::create(['learning_id' => $learning->id, 'status' => 'published']);
        $question = QuizQuestion::create([
            'quiz_id' => $quiz->id, 'type' => 'mcq',
            'question_text' => 'Q?', 'options' => ['A', 'B'],
            'correct_answer' => 0,
        ]);

        $attemptId = $this->withHeaders($this->guestHeaders())
            ->postJson("/api/quiz/submit/{$learning->id}",
                ['answers' => [['question_id' => $question->id, 'answer' => 0]]])
            ->json('data.result.attempt_id');

        $this->profile('GET /api/quiz/review/{attempt}', 'GET', "/api/quiz/review/{$attemptId}");
    }

    /** @test */
    public function profile_quiz_attempt_details(): void
    {
        $learning = Learning::create([
            'title' => 'Details', 'subtitle' => 'Test',
            'slug' => 'det', 'category' => 'lesson',
            'read_time' => '5 min', 'summary' => 'Test',
            'is_published' => true, 'status' => 'active',
        ]);
        $quiz     = Quiz::create(['learning_id' => $learning->id, 'status' => 'published']);
        $question = QuizQuestion::create([
            'quiz_id' => $quiz->id, 'type' => 'mcq',
            'question_text' => 'Q?', 'options' => ['A', 'B'],
            'correct_answer' => 0,
        ]);

        $attemptId = $this->withHeaders($this->guestHeaders())
            ->postJson("/api/quiz/submit/{$learning->id}",
                ['answers' => [['question_id' => $question->id, 'answer' => 0]]])
            ->json('data.result.attempt_id');

        $this->profile('GET /api/quiz/attempt-details/{id}', 'GET', "/api/quiz/attempt-details/{$attemptId}");
    }

    /* ==================================================================
     *  6. User Progress / Home / Cookie / Guest Device
     * ================================================================*/

    /** @test */
    public function profile_user_progress(): void
    {
        $this->profile('GET /api/user/progress', 'GET', '/api/user/progress');
    }

    /** @test */
    public function profile_home(): void
    {
        $this->profile('GET /api/home', 'GET', '/api/home');
    }

    /** @test */
    public function profile_cookie_settings_show(): void
    {
        $this->profile('GET /api/cookie-settings-show', 'GET', '/api/cookie-settings-show');
    }

    /** @test */
    public function profile_cookie_settings_update(): void
    {
        $this->profile('POST /api/cookie-settings-update', 'POST', '/api/cookie-settings-update',
            ['analytics_cookies' => false]);
    }

    /** @test */
    public function profile_guest_device(): void
    {
        $this->profile('GET /api/guest/device', 'GET', '/api/guest/device');
    }
}
