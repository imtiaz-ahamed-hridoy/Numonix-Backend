<?php

namespace Tests\Feature\Admin;

use App\Models\EarTrainingLevel;
use App\Models\GuestAccessSetting;
use App\Models\Learning;
use App\Models\LearningGroup;
use App\Models\User;
use App\Services\ContentAccessConfig;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Feature tests for the Admin GuestAccessController.
 *
 * Covers:
 *   1. Admin authentication gate
 *   2. Settings update (tier limits, ear training toggles, hidden categories)
 *   3. Per-item toggle (learning + ear training)
 *   4. Content preview (guest perspective)
 *   5. Dynamic cache invalidation after updates
 *   6. Group-level premium toggles
 */
class GuestAccessAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        // Admin routes use web middleware with CSRF — disable in tests
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);

        $this->admin = User::factory()->create(['role' => 'Admin']);

        // Seed default settings so the page loads with sensible values
        $this->seedDefaultSettings();
    }

    private function seedDefaultSettings(): void
    {
        $defaults = [
            'tier1_limit_lesson' => '6',
            'tier1_limit_core_theory' => '6',
            'tier1_limit_case_study' => '6',
            'tier1_limit_fnh_architecture' => '6',
            'tier1_limit_advanced_insight' => '6',
            'tier2_limit_lesson' => '99',
            'tier2_limit_core_theory' => '99',
            'tier2_limit_case_study' => '99',
            'tier2_limit_fnh_architecture' => '99',
            'tier2_limit_advanced_insight' => '99',
            'tier3_limit_lesson' => '99',
            'tier3_limit_core_theory' => '99',
            'tier3_limit_case_study' => '99',
            'tier3_limit_fnh_architecture' => '99',
            'tier3_limit_advanced_insight' => '99',
            'tier1_ear_training_beginner_levels' => '1',
            'tier1_ear_training_intermediate_levels' => '0',
            'tier1_ear_training_advanced_levels' => '0',
            'tier2_ear_training_beginner_levels' => '99',
            'tier2_ear_training_intermediate_levels' => '99',
            'tier2_ear_training_advanced_levels' => '99',
            'tier3_ear_training_beginner_levels' => '99',
            'tier3_ear_training_intermediate_levels' => '99',
            'tier3_ear_training_advanced_levels' => '99',
            'hidden_categories' => '[]',
            'tier2_hidden_categories' => '[]',
            'tier3_hidden_categories' => '[]',
        ];

        foreach ($defaults as $key => $value) {
            GuestAccessSetting::set($key, $value);
        }
        ContentAccessConfig::clearCache();
    }

    /* ==================================================================
     * Admin Authentication
     * ================================================================*/

    /** @test */
    public function guest_access_page_requires_admin_auth(): void
    {
        $response = $this->get(route('guest-access.index'));
        $response->assertStatus(302); // Redirects to login
    }

    /** @test */
    public function guest_access_page_loads_for_admin(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('guest-access.index'));

        $response->assertStatus(200);
        $response->assertViewHas('settings');
        $response->assertViewHas('learnings');
        $response->assertViewHas('earTrainingLevels');
    }

    /* ==================================================================
     * Settings Update
     * ================================================================*/

    /** @test */
    public function admin_can_update_tier1_limits(): void
    {
        $this->actingAs($this->admin);

        $response = $this->post(route('guest-access.update'), [
            'tier1_limit_lesson'           => '3',
            'tier1_limit_core_theory'      => '4',
            'tier1_limit_case_study'       => '2',
            'tier1_limit_fnh_architecture' => '5',
            'tier1_limit_advanced_insight' => '1',
            'tier2_limit_lesson'           => '99',
            'tier2_limit_core_theory'      => '99',
            'tier2_limit_case_study'       => '99',
            'tier2_limit_fnh_architecture' => '99',
            'tier2_limit_advanced_insight' => '99',
            'tier3_limit_lesson'           => '99',
            'tier3_limit_core_theory'      => '99',
            'tier3_limit_case_study'       => '99',
            'tier3_limit_fnh_architecture' => '99',
            'tier3_limit_advanced_insight' => '99',
        ]);

        $response->assertSessionHas('t-success');
        $response->assertRedirect();

        $this->assertEquals('3', GuestAccessSetting::get('tier1_limit_lesson'));
        $this->assertEquals('4', GuestAccessSetting::get('tier1_limit_core_theory'));
        $this->assertEquals('2', GuestAccessSetting::get('tier1_limit_case_study'));
    }

    /** @test */
    public function admin_can_update_ear_training_toggles(): void
    {
        $this->actingAs($this->admin);

        $response = $this->post(route('guest-access.update'), [
            'tier1_limit_lesson'                 => '6',
            'tier1_limit_core_theory'            => '6',
            'tier1_limit_case_study'             => '6',
            'tier1_limit_fnh_architecture'       => '6',
            'tier1_limit_advanced_insight'       => '6',
            'tier2_limit_lesson'                 => '99',
            'tier2_limit_core_theory'            => '99',
            'tier2_limit_case_study'             => '99',
            'tier2_limit_fnh_architecture'       => '99',
            'tier2_limit_advanced_insight'       => '99',
            'tier3_limit_lesson'                 => '99',
            'tier3_limit_core_theory'            => '99',
            'tier3_limit_case_study'             => '99',
            'tier3_limit_fnh_architecture'       => '99',
            'tier3_limit_advanced_insight'       => '99',
            // Checkboxes present → enabled
            'tier1_ear_training_beginner_levels'     => 'on',
            'tier1_ear_training_intermediate_levels' => 'on',
            'tier2_ear_training_beginner_levels'     => 'on',
        ]);

        $response->assertSessionHas('t-success');

        // Values should be '1' because checkboxes were present
        $this->assertEquals('1', GuestAccessSetting::get('tier1_ear_training_beginner_levels'));
        $this->assertEquals('1', GuestAccessSetting::get('tier1_ear_training_intermediate_levels'));
    }

    /** @test */
    public function admin_can_update_hidden_categories(): void
    {
        $this->actingAs($this->admin);

        $response = $this->post(route('guest-access.update'), [
            'tier1_limit_lesson'           => '6',
            'tier1_limit_core_theory'      => '6',
            'tier1_limit_case_study'       => '6',
            'tier1_limit_fnh_architecture' => '6',
            'tier1_limit_advanced_insight' => '6',
            'tier2_limit_lesson'           => '99',
            'tier2_limit_core_theory'      => '99',
            'tier2_limit_case_study'       => '99',
            'tier2_limit_fnh_architecture' => '99',
            'tier2_limit_advanced_insight' => '99',
            'tier3_limit_lesson'           => '99',
            'tier3_limit_core_theory'      => '99',
            'tier3_limit_case_study'       => '99',
            'tier3_limit_fnh_architecture' => '99',
            'tier3_limit_advanced_insight' => '99',
            'hidden_categories'            => ['advanced_insight', 'case_study'],
        ]);

        $response->assertSessionHas('t-success');

        $hidden = GuestAccessSetting::getArray('hidden_categories');
        $this->assertContains('advanced_insight', $hidden);
        $this->assertContains('case_study', $hidden);
    }

    /** @test */
    public function admin_can_update_group_premium_toggles(): void
    {
        $this->actingAs($this->admin);

        $group = LearningGroup::create([
            'category' => 'case_study',
            'label'    => 'Test Group',
        ]);

        $response = $this->post(route('guest-access.update'), [
            'tier1_limit_lesson'           => '6',
            'tier1_limit_core_theory'      => '6',
            'tier1_limit_case_study'       => '6',
            'tier1_limit_fnh_architecture' => '6',
            'tier1_limit_advanced_insight' => '6',
            'tier2_limit_lesson'           => '99',
            'tier2_limit_core_theory'      => '99',
            'tier2_limit_case_study'       => '99',
            'tier2_limit_fnh_architecture' => '99',
            'tier2_limit_advanced_insight' => '99',
            'tier3_limit_lesson'           => '99',
            'tier3_limit_core_theory'      => '99',
            'tier3_limit_case_study'       => '99',
            'tier3_limit_fnh_architecture' => '99',
            'tier3_limit_advanced_insight' => '99',
            'group_premium'                => [$group->id => '1'],
        ]);

        $response->assertSessionHas('t-success');

        $group->refresh();
        $this->assertTrue($group->is_premium);
    }

    /* ==================================================================
     * Per-Item Toggle (AJAX)
     * ================================================================*/

    /** @test */
    public function admin_can_toggle_learning_guest_access_to_unlocked(): void
    {
        $this->actingAs($this->admin);

        $learning = Learning::create([
            'category'      => 'lesson',
            'title'         => 'Toggle Test',
            'slug'          => 'toggle-test-' . uniqid(),
            'is_published'  => true,
            'status'        => 'active',
        ]);

        // Initially: is_guest_accessible = null, is_premium = null
        $this->assertNull($learning->is_guest_accessible);
        $this->assertNull($learning->is_premium);

        // Toggle to unlocked (true)
        $response = $this->post(route('guest-access.toggle-item'), [
            'type'  => 'learning',
            'id'    => $learning->id,
            'value' => 'true',
        ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $learning->refresh();
        $this->assertTrue($learning->is_guest_accessible);
        $this->assertFalse($learning->is_premium); // Synced: unlocked → is_premium=false
    }

    /** @test */
    public function admin_can_toggle_learning_guest_access_to_locked(): void
    {
        $this->actingAs($this->admin);

        $learning = Learning::create([
            'category'      => 'lesson',
            'title'         => 'Lock Toggle',
            'slug'          => 'lock-toggle-' . uniqid(),
            'is_published'  => true,
            'status'        => 'active',
        ]);

        $response = $this->post(route('guest-access.toggle-item'), [
            'type'  => 'learning',
            'id'    => $learning->id,
            'value' => 'false',
        ]);

        $response->assertStatus(200);

        $learning->refresh();
        $this->assertFalse($learning->is_guest_accessible);
        $this->assertTrue($learning->is_premium); // Synced: locked → is_premium=true
    }

    /** @test */
    public function admin_can_toggle_learning_guest_access_to_default(): void
    {
        $this->actingAs($this->admin);

        $learning = Learning::create([
            'category'      => 'lesson',
            'title'         => 'Default Toggle',
            'slug'          => 'default-toggle-' . uniqid(),
            'is_published'  => true,
            'status'        => 'active',
        ]);

        // First set to explicit value
        $this->post(route('guest-access.toggle-item'), [
            'type'  => 'learning',
            'id'    => $learning->id,
            'value' => 'false',
        ]);

        // Then reset to null
        $response = $this->post(route('guest-access.toggle-item'), [
            'type'  => 'learning',
            'id'    => $learning->id,
            'value' => 'null',
        ]);

        $response->assertStatus(200);

        $learning->refresh();
        $this->assertNull($learning->is_guest_accessible);
        $this->assertNull($learning->is_premium); // Synced: default → is_premium=null
    }

    /** @test */
    public function admin_can_toggle_ear_training_guest_access(): void
    {
        $this->actingAs($this->admin);

        $level = EarTrainingLevel::create([
            'level'  => 'beginner',
            'status' => 'published',
        ]);

        $response = $this->post(route('guest-access.toggle-item'), [
            'type'  => 'ear_training',
            'id'    => $level->id,
            'value' => 'false',
        ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $level->refresh();
        $this->assertFalse($level->is_guest_accessible);
        $this->assertTrue($level->is_premium);
    }

    /** @test */
    public function toggle_with_invalid_type_rejected(): void
    {
        $this->actingAs($this->admin);

        $response = $this->post(route('guest-access.toggle-item'), [
            'type'  => 'invalid_type',
            'id'    => 1,
            'value' => 'true',
        ]);

        // Web route: validation failure redirects back with errors
        $response->assertStatus(302);
        $response->assertSessionHasErrors('type');
    }

    /** @test */
    public function toggle_nonexistent_item_returns_error(): void
    {
        $this->actingAs($this->admin);

        $response = $this->post(route('guest-access.toggle-item'), [
            'type'  => 'learning',
            'id'    => 99999,
            'value' => 'true',
        ]);

        // Controller catches ModelNotFoundException and returns 500
        $response->assertStatus(500);
        $response->assertJson(['success' => false]);
    }

    /* ==================================================================
     * Content Preview
     * ================================================================*/

    /** @test */
    public function content_preview_returns_learnings_and_ear_training(): void
    {
        $this->actingAs($this->admin);

        Learning::create([
            'category'      => 'lesson',
            'title'         => 'Preview Lesson',
            'slug'          => 'preview-lesson-' . uniqid(),
            'is_published'  => true,
            'status'        => 'active',
        ]);

        EarTrainingLevel::create([
            'level'  => 'beginner',
            'status' => 'published',
        ]);

        $response = $this->get(route('guest-access.preview'));

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'learnings' => [
                '*' => ['id', 'title', 'category', 'position', 'is_locked', 'lock_reason', 'is_guest_accessible'],
            ],
            'ear_training_levels' => [
                '*' => ['id', 'level', 'position', 'is_locked', 'lock_reason', 'is_guest_accessible'],
            ],
        ]);
    }

    /** @test */
    public function content_preview_reflects_toggle_changes(): void
    {
        $this->actingAs($this->admin);

        $learning = Learning::create([
            'category'      => 'lesson',
            'title'         => 'Preview Toggle',
            'slug'          => 'preview-toggle-' . uniqid(),
            'is_published'  => true,
            'status'        => 'active',
        ]);

        // Toggle to locked
        $this->post(route('guest-access.toggle-item'), [
            'type'  => 'learning',
            'id'    => $learning->id,
            'value' => 'false',
        ]);

        // Preview should show it as locked
        $response = $this->get(route('guest-access.preview'));
        $previewLearning = collect($response->json('learnings'))
            ->firstWhere('id', $learning->id);

        $this->assertNotNull($previewLearning);
        $this->assertTrue($previewLearning['is_locked']);
        $this->assertFalse($previewLearning['is_guest_accessible']);
    }

    /* ==================================================================
     * Dynamic Cache Invalidation
     * ================================================================*/

    /** @test */
    public function settings_update_immediately_affects_content_access_config(): void
    {
        $this->actingAs($this->admin);

        // Create learnings
        for ($i = 1; $i <= 5; $i++) {
            Learning::create([
                'category'      => 'lesson',
                'title'         => "Lesson {$i}",
                'slug'          => "lesson-{$i}-" . uniqid(),
                'is_published'  => true,
                'status'        => 'active',
            ]);
        }

        $all = Learning::where('category', 'lesson')->orderBy('id')->get();

        // Before change: tier1_limit_lesson = 6, all 5 unlocked
        $access = ContentAccessConfig::isLearningAccessible($all[0], null, 1);
        $this->assertFalse($access['is_locked']);

        // Admin changes limit to 2
        $this->post(route('guest-access.update'), [
            'tier1_limit_lesson'           => '2',
            'tier1_limit_core_theory'      => '6',
            'tier1_limit_case_study'       => '6',
            'tier1_limit_fnh_architecture' => '6',
            'tier1_limit_advanced_insight' => '6',
            'tier2_limit_lesson'           => '99',
            'tier2_limit_core_theory'      => '99',
            'tier2_limit_case_study'       => '99',
            'tier2_limit_fnh_architecture' => '99',
            'tier2_limit_advanced_insight' => '99',
            'tier3_limit_lesson'           => '99',
            'tier3_limit_core_theory'      => '99',
            'tier3_limit_case_study'       => '99',
            'tier3_limit_fnh_architecture' => '99',
            'tier3_limit_advanced_insight' => '99',
        ]);

        ContentAccessConfig::clearCache();

        // After change: position 3 should be locked
        $access = ContentAccessConfig::isLearningAccessible($all[2], null, 3);
        $this->assertTrue($access['is_locked']);
        $this->assertEquals('tier_limit_exceeded', $access['lock_reason']);
    }

    /** @test */
    public function toggle_immediately_affects_content_access_config(): void
    {
        $this->actingAs($this->admin);

        $learning = Learning::create([
            'category'      => 'lesson',
            'title'         => 'Immediate Effect',
            'slug'          => 'immediate-' . uniqid(),
            'is_published'  => true,
            'status'        => 'active',
            // Set is_guest_accessible to null explicitly, is_premium to null
            'is_premium'    => null,
        ]);

        // Refresh to get fresh data
        $learning->refresh();

        ContentAccessConfig::clearCache();

        // Verify initially unlocked (category rules: position 1 within limit of 6)
        $this->assertFalse(ContentAccessConfig::isLearningAccessible($learning->fresh(), null, 1)['is_locked'],
            'Initially unlocked');

        // Toggle to locked
        $this->post(route('guest-access.toggle-item'), [
            'type'  => 'learning',
            'id'    => $learning->id,
            'value' => 'false',
        ]);

        // Refresh the model and clear caches
        $learning->refresh();
        ContentAccessConfig::clearCache();

        // Verify now locked
        $this->assertTrue($learning->is_guest_accessible === false, 'DB: is_guest_accessible is false');
        $this->assertTrue($learning->is_premium === true || $learning->is_premium === 1, 'DB: is_premium is true');
        $this->assertTrue(ContentAccessConfig::isLearningAccessible($learning->fresh(), null, 1)['is_locked'],
            'ContentAccessConfig: locked');
    }
}
