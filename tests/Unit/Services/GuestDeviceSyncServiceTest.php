<?php

namespace Tests\Unit\Services;

use App\Exceptions\GuestDeviceSyncException;
use App\Models\EarTrainingQuizAttempt;
use App\Models\GuestDevice;
use App\Models\LearningChecklistProgress;
use App\Models\LearningUserProgress;
use App\Models\QuizAttempt;
use App\Models\User;
use App\Services\GuestDeviceSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Mockery;
use Tests\TestCase;

/**
 * Unit tests for GuestDeviceSyncService.
 *
 * Uses RefreshDatabase with the real MySQL test DB to cover actual
 * query logic without mocking Eloquent internals.
 */
class GuestDeviceSyncServiceTest extends TestCase
{
    use RefreshDatabase;

    private GuestDeviceSyncService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new GuestDeviceSyncService();
    }

    /* ------------------------------------------------------------------
     * Helpers
     * ----------------------------------------------------------------*/

    private function makeUser(array $overrides = []): User
    {
        return User::factory()->create($overrides);
    }

    private function makeGuestDevice(array $overrides = []): GuestDevice
    {
        $data = array_merge([
            'device_id' => 'dev_' . uniqid(),
            'token'     => 'tok_' . uniqid(),
        ], $overrides);

        $data['guest_fingerprint'] = $data['guest_fingerprint']
            ?? hash_hmac('sha256', $data['device_id'] . '|' . $data['token'], config('app.key'));

        return GuestDevice::create($data);
    }

    /* ------------------------------------------------------------------
     * Happy path
     * ----------------------------------------------------------------*/

    /** @test */
    public function it_reassigns_ear_training_attempts_to_the_user(): void
    {
        $user   = $this->makeUser();
        $device = $this->makeGuestDevice();

        $level = \App\Models\EarTrainingLevel::create(['level' => 'Beginner', 'is_premium' => false]);
        $quiz  = \App\Models\EarTrainingQuiz::create([
            'ear_training_level_id' => $level->id,
            'title' => 'Q1',
            'status' => 'published',
        ]);

        EarTrainingQuizAttempt::create([
            'guest_device_id'      => $device->id,
            'ear_training_quiz_id' => $quiz->id,
            'total_questions'      => 10,
            'correct_answers'      => 7,
            'score'                => 70,
            'status'               => 'completed',
        ]);

        $this->service->sync($user, $device);

        $this->assertDatabaseHas('ear_training_quiz_attempts', [
            'user_id'              => $user->id,
            'ear_training_quiz_id' => $quiz->id,
        ]);
    }

    /** @test */
    public function it_reassigns_quiz_attempts_to_the_user(): void
    {
        $user   = $this->makeUser();
        $device = $this->makeGuestDevice();

        $learning = \App\Models\Learning::create([
            'title' => 'Test Learning',
            'slug' => 'test-learning-' . uniqid(),
            'category' => 'lesson',
            'is_published' => true,
            'status' => 'active',
        ]);
        $quiz = \App\Models\Quiz::create([
            'learning_id' => $learning->id,
            'status' => 'published',
        ]);

        QuizAttempt::create([
            'guest_device_id'     => $device->id,
            'quiz_id'             => $quiz->id,
            'total_questions'     => 5,
            'attempted_questions' => 5,
            'correct_answers'     => 5,
            'score'               => 100.00,
        ]);

        $this->service->sync($user, $device);

        $this->assertDatabaseHas('quiz_attempts', [
            'user_id'        => $user->id,
            'correct_answers' => 5,
        ]);
    }

    /** @test */
    public function it_reassigns_learning_progress_to_the_user(): void
    {
        $user    = $this->makeUser();
        $device  = $this->makeGuestDevice();
        $learning = \App\Models\Learning::create([
            'title' => 'Test Learning',
            'slug' => 'test-learning-' . uniqid(),
            'category' => 'lesson',
            'is_published' => true,
            'status' => 'active',
        ]);

        LearningUserProgress::create([
            'guest_device_id' => $device->id,
            'learning_id'     => $learning->id,
            'is_completed'    => false,
        ]);

        $this->service->sync($user, $device);

        $this->assertDatabaseHas('learning_user_progress', [
            'user_id'     => $user->id,
            'learning_id' => $learning->id,
        ]);
    }

    /** @test */
    public function it_marks_guest_device_as_migrated_and_deletes_it(): void
    {
        $user   = $this->makeUser();
        $device = $this->makeGuestDevice();

        $this->service->sync($user, $device);

        // Device is deleted by cleanupGuestData()
        $this->assertDatabaseMissing('guest_devices', ['id' => $device->id]);
    }

    /** @test */
    public function it_does_nothing_when_there_is_no_guest_data_to_sync(): void
    {
        $user   = $this->makeUser();
        $device = $this->makeGuestDevice();

        // No attempts, no progress — sync should complete without error
        $this->service->sync($user, $device);

        $this->assertDatabaseMissing('guest_devices', ['id' => $device->id]);
    }

    /* ------------------------------------------------------------------
     * Device-linked sync
     * ----------------------------------------------------------------*/

    /** @test */
    public function it_syncs_attempts_linked_by_guest_device_id(): void
    {
        $user        = $this->makeUser();
        $device      = $this->makeGuestDevice();

        $level = \App\Models\EarTrainingLevel::create(['level' => 'advance', 'is_premium' => true]);
        $quiz  = \App\Models\EarTrainingQuiz::create([
            'ear_training_level_id' => $level->id,
            'title' => 'Device Quiz',
            'status' => 'published',
        ]);

        // Attempt linked by guest_device_id
        EarTrainingQuizAttempt::create([
            'guest_device_id'      => $device->id,
            'ear_training_quiz_id' => $quiz->id,
            'total_questions'      => 4,
            'correct_answers'      => 4,
            'score'                => 100,
            'status'               => 'completed',
        ]);

        $this->service->sync($user, $device);

        $this->assertDatabaseHas('ear_training_quiz_attempts', [
            'user_id'              => $user->id,
            'ear_training_quiz_id' => $quiz->id,
        ]);
    }

    /* ------------------------------------------------------------------
     * Error handling / atomicity
     * ----------------------------------------------------------------*/

    /** @test */
    public function it_throws_guest_device_sync_exception_on_db_failure(): void
    {
        $user   = $this->makeUser();
        $device = $this->makeGuestDevice();

        // Force a DB failure inside the transaction
        DB::shouldReceive('transaction')
            ->once()
            ->andThrow(new \Illuminate\Database\QueryException('mysql', 'SELECT 1', [], new \Exception('Simulated DB error')));

        $this->expectException(GuestDeviceSyncException::class);

        $this->service->sync($user, $device);
    }

    /** @test */
    public function it_rolls_back_all_changes_when_sync_fails_midway(): void
    {
        $user   = $this->makeUser();
        $device = $this->makeGuestDevice();

        $level = \App\Models\EarTrainingLevel::create(['level' => 'Beginner', 'is_premium' => false]);
        $quiz  = \App\Models\EarTrainingQuiz::create([
            'ear_training_level_id' => $level->id,
            'title' => 'Rollback Quiz',
            'status' => 'published',
        ]);

        EarTrainingQuizAttempt::create([
            'guest_device_id'      => $device->id,
            'ear_training_quiz_id' => $quiz->id,
            'total_questions'      => 2,
            'correct_answers'      => 1,
            'score'                => 50,
            'status'               => 'completed',
        ]);

        // Partial mock: override migrateToUser to throw after reassignment starts
        $partialDevice = Mockery::mock($device)->makePartial();
        $partialDevice->shouldReceive('migrateToUser')
            ->once()
            ->andThrow(new \RuntimeException('Simulated migration failure'));

        try {
            $this->service->sync($user, $partialDevice);
        } catch (GuestDeviceSyncException) {
            // Expected
        }

        // The ear training attempt must NOT have been reassigned (transaction rolled back)
        $this->assertDatabaseHas('ear_training_quiz_attempts', [
            'guest_device_id' => $device->id,
            'user_id'         => null,
        ]);
    }

    /** @test */
    public function it_logs_sync_start_and_completion(): void
    {
        $user   = $this->makeUser();
        $device = $this->makeGuestDevice();

        Log::shouldReceive('info')
            ->atLeast()->twice(); // "Starting..." and "completed successfully"

        $this->service->sync($user, $device);
    }
}
