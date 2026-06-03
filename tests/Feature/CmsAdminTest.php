<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\Page;
use App\Models\User;

class CmsAdminTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function admin_can_add_section_to_page()
    {
        $admin = User::factory()->create(['role' => 'Admin']);

        $page = Page::create([
            'title' => 'Test Page',
            'slug' => 'test-page',
            'published' => true,
        ]);

        $response = $this->actingAs($admin)
            ->post(route('cms.pages.sections.store', $page->id), [
                'type' => 'intro',
                'content' => json_encode(['paragraphs' => ['Hello world']]),
            ]);

        $response->assertStatus(302);

        $this->assertDatabaseHas('page_sections', [
            'page_id' => $page->id,
            'type' => 'intro',
        ]);
    }
}
