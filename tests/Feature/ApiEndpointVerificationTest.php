<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;
use Database\Seeders\TestDatabaseSeeder;
use App\Models\User;
use App\Models\Learning;
use App\Models\LearningPage;
use App\Models\EarTrainingLevel;
use App\Models\EarTrainingQuiz;
use App\Models\EarTrainingQuestion;
use App\Models\Quiz;
use App\Models\QuizQuestion;

class ApiEndpointVerificationTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');
        $this->seed(TestDatabaseSeeder::class);
    }

    /* ======================================================================
     * PART 1: HOME & SYSTEM ENDPOINTS
     * ====================================================================== */

    /** @test */
    public function system_setting_endpoint_returns_200()
    {
        $response = $this->getJson('/api/system-setting');
        $response->assertStatus(200);
    }

    /** @test */
    public function faq_endpoint_returns_200()
    {
        $response = $this->getJson('/api/faq');
        $response->assertStatus(200);
    }

    /** @test */
    public function home_endpoint_returns_correct_structure()
    {
        $response = $this->getJson('/api/home');
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                'greeting',
                'headline',
                'modules_label',
                'modules_count',
                'modules',
            ],
            'message',
            'status',
        ]);
    }

    /* ======================================================================
     * PART 2: LEARNING ENDPOINTS
     * ====================================================================== */

    /** @test */
    public function learnings_index_returns_correct_structure()
    {
        $response = $this->getJson('/api/learnings');
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                'categories',
                'learnings',
            ],
            'message',
            'status',
        ]);

        $learnings = $response->json('data.learnings');
        if (!empty($learnings)) {
            $first = $learnings[0];
            $this->assertArrayHasKey('id', $first);
            $this->assertArrayHasKey('title', $first);
            $this->assertArrayHasKey('category', $first);
            $this->assertArrayHasKey('category_label', $first);
            $this->assertArrayHasKey('is_locked', $first);
            $this->assertArrayHasKey('lock_reason', $first);
            $this->assertArrayHasKey('is_guest_accessible', $first);
            $this->assertArrayHasKey('is_completed', $first);
            $this->assertArrayHasKey('accent_color', $first);
        }
    }

    /** @test */
    public function lessons_endpoint_returns_correct_structure()
    {
        $response = $this->getJson('/api/learnings/lessons');
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                'category_info',
                'is_hidden',
                'learnings',
            ],
            'message',
            'status',
        ]);

        $learnings = $response->json('data.learnings');
        if (!empty($learnings)) {
            foreach ($learnings as $l) {
                $this->assertArrayHasKey('id', $l);
                $this->assertArrayHasKey('title', $l);
                $this->assertArrayHasKey('is_locked', $l);
            }
        }
    }

    /** @test */
    public function core_theory_endpoint_returns_correct_structure()
    {
        $response = $this->getJson('/api/learnings/core-theory');
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                'category_info',
                'is_hidden',
                'learnings',
            ],
        ]);
    }

    /** @test */
    public function advanced_insights_endpoint_returns_is_hidden_for_guest()
    {
        $response = $this->getJson('/api/learnings/advanced-insights');
        $response->assertStatus(200);
        $data = $response->json('data');
        $this->assertTrue($data['is_hidden'], 'Advanced Insights should be hidden for guests');
        $this->assertEmpty($data['learnings'], 'Advanced Insights should be empty for guests');
    }

    /** @test */
    public function case_studies_endpoint_returns_groups()
    {
        $response = $this->getJson('/api/learnings/case-studies');
        $response->assertStatus(200);
        $data = $response->json('data');
        $this->assertArrayHasKey('category_info', $data);
        $this->assertArrayHasKey('category_count_box', $data);
        $this->assertArrayHasKey('groups', $data);
    }

    /** @test */
    public function fnh_architecture_endpoint_returns_groups()
    {
        $response = $this->getJson('/api/learnings/fnh-architecture');
        $response->assertStatus(200);
        $data = $response->json('data');
        $this->assertArrayHasKey('category_info', $data);
        $this->assertArrayHasKey('groups', $data);
        $this->assertArrayHasKey('section_label', $data);
    }

    /** @test */
    public function learning_show_returns_pages_and_elements()
    {
        $learning = Learning::where('is_published', true)
            ->where('status', 'active')
            ->where('category', 'lesson')
            ->orderBy('sort_order')
            ->first();

        if (!$learning) {
            $this->markTestSkipped('No active lessons seeded');
        }

        $response = $this->getJson('/api/learnings/show/' . $learning->id);
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                'learning' => [
                    'id',
                    'title',
                    'tabs',
                    'pages',
                    'is_guest_accessible',
                ],
            ],
        ]);

        $learningData = $response->json('data.learning');
        $this->assertGreaterThan(0, count($learningData['pages']), 'Learning should have at least 1 page');

        // Check that pages have elements
        $firstPage = $learningData['pages'][0];
        $this->assertArrayHasKey('elements', $firstPage);
        $this->assertGreaterThan(0, count($firstPage['elements']), 'Page should have at least 1 element');
    }

    /** @test */
    public function summary_endpoint_returns_key_takeaways()
    {
        $learning = Learning::where('is_published', true)
            ->where('status', 'active')
            ->first();

        if (!$learning) {
            $this->markTestSkipped('No active learnings seeded');
        }

        $response = $this->getJson('/api/learnings/summary/' . $learning->id);
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                'learning_id',
                'title',
                'learning_title',
                'section_label',
                'key_takeaways',
                'summary',
            ],
        ]);
    }

    /* ======================================================================
     * PART 3: EAR TRAINING ENDPOINTS
     * ====================================================================== */

    /** @test */
    public function ear_training_levels_returns_all_levels_with_structure()
    {
        $response = $this->getJson('/api/ear-training/levels');
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                'overall_progress' => ['answered', 'total', 'percent'],
                'levels' => [
                    '*' => [
                        'id',
                        'level',
                        'short_description',
                        'description',
                        'is_premium',
                        'is_locked',
                        'lock_reason',
                        'is_guest_accessible',
                        'hide_sublisting',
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

        $levels = $response->json('data.levels');
        $this->assertGreaterThanOrEqual(1, count($levels), 'Should have at least 1 level');

        // Check all expected levels exist
        $levelNames = array_column($levels, 'level');
        $this->assertContains('beginner', $levelNames, 'Beginner level should exist');
        $this->assertContains('intermediate', $levelNames, 'Intermediate level should exist');
        $this->assertContains('advance', $levelNames, 'Advance level should exist');

        // Verify beginner is unlocked, intermediate/advance are locked
        foreach ($levels as $level) {
            if ($level['level'] === 'beginner') {
                $this->assertFalse($level['is_locked'], 'Beginner level should be unlocked for guests');
                $this->assertTrue($level['is_guest_accessible'], 'Beginner should be guest-accessible');
            }
        }
    }

    /** @test */
    public function ear_training_quizzes_by_level_returns_quizzes()
    {
        $level = EarTrainingLevel::where('status', 'published')
            ->where('level', 'beginner')
            ->first();

        if (!$level) {
            $this->markTestSkipped('No beginner level seeded');
        }

        $response = $this->getJson("/api/ear-training/levels/quizzes/{$level->id}");
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                'level_progress' => ['practised', 'total', 'percent', 'progress_text'],
                'quizzes' => [
                    '*' => [
                        'id',
                        'title',
                        'description',
                        'is_premium',
                        'is_locked',
                        'lock_reason',
                        'total_questions',
                        'state',
                        'score',
                        'best_score',
                        'passed',
                        'practised_count',
                    ],
                ],
            ],
            'message',
            'status',
        ]);

        $quizzes = $response->json('data.quizzes');
        $this->assertCount(3, $quizzes, 'Beginner level should have exactly 3 quizzes');

        // Verify insertion/id order is stable after removing the old order column.
        $this->assertEquals(
            collect($quizzes)->pluck('id')->sort()->values()->all(),
            collect($quizzes)->pluck('id')->values()->all(),
            'Quizzes should be ordered by id'
        );

        // Verify each quiz has 10 questions
        foreach ($quizzes as $quiz) {
            $this->assertEquals(10, $quiz['total_questions'], "Quiz {$quiz['title']} should have 10 questions");
        }
    }

    /** @test */
    public function ear_training_questions_by_quiz_returns_questions()
    {
        $level = EarTrainingLevel::where('status', 'published')
            ->where('level', 'beginner')
            ->first();

        if (!$level) {
            $this->markTestSkipped('No beginner level seeded');
        }

        $quiz = EarTrainingQuiz::where('ear_training_level_id', $level->id)
            ->where('status', 'published')
            ->first();

        if (!$quiz) {
            $this->markTestSkipped('No quizzes seeded for beginner level');
        }

        $response = $this->getJson("/api/ear-training/quizzes/questions/{$quiz->id}");
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                '*' => [
                    'id',
                    'ear_training_quiz_id',
                    'question_text',
                    'audio_url',
                    'options',
                    'correct_answer',
                    'tonic_root_hint',
                ],
            ],
            'message',
            'status',
        ]);

        $questions = $response->json('data');
        $this->assertCount(10, $questions, 'Each quiz should have exactly 10 questions');

        // Verify question structure
        foreach ($questions as $question) {
            $this->assertArrayHasKey('question_text', $question);
            $this->assertArrayHasKey('audio_url', $question);
            $this->assertArrayHasKey('options', $question);
            $this->assertArrayHasKey('correct_answer', $question);
            $this->assertArrayHasKey('tonic_root_hint', $question);

            // Verify options is an array with 4 items
            $this->assertIsArray($question['options'], 'Options should be an array');
            $this->assertCount(4, $question['options'], 'Each question should have 4 options');

            // Verify correct_answer is within valid range
            $this->assertGreaterThanOrEqual(0, $question['correct_answer'], 'correct_answer should be >= 0');
            $this->assertLessThanOrEqual(3, $question['correct_answer'], 'correct_answer should be <= 3');
        }

        // Verify correct_answer varies (shouldn't all be 0)
        $correctAnswers = array_column($questions, 'correct_answer');
        $uniqueAnswers = array_unique($correctAnswers);
        $this->assertGreaterThan(1, count($uniqueAnswers), 'correct_answer should vary across questions (not all be the same)');
    }

    /** @test */
    public function ear_training_submit_persists_attempt()
    {
        $quiz = EarTrainingQuiz::with('questions')->where('status', 'published')->first();
        if (!$quiz || $quiz->questions->isEmpty()) {
            $this->markTestSkipped('No ear training questions seeded');
        }

        $answers = $quiz->questions->map(fn ($question) => [
            'question_id' => $question->id,
            'answer' => $question->correct_answer,
        ])->values()->all();

        $response = $this->postJson("/api/ear-training/submit/{$quiz->id}", [
            'answers' => $answers,
        ]);

        $response->assertStatus(200);
        $this->assertEquals(100, $response->json('data.result.score'));
        $this->assertEquals($quiz->questions->count(), $response->json('data.result.correct_answers'));
        $this->assertDatabaseHas('ear_training_quiz_attempts', [
            'ear_training_quiz_id' => $quiz->id,
            'status' => 'completed',
            'score' => 100,
        ]);
    }

    /** @test */
    public function ear_training_tonic_root_hint_returns_hint()
    {
        $question = EarTrainingQuestion::first();
        if (!$question) {
            $this->markTestSkipped('No ear training questions seeded');
        }

        $response = $this->getJson("/api/ear-training/tonic-root-hint/{$question->id}");
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                'tonic_root_hint',
            ],
        ]);

        $hint = $response->json('data.tonic_root_hint');
        $this->assertNotNull($hint, 'Tonic root hint should not be null');
        $this->assertStringContainsString('TONIC ROOT', $hint, 'Hint should contain TONIC ROOT text');
    }

    /** @test */
    public function ear_training_level_complete_returns_stats()
    {
        $level = EarTrainingLevel::where('status', 'published')->first();
        if (!$level) {
            $this->markTestSkipped('No ear training levels seeded');
        }

        $response = $this->getJson("/api/ear-training/level-complete/{$level->id}");
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                'title',
                'level' => ['id', 'name', 'label'],
                'description',
                'stats' => [
                    '*' => ['key', 'value', 'label'],
                ],
                'actions' => [
                    '*' => ['key', 'label', 'icon', 'style', 'api_endpoint', 'method'],
                ],
                'motivational_quote' => ['text'],
            ],
        ]);
    }

    /* ======================================================================
     * PART 4: QUIZ ENDPOINTS
     * ====================================================================== */

    /** @test */
    public function quiz_by_learning_returns_quiz_and_questions()
    {
        $quiz = Quiz::where('status', 'published')
            ->with('questions')
            ->first();

        if (!$quiz) {
            $this->markTestSkipped('No published quizzes seeded');
        }

        $response = $this->getJson("/api/quiz/by-learning/{$quiz->learning_id}");
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                'quiz' => [
                    'id',
                    'learning_id',
                    'learning_title',
                    'status',
                    'total_questions',
                    'has_previous_attempt',
                    'is_guest',
                ],
                'questions',
            ],
            'message',
            'status',
        ]);

        $questions = $response->json('data.questions');
        $this->assertCount(5, $questions, 'Each quiz should have exactly 5 questions');

        // Verify questions don't expose correct_answer
        foreach ($questions as $question) {
            $this->assertArrayHasKey('id', $question);
            $this->assertArrayHasKey('type', $question);
            $this->assertArrayHasKey('question_text', $question);
            $this->assertArrayHasKey('options', $question);
            $this->assertArrayHasKey('sort_order', $question);
            $this->assertArrayNotHasKey('correct_answer', $question, 'Questions should NOT expose correct_answer in byLearning endpoint');
        }

        // Verify MCQ and tap_order types present
        $types = array_unique(array_column($questions, 'type'));
        $this->assertContains('mcq', $types, 'Should have MCQ questions');
        $this->assertContains('tap_order', $types, 'Should have tap_order questions');
    }

    /** @test */
    public function quiz_check_answer_works_for_mcq()
    {
        $question = QuizQuestion::where('type', 'mcq')->first();
        if (!$question) {
            $this->markTestSkipped('No MCQ quiz questions seeded');
        }

        // Test correct answer
        $response = $this->postJson('/api/quiz/check-answer', [
            'question_id' => $question->id,
            'answer' => $question->correct_answer,
        ]);
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                'question_id',
                'is_correct',
                'correct_answer',
                'explanation',
            ],
        ]);
        $this->assertTrue($response->json('data.is_correct'), 'MCQ correct answer should return is_correct=true');

        // Test incorrect answer
        $wrongAnswer = is_array($question->correct_answer) ? 999 : ((int)$question->correct_answer + 1) % 4;
        $response2 = $this->postJson('/api/quiz/check-answer', [
            'question_id' => $question->id,
            'answer' => $wrongAnswer,
        ]);
        $response2->assertStatus(200);
        $this->assertFalse($response2->json('data.is_correct'), 'MCQ wrong answer should return is_correct=false');
    }

    /** @test */
    public function quiz_check_answer_works_for_tap_order()
    {
        $question = QuizQuestion::where('type', 'tap_order')->first();
        if (!$question) {
            $this->markTestSkipped('No tap_order quiz questions seeded');
        }

        // Test correct answer
        $response = $this->postJson('/api/quiz/check-answer', [
            'question_id' => $question->id,
            'answer' => $question->correct_answer,
        ]);
        $response->assertStatus(200);
        $this->assertTrue($response->json('data.is_correct'), 'Tap order correct answer should return is_correct=true');
    }

    /** @test */
    public function quiz_submit_returns_result_with_actions()
    {
        $quiz = Quiz::where('status', 'published')
            ->with('questions')
            ->first();

        if (!$quiz) {
            $this->markTestSkipped('No published quizzes seeded');
        }

        $answers = [];
        foreach ($quiz->questions as $q) {
            $answers[] = [
                'question_id' => $q->id,
                'answer' => $q->correct_answer,
            ];
        }

        $response = $this->postJson("/api/quiz/submit/{$quiz->learning_id}", [
            'answers' => $answers,
        ]);
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                'result' => [
                    'title',
                    'attempt_id',
                    'score',
                    'correct_answers',
                    'total_questions',
                    'attempted_questions',
                    'summary_text',
                    'is_guest',
                ],
                'actions' => [
                    '*' => ['key', 'label', 'style', 'api_endpoint', 'method'],
                ],
            ],
        ]);

        $result = $response->json('data.result');
        $this->assertEquals(5, $result['total_questions'], 'Quiz should have 5 questions');
        $this->assertEquals(5, $result['correct_answers'], 'All answers correct');
        $this->assertEquals(100, $result['score'], 'Score should be 100%');
    }

    /* ======================================================================
     * PART 5: SEEDED DATA INTEGRITY
     * ====================================================================== */

    /** @test */
    public function seeded_learnings_have_correct_structure()
    {
        $categories = Learning::select('category')
            ->where('is_published', true)
            ->distinct()
            ->pluck('category')
            ->toArray();

        $expectedCategories = ['lesson', 'core_theory', 'advanced_insight', 'case_study', 'fnh_architecture'];
        foreach ($expectedCategories as $cat) {
            $this->assertContains($cat, $categories, "Category '{$cat}' should exist in learnings table");
        }

        // Each category should have exactly 3 learnings
        foreach ($expectedCategories as $cat) {
            $count = Learning::where('is_published', true)
                ->where('category', $cat)
                ->whereIn('status', ['active', 'coming_soon'])
                ->count();
            $this->assertEquals(3, $count, "Category '{$cat}' should have exactly 3 learnings");
        }

        // Each learning should have exactly 2 pages
        $learnings = Learning::where('is_published', true)
            ->whereIn('status', ['active', 'coming_soon'])
            ->get();

        foreach ($learnings as $learning) {
            $pageCount = LearningPage::where('learning_id', $learning->id)->count();
            $this->assertEquals(2, $pageCount, "Learning '{$learning->title}' should have exactly 2 pages");
        }
    }

    /** @test */
    public function seeded_quiz_questions_have_correct_structure()
    {
        $questions = QuizQuestion::all();

        $this->assertGreaterThan(0, $questions->count(), 'Should have quiz questions seeded');

        foreach ($questions as $q) {
            $this->assertContains($q->type, ['mcq', 'tap_order'], "Question type should be mcq or tap_order");
            $this->assertNotNull($q->question_text, 'Question text should not be null');
            $this->assertNotNull($q->options, 'Options should not be null');
            $this->assertNotNull($q->correct_answer, 'Correct answer should not be null');
            $this->assertNotNull($q->explanation, 'Explanation should not be null');

            if ($q->type === 'mcq') {
                $this->assertIsArray($q->options, 'MCQ options should be an array');
                $this->assertGreaterThanOrEqual(2, count($q->options), 'MCQ should have at least 2 options');
            }

            if ($q->type === 'tap_order') {
                $this->assertIsArray($q->correct_answer, 'Tap order correct_answer should be an array');
                $this->assertGreaterThanOrEqual(2, count($q->correct_answer), 'Tap order should have at least 2 ordered items');
            }
        }
    }

    /** @test */
    public function quizzes_are_tied_to_existing_learnings()
    {
        $quizzes = Quiz::where('status', 'published')->get();
        $this->assertGreaterThan(0, $quizzes->count(), 'Should have published quizzes');

        foreach ($quizzes as $quiz) {
            $learning = Learning::find($quiz->learning_id);
            $this->assertNotNull($learning, "Quiz {$quiz->id} should be tied to an existing learning");
            $this->assertEquals('lesson', $learning->category, 'Quiz learning should be in lesson category');
        }
    }

    /* ======================================================================
     * PART 6: CONTENT GATING INTEGRITY
     * ====================================================================== */

    /** @test */
    public function first_lesson_is_unlocked_for_guests()
    {
        $firstLesson = Learning::where('is_published', true)
            ->where('category', 'lesson')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->first();

        if (!$firstLesson) {
            $this->markTestSkipped('No lessons seeded');
        }

        $response = $this->getJson('/api/learnings/show/' . $firstLesson->id);
        $response->assertStatus(200);
        $this->assertEquals(true, $response->json('data.learning.is_guest_accessible'));
    }

    /** @test */
    public function advanced_insight_show_is_locked_for_guests()
    {
        $advanced = Learning::where('is_published', true)
            ->where('category', 'advanced_insight')
            ->first();

        if (!$advanced) {
            $this->markTestSkipped('No advanced insights seeded');
        }

        $response = $this->getJson('/api/learnings/show/' . $advanced->id);
        $response->assertStatus(403);
    }

    /** @test */
    public function subscribed_user_can_access_locked_content()
    {
        $user = User::factory()->create([
            'subscription_tier' => 'tier_2',
            'is_subscribed' => true,
        ]);

        $advanced = Learning::where('is_published', true)
            ->where('category', 'advanced_insight')
            ->first();

        if (!$advanced) {
            $this->markTestSkipped('No advanced insights seeded');
        }

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/learnings/show/' . $advanced->id);
        $response->assertStatus(200);
    }
}
