<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\Page;

class PageApiTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function pages_index_returns_published_pages()
    {
        $page = Page::create([
            'title' => 'About',
            'slug' => 'about',
            'published' => true,
        ]);

        $response = $this->getJson('/api/pages');
        $response->assertStatus(200)
            ->assertJsonStructure(['data' => [['id','title','slug','sections']]]);
    }

    /** @test */
    public function pages_show_returns_page_with_sections()
    {
        $page = Page::create([
            'title' => 'Glossary',
            'slug' => 'glossary',
            'published' => true,
        ]);

        $page->sections()->create([
            'type' => 'glossary_list',
            'order' => 1,
            'content' => [
                ['term' => 'T (Tonic)', 'definition' => 'Core: 3.'],
            ],
        ]);

        $response = $this->getJson('/api/pages/glossary');
        $response->assertStatus(200)
            ->assertJsonStructure(['data' => ['id','title','slug','sections']]);
        $this->assertEquals('Glossary', $response->json('data.title'));
        $this->assertCount(1, $response->json('data.sections'));
    }
}
