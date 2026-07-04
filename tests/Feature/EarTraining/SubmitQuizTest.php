<?php

namespace Tests\Feature\EarTraining;

use App\Models\EarTrainingQuizAttempt;
use App\Models\GuestDevice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Helpers\EarTrainingTestHelpers;
use Tests\TestCase;

class SubmitQuizTest extends TestCase
{
    use RefreshDatabase, EarTrainingTestHelpers;

    public function test_authenticated_user_can_submit_quiz()
    {
        $level = $this->createLevelWithQuizzes(1, 2);
        $quiz = $level->quizzes->first();
        $user = $this->actingAsUser(true);

        $response = $this->postJson("/api/ear-training/submit/{$quiz->id}", [
            'answers' => [
                ['question_id' => $quiz->questions[0]->id, 'answer' => 0], // Correct
                ['question_id' => $quiz->questions[1]->id, 'answer' => 1], // Wrong
            ]
        ]);

        $response->assertStatus(200);
        $data = $response->json('data.result');

        $this->assertEquals(5, $data['score']); // 1/2 correct (out of 10)
        $this->assertEquals(50, $data['raw_score']);
        $this->assertEquals(50, $data['accuracy']);
        $this->assertEquals(5, $data['bestScore']);
        $this->assertEquals(50, $data['raw_bestScore']);
        $this->assertEquals(1, $data['total_attempts']);
        $this->assertFalse($data['is_guest']);

        $this->assertDatabaseHas('ear_training_quiz_attempts', [
            'user_id' => $user->id,
            'ear_training_quiz_id' => $quiz->id,
            'status' => 'completed',
            'score' => 50,
        ]);
    }

    public function test_guest_user_can_submit_quiz_and_is_tracked()
    {
        $level = $this->createLevelWithQuizzes(1, 2, ['is_guest_accessible' => true]);
        $quiz = $level->quizzes->first();

        // Simulate guest headers logic in test (ValidateGuestHeaders middleware handles this in reality, but tests might bypass if not fully mocked, let's pass headers)
        GuestDevice::create([
            'guest_device_id' => 'device123',
            'guest_token' => 'token123',
            'guest_fingerprint' => 'fingerprint123',
            'last_active_at' => now(),
            'platform' => 'web'
        ]);

        $response = $this->postJson("/api/ear-training/submit/{$quiz->id}", [
            'answers' => [
                ['question_id' => $quiz->questions[0]->id, 'answer' => 0], // Correct
                ['question_id' => $quiz->questions[1]->id, 'answer' => 0], // Correct
            ]
        ], [
            'X-Guest-Device-Id' => 'device123',
            'X-Guest-Token' => 'token123',
            'X-Guest-Fingerprint' => 'fingerprint123'
        ]);

        $response->assertStatus(200);
        $data = $response->json('data.result');

        $this->assertEquals(10, $data['score']); // 2/2 correct (out of 10)
        $this->assertEquals(100, $data['raw_score']);
        $this->assertTrue($data['is_guest']);

        $this->assertDatabaseHas('ear_training_quiz_attempts', [
            'user_id' => null,
            'ear_training_quiz_id' => $quiz->id,
            'status' => 'completed',
            'score' => 100,
        ]);
    }

    public function test_multiple_submissions_create_new_attempts_and_update_best_score()
    {
        $level = $this->createLevelWithQuizzes(1, 2);
        $quiz = $level->quizzes->first();
        $user = $this->actingAsUser(true);

        // Attempt 1: 50%
        $this->postJson("/api/ear-training/submit/{$quiz->id}", [
            'answers' => [
                ['question_id' => $quiz->questions[0]->id, 'answer' => 0],
                ['question_id' => $quiz->questions[1]->id, 'answer' => 1],
            ]
        ]);

        // Attempt 2: 100%
        $response = $this->postJson("/api/ear-training/submit/{$quiz->id}", [
            'answers' => [
                ['question_id' => $quiz->questions[0]->id, 'answer' => 0],
                ['question_id' => $quiz->questions[1]->id, 'answer' => 0],
            ]
        ]);

        $data = $response->json('data.result');
        $this->assertEquals(2, $data['total_attempts']);
        $this->assertEquals(10, $data['bestScore']);

        // Attempt 3: 0%
        $response2 = $this->postJson("/api/ear-training/submit/{$quiz->id}", [
            'answers' => [
                ['question_id' => $quiz->questions[0]->id, 'answer' => 1],
                ['question_id' => $quiz->questions[1]->id, 'answer' => 1],
            ]
        ]);

        $data2 = $response2->json('data.result');
        $this->assertEquals(3, $data2['total_attempts']);
        $this->assertEquals(10, $data2['bestScore']); // Best score is still 10 (100%)

        // Verify there are exactly 3 attempt records
        $this->assertEquals(3, EarTrainingQuizAttempt::where('user_id', $user->id)->count());
    }

    public function test_missing_answers_validation()
    {
        $level = $this->createLevelWithQuizzes(1, 1);
        $quiz = $level->quizzes->first();
        $this->actingAsUser(true);

        $response = $this->postJson("/api/ear-training/submit/{$quiz->id}", []);
        $response->assertStatus(422);
    }
}
