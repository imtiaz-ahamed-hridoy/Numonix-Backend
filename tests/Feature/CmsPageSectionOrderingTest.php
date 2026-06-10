<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\User;

class CmsPageSectionOrderingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
    }

    private function createAdmin()
    {
        return User::factory()->create([
            'role' => 'Admin',
            'status' => 'active',
        ]);
    }

    /** @test */
    public function sections_are_saved_in_correct_order()
    {
        $admin = $this->createAdmin();
        $page = Page::create([
            'title' => 'Test Page',
            'slug' => 'test-page',
            'published' => true,
        ]);

        // Add 3 sections with specific order values
        $response = $this->actingAs($admin)
            ->post(route('cms.pages.update', $page->id), [
                'title' => 'Test Page',
                'slug' => 'test-page',
                'published' => 1,
                'sections' => [
                    [
                        'type' => 'title',
                        'order' => 1,
                        'content' => ['text' => 'First Section'],
                    ],
                    [
                        'type' => 'text',
                        'order' => 2,
                        'content' => ['text' => 'Second Section'],
                    ],
                    [
                        'type' => 'quote',
                        'order' => 3,
                        'content' => ['text' => 'Third Section', 'attribution' => 'Author'],
                    ],
                ],
            ]);

        $response->assertRedirect(route('cms.pages.index'));

        // Verify all 3 sections exist in the database with correct order
        $sections = $page->fresh()->sections()->orderBy('order')->get();
        $this->assertCount(3, $sections);

        $this->assertEquals('First Section', $sections[0]->content['text']);
        $this->assertEquals(1, $sections[0]->order);
        $this->assertEquals('title', $sections[0]->type);

        $this->assertEquals('Second Section', $sections[1]->content['text']);
        $this->assertEquals(2, $sections[1]->order);
        $this->assertEquals('text', $sections[1]->type);

        $this->assertEquals('Third Section', $sections[2]->content['text']);
        $this->assertEquals(3, $sections[2]->order);
        $this->assertEquals('quote', $sections[2]->type);
    }

    /** @test */
    public function sections_can_be_reordered_by_changing_order_values()
    {
        $admin = $this->createAdmin();
        $page = Page::create([
            'title' => 'Reorder Page',
            'slug' => 'reorder-page',
            'published' => true,
        ]);

        // Create 3 sections initially
        $section1 = $page->sections()->create([
            'type' => 'title',
            'order' => 1,
            'content' => ['text' => 'First'],
        ]);
        $section2 = $page->sections()->create([
            'type' => 'text',
            'order' => 2,
            'content' => ['text' => 'Second'],
        ]);
        $section3 = $page->sections()->create([
            'type' => 'quote',
            'order' => 3,
            'content' => ['text' => 'Third', 'attribution' => 'Me'],
        ]);

        // Now reorder: send sections in different order with updated order values
        // Simulating: move section 3 (quote "Third") to position 1,
        // section 1 (title "First") to position 2,
        // section 2 (text "Second") to position 3
        $response = $this->actingAs($admin)
            ->post(route('cms.pages.update', $page->id), [
                'title' => 'Reorder Page',
                'slug' => 'reorder-page',
                'published' => 1,
                'sections' => [
                    [
                        'id' => $section3->id,
                        'type' => 'quote',
                        'order' => 1,  // was 3, now 1
                        'content' => ['text' => 'Third', 'attribution' => 'Me'],
                    ],
                    [
                        'id' => $section1->id,
                        'type' => 'title',
                        'order' => 2,  // was 1, now 2
                        'content' => ['text' => 'First'],
                    ],
                    [
                        'id' => $section2->id,
                        'type' => 'text',
                        'order' => 3,  // was 2, now 3
                        'content' => ['text' => 'Second'],
                    ],
                ],
            ]);

        $response->assertRedirect(route('cms.pages.index'));

        // Verify reordered sections
        $sections = $page->fresh()->sections()->orderBy('order')->get();
        $this->assertCount(3, $sections);

        // First should now be "Third" (was section 3, now order 1)
        $this->assertEquals('Third', $sections[0]->content['text']);
        $this->assertEquals(1, $sections[0]->order);
        $this->assertEquals($section3->id, $sections[0]->id);

        // Second should now be "First" (was section 1, now order 2)
        $this->assertEquals('First', $sections[1]->content['text']);
        $this->assertEquals(2, $sections[1]->order);
        $this->assertEquals($section1->id, $sections[1]->id);

        // Third should now be "Second" (was section 2, now order 3)
        $this->assertEquals('Second', $sections[2]->content['text']);
        $this->assertEquals(3, $sections[2]->order);
        $this->assertEquals($section2->id, $sections[2]->id);
    }

    /** @test */
    public function sections_can_be_added_between_existing_sections()
    {
        $admin = $this->createAdmin();
        $page = Page::create([
            'title' => 'Insert Page',
            'slug' => 'insert-page',
            'published' => true,
        ]);

        // Create 2 sections
        $section1 = $page->sections()->create([
            'type' => 'title',
            'order' => 1,
            'content' => ['text' => 'Top'],
        ]);
        $section2 = $page->sections()->create([
            'type' => 'quote',
            'order' => 2,
            'content' => ['text' => 'Bottom', 'attribution' => 'Me'],
        ]);

        // Insert a new section between them: existing sections get re-ordered
        $response = $this->actingAs($admin)
            ->post(route('cms.pages.update', $page->id), [
                'title' => 'Insert Page',
                'slug' => 'insert-page',
                'published' => 1,
                'sections' => [
                    [
                        'id' => $section1->id,
                        'type' => 'title',
                        'order' => 1,
                        'content' => ['text' => 'Top'],
                    ],
                    [
                        // New section (no id), inserted between
                        'type' => 'text',
                        'order' => 2,
                        'content' => ['text' => 'Inserted Middle'],
                    ],
                    [
                        'id' => $section2->id,
                        'type' => 'quote',
                        'order' => 3,
                        'content' => ['text' => 'Bottom', 'attribution' => 'Me'],
                    ],
                ],
            ]);

        $response->assertRedirect(route('cms.pages.index'));

        // Verify 3 sections, correctly ordered
        $sections = $page->fresh()->sections()->orderBy('order')->get();
        $this->assertCount(3, $sections);

        $this->assertEquals('Top', $sections[0]->content['text']);
        $this->assertEquals(1, $sections[0]->order);

        $this->assertEquals('Inserted Middle', $sections[1]->content['text']);
        $this->assertEquals(2, $sections[1]->order);

        $this->assertEquals('Bottom', $sections[2]->content['text']);
        $this->assertEquals(3, $sections[2]->order);
    }

    /** @test */
    public function deleting_a_section_removes_it_and_preserves_order()
    {
        $admin = $this->createAdmin();
        $page = Page::create([
            'title' => 'Delete Page',
            'slug' => 'delete-page',
            'published' => true,
        ]);

        $section1 = $page->sections()->create([
            'type' => 'title',
            'order' => 1,
            'content' => ['text' => 'Keep 1'],
        ]);
        $section2 = $page->sections()->create([
            'type' => 'text',
            'order' => 2,
            'content' => ['text' => 'Delete Me'],
        ]);
        $section3 = $page->sections()->create([
            'type' => 'quote',
            'order' => 3,
            'content' => ['text' => 'Keep 2', 'attribution' => 'Me'],
        ]);

        // Remove section2 by omitting it from the update
        $response = $this->actingAs($admin)
            ->post(route('cms.pages.update', $page->id), [
                'title' => 'Delete Page',
                'slug' => 'delete-page',
                'published' => 1,
                'sections' => [
                    [
                        'id' => $section1->id,
                        'type' => 'title',
                        'order' => 1,
                        'content' => ['text' => 'Keep 1'],
                    ],
                    [
                        'id' => $section3->id,
                        'type' => 'quote',
                        'order' => 2,
                        'content' => ['text' => 'Keep 2', 'attribution' => 'Me'],
                    ],
                ],
            ]);

        $response->assertRedirect(route('cms.pages.index'));

        // Verify only 2 sections remain
        $sections = $page->fresh()->sections()->orderBy('order')->get();
        $this->assertCount(2, $sections);

        $this->assertEquals('Keep 1', $sections[0]->content['text']);
        $this->assertEquals(1, $sections[0]->order);

        $this->assertEquals('Keep 2', $sections[1]->content['text']);
        $this->assertEquals(2, $sections[1]->order);

        // Verify the deleted section is gone
        $this->assertNull(PageSection::find($section2->id));
    }

    /** @test */
    public function section_content_is_updated_when_edited()
    {
        $admin = $this->createAdmin();
        $page = Page::create([
            'title' => 'Edit Content Page',
            'slug' => 'edit-content-page',
            'published' => true,
        ]);

        $section = $page->sections()->create([
            'type' => 'text',
            'order' => 1,
            'content' => ['text' => 'Original Content'],
        ]);

        // Update the content
        $response = $this->actingAs($admin)
            ->post(route('cms.pages.update', $page->id), [
                'title' => 'Edit Content Page',
                'slug' => 'edit-content-page',
                'published' => 1,
                'sections' => [
                    [
                        'id' => $section->id,
                        'type' => 'text',
                        'order' => 1,
                        'content' => ['text' => 'Updated Content'],
                    ],
                ],
            ]);

        $response->assertRedirect(route('cms.pages.index'));

        // Verify content was updated
        $freshSection = $section->fresh();
        $this->assertEquals('Updated Content', $freshSection->content['text']);
        $this->assertEquals(1, $freshSection->order);
    }

    /** @test */
    public function page_meta_fields_are_updated_correctly()
    {
        $admin = $this->createAdmin();
        $page = Page::create([
            'title' => 'Original Title',
            'slug' => 'original-slug',
            'subtitle' => 'Original Subtitle',
            'published' => false,
        ]);

        // Update all meta fields
        $response = $this->actingAs($admin)
            ->post(route('cms.pages.update', $page->id), [
                'title' => 'Updated Title',
                'slug' => 'updated-slug',
                'subtitle' => 'Updated Subtitle',
                'published' => 1,
            ]);

        $response->assertRedirect(route('cms.pages.index'));

        $page->refresh();
        $this->assertEquals('Updated Title', $page->title);
        $this->assertEquals('updated-slug', $page->slug);
        $this->assertEquals('Updated Subtitle', $page->subtitle);
        $this->assertTrue($page->published);
    }
}
