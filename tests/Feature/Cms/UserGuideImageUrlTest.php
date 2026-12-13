<?php

namespace Tests\Feature\Cms;

use App\Models\Cms\UserGuide;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * GET /api/cms/user-guide must return each Harmonic Builder image src as a
 * working URL: a src already stored as a full URL (new uploads) unchanged,
 * and an old-style relative path under storage/.
 */
class UserGuideImageUrlTest extends TestCase
{
    use RefreshDatabase;

    public function test_image_src_is_returned_as_a_working_url(): void
    {
        $fullUrl = 'https://api.numonix.app/uploads/cms/user-guide/abc123.png';
        $relative = 'cms/user-guide/sample1.png';

        $tab = UserGuide::create([
            'tab' => 'harmonic_builder',
            'heading' => 'Harmonic Builder',
            'intro_text' => 'Intro',
        ]);
        $section = $tab->sections()->create(['heading' => 'Getting Started']);
        $section->items()->create([
            'title' => 'Tile',
            'body' => 'Body',
            'images' => [['src' => $fullUrl], ['src' => $relative]],
            'keys' => [],
        ]);

        $response = $this->getJson('/api/cms/user-guide');

        $response->assertOk();
        $images = collect($response->json('data.tabs'))
            ->firstWhere('tab', 'harmonic_builder')['tiles'][0]['images'];

        $this->assertSame($fullUrl, $images[0]['src']);
        $this->assertSame(asset('storage/' . $relative), $images[1]['src']);
    }
}
