<?php

namespace Tests\Feature\Learning;

use App\Models\GuestDevice;
use App\Models\Learning;
use App\Models\LearningPage;
use App\Models\LearningPageElement;
use App\Services\GuestFingerprintService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Comprehensive end-to-end test for the Sentence Visual (Beat Grid) API.
 *
 * Verifies that mode, title, and description are correctly returned
 * at the element root level, and that no rows[].mode exists.
 */
class SentenceVisualApiTest extends TestCase
{
    use RefreshDatabase;

    private GuestFingerprintService $fingerprintService;
    private Learning $learning;
    private LearningPage $page;
    private LearningPageElement $element;

    // Guest fixtures
    private string $guestDeviceId;
    private string $guestToken;
    private string $guestFingerprint;
    private array $guestHeaders;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fingerprintService = app(GuestFingerprintService::class);

        // ── Create a learning ──────────────────────────────────────
        $this->learning = Learning::create([
            'category'    => 'lesson',
            'title'       => 'Test Sentence Visual',
            'slug'        => 'test-sentence-visual-'.uniqid(),
            'status'      => 'active',
            'is_published'=> true,
        ]);

        // ── Create a page ──────────────────────────────────────────
        $this->page = LearningPage::create([
            'learning_id' => $this->learning->id,
            'page_number' => 1,
            'title'       => 'Test Page',
        ]);

        // ── Create a reusable guest device ─────────────────────────
        $this->guestDeviceId    = 'test_sv_device_'.uniqid();
        $this->guestToken       = 'test_sv_token_'.uniqid();
        $this->guestFingerprint = $this->fingerprintService->compute($this->guestDeviceId, $this->guestToken);

        GuestDevice::create([
            'device_id'         => $this->guestDeviceId,
            'token'             => $this->guestToken,
            'guest_fingerprint' => $this->guestFingerprint,
        ]);

        $this->guestHeaders = [
            'X-Guest-Device-Id'   => $this->guestDeviceId,
            'X-Guest-Token'       => $this->guestToken,
            'X-Guest-Fingerprint' => $this->guestFingerprint,
        ];
    }

    /**
     * Create a sentence_visual element with the given data.
     */
    private function createSentenceVisual(array $overrides = []): LearningPageElement
    {
        $defaultData = [
            'type' => 'sentence_block',
            'label' => 'Visual Title',
            'title' => 'Example Title',
            'description' => 'Example Description',
            'mode' => 'cells',
            'beats' => [
                ['label' => '1', 'strong' => false],
                ['label' => '2', 'strong' => false],
                ['label' => '3', 'strong' => false],
                ['label' => '4', 'strong' => false],
            ],
            'tap_to_play' => false,
            'show_root_toggle' => false,
            'show_reframe_labels' => true,
            'rows' => [
                [
                    'cells' => [
                        ['beat' => 1, 'type' => 'normal', 'functions' => [['world' => 'T', 'notes' => []]]],
                        ['beat' => 2, 'type' => 'normal', 'functions' => [['world' => 'S', 'notes' => []]]],
                        ['beat' => 3, 'type' => 'normal', 'functions' => [['world' => 'D', 'notes' => []]]],
                        ['beat' => 4, 'type' => 'normal', 'functions' => [['world' => 'T', 'notes' => []]]],
                    ],
                ],
            ],
        ];

        $data = array_replace_recursive($defaultData, $overrides);

        // Remove 'mode' from rows if we set it at top level (clean test data)
        if (isset($overrides['mode'])) {
            foreach ($data['rows'] as &$row) {
                unset($row['mode']);
            }
        }

        return LearningPageElement::create([
            'learning_page_id' => $this->page->id,
            'type'             => 'sentence_visual',
            'data'             => $data,
        ]);
    }

    /** @test */
    public function cells_mode_returns_mode_title_description_at_root(): void
    {
        $this->createSentenceVisual([
            'mode' => 'cells',
            'title' => 'My Cells Title',
            'description' => 'My Cells Description',
        ]);

        $response = $this->withHeaders($this->guestHeaders)
            ->getJson("/api/learnings/show/{$this->learning->id}");

        $response->assertStatus(200);

        $element = $response->json('data.learning.pages.0.elements.0');

        // Assert mode/title/description are at the element root level
        $this->assertArrayHasKey('mode', $element, 'mode must be at element root');
        $this->assertSame('cells', $element['mode'], 'mode should be cells');

        $this->assertArrayHasKey('title', $element, 'title must be at element root');
        $this->assertSame('My Cells Title', $element['title'], 'title should match');

        $this->assertArrayHasKey('description', $element, 'description must be at element root');
        $this->assertSame('My Cells Description', $element['description'], 'description should match');

        // Assert no rows[].mode exists
        $rows = $element['data']['rows'] ?? [];
        foreach ($rows as $rowIndex => $row) {
            $this->assertArrayNotHasKey(
                'mode', $row,
                "rows[{$rowIndex}] must NOT have a mode field"
            );
        }
    }

    /** @test */
    public function held_mode_returns_mode_title_description_at_root(): void
    {
        $this->createSentenceVisual([
            'type' => 'sentence_block',
            'label' => 'Held Example',
            'mode' => 'held',
            'title' => 'My Held Title',
            'description' => 'My Held Description',
            'beats' => [
                ['label' => '1', 'strong' => false],
                ['label' => '2', 'strong' => false],
                ['label' => '3', 'strong' => false],
            ],
            'rows' => [
                [
                    'segments' => [
                        ['world' => 'T', 'notes' => [], 'beat_from' => 0, 'beat_to' => 1, 'weight' => 2],
                        ['world' => 'S', 'notes' => [], 'beat_from' => 2, 'beat_to' => 2, 'weight' => 1],
                    ],
                ],
            ],
        ]);

        $response = $this->withHeaders($this->guestHeaders)
            ->getJson("/api/learnings/show/{$this->learning->id}");

        $response->assertStatus(200);

        $element = $response->json('data.learning.pages.0.elements.0');

        // Assert mode/title/description at root level
        $this->assertArrayHasKey('mode', $element, 'mode must be at element root');
        $this->assertSame('held', $element['mode'], 'mode should be held');

        $this->assertArrayHasKey('title', $element, 'title must be at element root');
        $this->assertSame('My Held Title', $element['title']);

        $this->assertArrayHasKey('description', $element, 'description must be at element root');
        $this->assertSame('My Held Description', $element['description']);

        // Assert no rows[].mode
        $rows = $element['data']['rows'] ?? [];
        foreach ($rows as $rowIndex => $row) {
            $this->assertArrayNotHasKey(
                'mode', $row,
                "rows[{$rowIndex}] must NOT have a mode field"
            );
        }

        // Assert segments exist for held mode
        $this->assertArrayHasKey('segments', $rows[0], 'held row should have segments');
        $this->assertCount(2, $rows[0]['segments']);
    }

    /** @test */
    public function legacy_data_with_rows_mode_is_backward_compatible(): void
    {
        // Simulate legacy data that was saved BEFORE the refactor:
        // mode is inside rows[0].mode instead of at the root level,
        // and description is stored as example_description
        $legacyData = [
            'type' => 'sentence_block',
            'label' => 'Legacy Label',
            'title' => 'Legacy Title',
            'example_description' => 'Legacy Description',
            'beats' => [
                ['label' => '1', 'strong' => false],
                ['label' => '2', 'strong' => false],
            ],
            'tap_to_play' => false,
            'show_root_toggle' => false,
            'show_reframe_labels' => true,
            'rows' => [
                [
                    'mode' => 'held',  // Legacy: mode inside row
                    'segments' => [
                        ['world' => 'T', 'notes' => [], 'beat_from' => 0, 'beat_to' => 1, 'weight' => 2],
                    ],
                ],
            ],
        ];

        $element = LearningPageElement::create([
            'learning_page_id' => $this->page->id,
            'type'             => 'sentence_visual',
            'data'             => $legacyData,
        ]);

        $response = $this->withHeaders($this->guestHeaders)
            ->getJson("/api/learnings/show/{$this->learning->id}");

        $response->assertStatus(200);

        $responseElement = $response->json('data.learning.pages.0.elements.0');

        // Legacy mode should be inferred from rows[0].mode
        $this->assertArrayHasKey('mode', $responseElement, 'mode should be present for legacy data');
        $this->assertSame('held', $responseElement['mode'], 'legacy mode should be inferred');

        // Legacy description should be backfilled from example_description
        $this->assertArrayHasKey('description', $responseElement, 'description should be present for legacy data');
        $this->assertSame('Legacy Description', $responseElement['description'], 'legacy description should be backfilled');

        // No rows[].mode should remain
        $rows = $responseElement['data']['rows'] ?? [];
        foreach ($rows as $rowIndex => $row) {
            $this->assertArrayNotHasKey(
                'mode', $row,
                "legacy rows[{$rowIndex}] must NOT have a mode field anymore"
            );
        }
    }

    /** @test */
    public function optional_fields_are_omitted_when_null(): void
    {
        // Create data with NO mode, title, or description
        $minimalData = [
            'type' => 'sentence_block',
            'label' => 'Minimal',
            'beats' => [
                ['label' => '1', 'strong' => false],
            ],
            'tap_to_play' => false,
            'show_root_toggle' => false,
            'show_reframe_labels' => true,
            'rows' => [
                [
                    'cells' => [
                        ['beat' => 1, 'type' => 'normal', 'functions' => [['world' => 'T', 'notes' => []]]],
                    ],
                ],
            ],
        ];

        LearningPageElement::create([
            'learning_page_id' => $this->page->id,
            'type'             => 'sentence_visual',
            'data'             => $minimalData,
        ]);

        $response = $this->withHeaders($this->guestHeaders)
            ->getJson("/api/learnings/show/{$this->learning->id}");

        $response->assertStatus(200);

        $element = $response->json('data.learning.pages.0.elements.0');

        // When mode/title/description are not in the data, they should NOT appear at root
        $this->assertArrayNotHasKey('mode', $element, 'mode should not be present when null');
        $this->assertArrayNotHasKey('title', $element, 'title should not be present when null');
        $this->assertArrayNotHasKey('description', $element, 'description should not be present when null');
    }

    /** @test */
    public function mode_is_never_inside_rows_in_response(): void
    {
        // Test with explicit mode in rows to ensure it's stripped
        $dataWithRowMode = [
            'type' => 'sentence_block',
            'label' => 'Row Mode Test',
            'mode' => 'cells',
            'title' => 'Row Mode Title',
            'description' => 'Row Mode Desc',
            'beats' => [
                ['label' => '1', 'strong' => false],
                ['label' => '2', 'strong' => false],
            ],
            'tap_to_play' => false,
            'show_root_toggle' => false,
            'show_reframe_labels' => true,
            'rows' => [
                [
                    'mode' => 'cells',  // Should be stripped by mapper
                    'cells' => [
                        ['beat' => 1, 'type' => 'normal', 'functions' => [['world' => 'T', 'notes' => []]]],
                        ['beat' => 2, 'type' => 'empty', 'functions' => []],
                    ],
                ],
            ],
        ];

        LearningPageElement::create([
            'learning_page_id' => $this->page->id,
            'type'             => 'sentence_visual',
            'data'             => $dataWithRowMode,
        ]);

        $response = $this->withHeaders($this->guestHeaders)
            ->getJson("/api/learnings/show/{$this->learning->id}");

        $response->assertStatus(200);

        $element = $response->json('data.learning.pages.0.elements.0');

        // Root-level mode should be present
        $this->assertArrayHasKey('mode', $element);
        $this->assertSame('cells', $element['mode']);

        // No rows should have mode
        $rows = $element['data']['rows'] ?? [];
        foreach ($rows as $rowIndex => $row) {
            $this->assertArrayNotHasKey(
                'mode', $row,
                "rows[{$rowIndex}] must NOT have a mode field in API response"
            );
        }
    }
}
