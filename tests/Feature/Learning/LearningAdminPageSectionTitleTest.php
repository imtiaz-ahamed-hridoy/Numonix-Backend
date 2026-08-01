<?php

namespace Tests\Feature\Learning;

use App\Models\Learning;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LearningAdminPageSectionTitleTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function admin_can_save_page_section_title_without_elements(): void
    {
        $admin = User::factory()->create(['role' => 'Admin']);

        $response = $this->actingAs($admin)->post(route('learning.store'), [
            'category' => 'lesson',
            'title' => 'Section Title Lesson',
            'slug' => 'section-title-lesson',
            'status' => 'active',
            'is_published' => '0',
            'is_premium' => '0',
            'guest_access_override' => 'null',
            'pages' => [
                [
                    'title' => 'Page Heading',
                    'section_title' => 'New Section Heading',
                ],
            ],
        ]);

        $response->assertRedirect(route('learning.index'));

        $learning = Learning::where('slug', 'section-title-lesson')
            ->with('pages')
            ->firstOrFail();

        $this->assertSame('Page Heading', $learning->pages->first()->title);
        $this->assertSame('New Section Heading', $learning->pages->first()->section_title);
    }

    /** @test */
    public function admin_can_update_page_section_title(): void
    {
        $admin = User::factory()->create(['role' => 'Admin']);
        $learning = Learning::create([
            'category' => 'lesson',
            'title' => 'Existing Lesson',
            'slug' => 'existing-section-title-lesson',
            'status' => 'active',
            'is_published' => false,
        ]);

        $response = $this->actingAs($admin)->post(route('learning.update', $learning->id), [
            'category' => 'lesson',
            'title' => 'Existing Lesson',
            'slug' => 'existing-section-title-lesson',
            'status' => 'active',
            'is_published' => '0',
            'is_premium' => '0',
            'guest_access_override' => 'null',
            'pages' => [
                [
                    'title' => 'Updated Page Heading',
                    'section_title' => 'Updated Section Heading',
                ],
            ],
        ]);

        $response->assertRedirect(route('learning.index'));

        $learning->refresh();
        $learning->load('pages');

        $this->assertSame('Updated Page Heading', $learning->pages->first()->title);
        $this->assertSame('Updated Section Heading', $learning->pages->first()->section_title);
    }
}
