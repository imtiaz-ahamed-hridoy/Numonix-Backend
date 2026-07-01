<?php

namespace Tests\Feature\Admin;

use App\Models\EarTrainingLevel;
use App\Models\User;
use App\Services\ContentAccessConfig;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tests verifying the EarTrainingLevel admin controller alignment.
 *
 * Ensures EarTraining admin CRUD behaves identically to LearningController
 * regarding the is_guest_accessible three-state (null/true/false) and
 * its sync with is_premium.
 */
class EarTrainingAdminAlignmentTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);

        $this->admin = User::factory()->create(['role' => 'Admin']);
    }

    /* ==================================================================
     * Store — Three-state is_guest_accessible
     * ================================================================*/

    /** @test */
    public function store_with_is_guest_accessible_true_sets_is_premium_false(): void
    {
        $response = $this->actingAs($this->admin)->post(route('ear-training.levels.store'), [
            'level'               => 'beginner',
            'status'              => 'published',
            'is_guest_accessible' => 'true',
        ]);

        $response->assertSessionHas('t-success');

        $level = EarTrainingLevel::latest()->first();
        $this->assertTrue($level->is_guest_accessible);
        $this->assertFalse($level->is_premium);
    }

    /** @test */
    public function store_with_is_guest_accessible_false_sets_is_premium_true(): void
    {
        $response = $this->actingAs($this->admin)->post(route('ear-training.levels.store'), [
            'level'               => 'intermediate',
            'status'              => 'published',
            'is_guest_accessible' => 'false',
        ]);

        $response->assertSessionHas('t-success');

        $level = EarTrainingLevel::latest()->first();
        $this->assertFalse($level->is_guest_accessible);
        $this->assertTrue($level->is_premium);
    }

    /** @test */
    public function store_with_is_guest_accessible_null_leaves_is_premium_from_request(): void
    {
        $response = $this->actingAs($this->admin)->post(route('ear-training.levels.store'), [
            'level'               => 'advance',
            'status'              => 'published',
            'is_guest_accessible' => 'null',
            'is_premium'          => '1',
        ]);

        $response->assertSessionHas('t-success');

        $level = EarTrainingLevel::latest()->first();
        $this->assertNull($level->is_guest_accessible);
        $this->assertTrue($level->is_premium);
    }

    /** @test */
    public function store_with_is_guest_accessible_null_and_premium_empty_uses_null(): void
    {
        $response = $this->actingAs($this->admin)->post(route('ear-training.levels.store'), [
            'level'               => 'beginner',
            'status'              => 'published',
            'is_guest_accessible' => 'null',
        ]);

        $response->assertSessionHas('t-success');

        $level = EarTrainingLevel::latest()->first();
        $this->assertNull($level->is_guest_accessible);
        $this->assertNull($level->is_premium);
    }

    /** @test */
    public function store_without_is_guest_accessible_uses_null_default(): void
    {
        $response = $this->actingAs($this->admin)->post(route('ear-training.levels.store'), [
            'level'  => 'beginner',
            'status' => 'published',
        ]);

        $response->assertSessionHas('t-success');

        $level = EarTrainingLevel::latest()->first();
        $this->assertNull($level->is_guest_accessible);
        $this->assertNull($level->is_premium);
    }

    /* ==================================================================
     * Update — Three-state is_guest_accessible (matching store() sync)
     * ================================================================*/

    /** @test */
    public function update_sets_is_guest_accessible_true_and_syncs_is_premium_false(): void
    {
        $level = EarTrainingLevel::create([
            'level'  => 'beginner',
            'status' => 'published',
        ]);

        $response = $this->actingAs($this->admin)->post(route('ear-training.levels.update', $level->id), [
            'level'               => 'beginner',
            'status'              => 'published',
            'is_guest_accessible' => 'true',
        ]);

        $response->assertSessionHas('t-success');

        $level->refresh();
        $this->assertTrue($level->is_guest_accessible);
        $this->assertFalse($level->is_premium);
    }

    /** @test */
    public function update_sets_is_guest_accessible_false_and_syncs_is_premium_true(): void
    {
        $level = EarTrainingLevel::create([
            'level'  => 'intermediate',
            'status' => 'published',
        ]);

        $response = $this->actingAs($this->admin)->post(route('ear-training.levels.update', $level->id), [
            'level'               => 'intermediate',
            'status'              => 'published',
            'is_guest_accessible' => 'false',
        ]);

        $response->assertSessionHas('t-success');

        $level->refresh();
        $this->assertFalse($level->is_guest_accessible);
        $this->assertTrue($level->is_premium);
    }

    /** @test */
    public function update_resets_is_guest_accessible_to_null_and_uses_request_premium(): void
    {
        $level = EarTrainingLevel::create([
            'level'               => 'beginner',
            'status'              => 'published',
            'is_guest_accessible' => true,
            'is_premium'          => false,
        ]);

        $response = $this->actingAs($this->admin)->post(route('ear-training.levels.update', $level->id), [
            'level'               => 'beginner',
            'status'              => 'published',
            'is_guest_accessible' => 'null',
            'is_premium'          => '1',
        ]);

        $response->assertSessionHas('t-success');

        $level->refresh();
        $this->assertNull($level->is_guest_accessible);
        $this->assertTrue($level->is_premium);
    }

    /** @test */
    public function update_without_is_guest_accessible_resets_to_null(): void
    {
        $level = EarTrainingLevel::create([
            'level'               => 'beginner',
            'status'              => 'published',
            'is_guest_accessible' => false,
            'is_premium'          => true,
        ]);

        $response = $this->actingAs($this->admin)->post(route('ear-training.levels.update', $level->id), [
            'level'  => 'beginner',
            'status' => 'published',
        ]);

        $response->assertSessionHas('t-success');

        $level->refresh();
        // When is_guest_accessible is NOT in the request, the default 'null' is used
        // which triggers the else branch, leaving is_premium as null.
        // This is consistent because the field wasn't submitted, so the form reset it to default.
        $this->assertNull($level->is_guest_accessible);
        $this->assertNull($level->is_premium);
    }

    /* ==================================================================
     * ContentAccessConfig reflection — toggle sync end-to-end
     * ================================================================*/

    /** @test */
    public function store_true_reflects_in_content_access_as_unlocked(): void
    {
        $this->actingAs($this->admin)->post(route('ear-training.levels.store'), [
            'level'               => 'beginner',
            'status'              => 'published',
            'is_guest_accessible' => 'true',
        ]);

        ContentAccessConfig::clearCache();

        $level = EarTrainingLevel::latest()->first();
        $access = ContentAccessConfig::isEarTrainingLevelAccessible($level, null, 1);

        $this->assertFalse($access['is_locked']);
        $this->assertTrue($access['is_guest_accessible']);
    }

    /** @test */
    public function store_false_reflects_in_content_access_as_locked(): void
    {
        $this->actingAs($this->admin)->post(route('ear-training.levels.store'), [
            'level'               => 'advance',
            'status'              => 'published',
            'is_guest_accessible' => 'false',
        ]);

        ContentAccessConfig::clearCache();

        $level = EarTrainingLevel::latest()->first();
        $access = ContentAccessConfig::isEarTrainingLevelAccessible($level, null, 1);

        $this->assertTrue($access['is_locked']);
        $this->assertFalse($access['is_guest_accessible']);
        $this->assertEquals('subscription_required', $access['lock_reason']);
    }

    /** @test */
    public function update_true_reflects_in_content_access_as_unlocked(): void
    {
        $level = EarTrainingLevel::create([
            'level'  => 'beginner',
            'status' => 'published',
        ]);

        $this->actingAs($this->admin)->post(route('ear-training.levels.update', $level->id), [
            'level'               => 'beginner',
            'status'              => 'published',
            'is_guest_accessible' => 'true',
        ]);

        ContentAccessConfig::clearCache();

        $level->refresh();
        $access = ContentAccessConfig::isEarTrainingLevelAccessible($level, null, 1);

        $this->assertFalse($access['is_locked']);
        $this->assertTrue($access['is_guest_accessible']);
    }

    /* ==================================================================
     * Validation
     * ================================================================*/

    /** @test */
    public function store_rejects_invalid_is_guest_accessible_value(): void
    {
        $response = $this->actingAs($this->admin)->post(route('ear-training.levels.store'), [
            'level'               => 'beginner',
            'status'              => 'published',
            'is_guest_accessible' => 'maybe',
        ]);

        $response->assertSessionHasErrors('is_guest_accessible');
    }

    /** @test */
    public function update_rejects_invalid_is_guest_accessible_value(): void
    {
        $level = EarTrainingLevel::create([
            'level'  => 'beginner',
            'status' => 'published',
        ]);

        $response = $this->actingAs($this->admin)->post(route('ear-training.levels.update', $level->id), [
            'level'               => 'beginner',
            'status'              => 'published',
            'is_guest_accessible' => 'invalid',
        ]);

        $response->assertSessionHasErrors('is_guest_accessible');
    }
}
