<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\Page;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class CmsAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
    }

    /** @test */
    public function admin_can_add_section_to_page()
    {
        $admin = User::factory()->create([
            'role' => 'Admin',
            'status' => 'active',
        ]);

        $page = Page::create([
            'title' => 'Test Page',
            'slug' => 'test-page',
            'published' => true,
        ]);

        $response = $this->actingAs($admin)
            ->post(route('cms.pages.update', $page->id), [
                'title' => 'Test Page',
                'slug' => 'test-page',
                'published' => 1,
                'sections' => [
                    [
                        'type' => 'text',
                        'order' => 1,
                        'content' => ['text' => 'Hello world'],
                    ]
                ]
            ]);

        $response->assertRedirect(route('cms.pages.index'));

        $this->assertDatabaseHas('page_sections', [
            'page_id' => $page->id,
            'type' => 'text',
        ]);
    }
}
