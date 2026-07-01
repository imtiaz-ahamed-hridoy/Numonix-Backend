<?php

namespace Tests\Feature\EarTraining;

use App\Models\EarTrainingLevel;
use App\Models\EarTrainingQuizAttempt;
use App\Services\ContentAccessConfig;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Helpers\EarTrainingTestHelpers;
use Tests\TestCase;
use Database\Seeders\GuestAccessSettingSeeder;

class LevelListingStateTest extends TestCase
{
    use RefreshDatabase, EarTrainingTestHelpers;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Ensure settings are seeded so tier limits work correctly
        $this->seed(GuestAccessSettingSeeder::class);
        ContentAccessConfig::clearCache();
    }

    public function test_level_state_transitions_correctly()
    {
        // 1. Create a beginner level with 1 quiz and 2 questions
        $level = $this->createLevelWithQuizzes(1, 2, ['level' => 'beginner']);
        $quiz = $level->quizzes->first();
        
        $user = $this->actingAsTierUser('tier_3');

        // Initial state: no attempts -> not-started
        $response = $this->getJson('/api/ear-training/levels');
        $response->assertStatus(200);
        
        $levelData = $response->json('data.levels.0');
        $this->assertEquals('not-started', $levelData['status']);
        $this->assertNull($levelData['bestScore']);
        $this->assertFalse($levelData['passed']);

        // Create an IN PROGRESS attempt -> should still be not-started
        $attempt = $this->createAttempt($user, $quiz);
        
        $response = $this->getJson('/api/ear-training/levels');
        $levelData = $response->json('data.levels.0');
        $this->assertEquals('not-started', $levelData['status']);
        
        // Complete the attempt with a score of 70 (7/10) -> practised, not passed
        $attempt->update([
            'status' => 'completed',
            'score'  => 70,
        ]);
        
        $response = $this->getJson('/api/ear-training/levels');
        $levelData = $response->json('data.levels.0');
        $this->assertEquals('practised', $levelData['status']);
        $this->assertEquals(7, $levelData['bestScore']);
        $this->assertFalse($levelData['passed']);
        
        // Create a SECOND attempt, score 90 (9/10) -> practised, passed
        $this->completeAttempt($user, $quiz, 90);
        
        $response = $this->getJson('/api/ear-training/levels');
        $levelData = $response->json('data.levels.0');
        $this->assertEquals('practised', $levelData['status']);
        $this->assertEquals(9, $levelData['bestScore']);
        $this->assertTrue($levelData['passed']);
    }

    public function test_tier1_access_limits()
    {
        $this->actingAsTierUser('tier_1');

        // Create 2 beginner levels. Seeder sets tier1_ear_training_beginner_levels to 1.
        // So the first is accessible, the second is locked.
        $this->createLevel(['level' => 'beginner']);
        $this->createLevel(['level' => 'beginner']);
        
        // Create an intermediate level. Seeder sets tier1_ear_training_intermediate_levels to 0.
        // So it should be locked.
        $this->createLevel(['level' => 'intermediate']);

        $response = $this->getJson('/api/ear-training/levels');
        $response->assertStatus(200);
        
        $levels = $response->json('data.levels');
        $this->assertCount(3, $levels);
        
        // First beginner level (position 1) -> not-started
        $this->assertEquals('not-started', $levels[0]['status']);
        $this->assertFalse($levels[0]['is_locked']);
        
        // Second beginner level (position 2) -> locked
        $this->assertEquals('locked', $levels[1]['status']);
        $this->assertTrue($levels[1]['is_locked']);
        $this->assertEquals('tier_limit_exceeded', $levels[1]['lock_reason']);
        
        // First intermediate level (position 1, but limit is 0) -> locked
        $this->assertEquals('locked', $levels[2]['status']);
        $this->assertTrue($levels[2]['is_locked']);
        $this->assertEquals('subscription_required', $levels[2]['lock_reason']);
    }

    public function test_tier2_bypasses_limits()
    {
        $this->actingAsTierUser('tier_2');

        // Tier 2 has limits of 99, so all should be accessible.
        $this->createLevel(['level' => 'beginner']);
        $this->createLevel(['level' => 'beginner']);
        $this->createLevel(['level' => 'intermediate']);
        $this->createLevel(['level' => 'advance']);

        $response = $this->getJson('/api/ear-training/levels');
        $response->assertStatus(200);
        
        $levels = $response->json('data.levels');
        $this->assertCount(4, $levels);
        
        foreach ($levels as $level) {
            $this->assertFalse($level['is_locked']);
            $this->assertEquals('not-started', $level['status']);
        }
    }

    public function test_admin_is_premium_override()
    {
        $this->actingAsTierUser('tier_1');

        // Create a beginner level, but explicitly locked (is_premium = true)
        // Even though tier_1 has a beginner limit of 1, the explicit lock wins.
        $this->createLevel(['level' => 'beginner', 'is_premium' => true]);

        // Create an intermediate level, but explicitly freed (is_premium = false)
        // Even though tier_1 has an intermediate limit of 0, the explicit unlock wins.
        $this->createLevel(['level' => 'intermediate', 'is_premium' => false]);

        $response = $this->getJson('/api/ear-training/levels');
        
        $levels = $response->json('data.levels');
        
        // First level explicitly locked
        $this->assertTrue($levels[0]['is_locked']);
        $this->assertEquals('subscription_required', $levels[0]['lock_reason']);
        
        // Second level explicitly accessible
        $this->assertFalse($levels[1]['is_locked']);
        $this->assertEquals('not-started', $levels[1]['status']);
    }
}
