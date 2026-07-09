<?php

namespace Tests\Unit\SentenceBlock;

use App\Services\SentenceBlock\SentenceBlockService;
use InvalidArgumentException;
use Tests\TestCase;

class SentenceBlockServiceTest extends TestCase
{
    public function test_it_accepts_canonical_reframe_cells(): void
    {
        $block = app(SentenceBlockService::class)->format([
            'type' => 'sentence_block',
            'id' => 'sb_017',
            'label' => 'T reframed as D',
            'beats' => [
                ['label' => '1', 'strong' => true],
                ['label' => '2'],
                ['label' => '3', 'span' => 2],
            ],
            'tap_to_play' => true,
            'show_root_toggle' => true,
            'show_reframe_labels' => true,
            'colour_notes' => false,
            'rows' => [[
                'mode' => 'cells',
                'cells' => [[
                    'beat' => 3,
                    'functions' => [
                        ['world' => 'T#', 'reframe_role' => 'old', 'notes' => [['number' => '3#', 'leading' => true]]],
                        ['world' => 'D', 'reframe_role' => 'new', 'notes' => [['number' => '2', 'leading' => true]]],
                    ],
                    'reframe' => [
                        'variant' => 'A',
                        'roots' => [
                            'old' => ['degree' => '1', 'pitch' => 'A#'],
                            'new' => ['degree' => '1', 'pitch' => 'D'],
                        ],
                    ],
                ]],
            ]],
        ]);

        $this->assertSame('sentence_block', $block['type']);
        $this->assertSame('A', $block['rows'][0]['cells'][0]['reframe']['variant']);
        $this->assertSame(500, $block['playback']['beat_duration_ms']);
        $this->assertFalse($block['playback']['loop']);
    }

    public function test_it_accepts_variant_b_paired_mini_cells(): void
    {
        $block = app(SentenceBlockService::class)->format([
            'type' => 'sentence_block',
            'label' => 'Variant B paired mini-cells',
            'beats' => [
                ['label' => '1', 'strong' => true, 'span' => 2],
                ['label' => '2'],
                ['label' => '3'],
            ],
            'tap_to_play' => true,
            'show_root_toggle' => false,
            'show_reframe_labels' => true,
            'colour_notes' => false,
            'rows' => [[
                'mode' => 'cells',
                'cells' => [[
                    'beat' => 1,
                    'functions' => [
                        ['world' => 'T#', 'reframe_role' => 'old', 'notes' => [['number' => '3#', 'leading' => true]]],
                        ['world' => 'D', 'reframe_role' => 'new', 'notes' => [['number' => '2', 'leading' => true]]],
                    ],
                    'reframe' => [
                        'variant' => 'B',
                        'roots' => [
                            'old' => ['degree' => '1', 'pitch' => 'A#'],
                            'new' => ['degree' => '1', 'pitch' => 'D'],
                        ],
                    ],
                ]],
            ]],
        ]);

        $this->assertSame('B', $block['rows'][0]['cells'][0]['reframe']['variant']);
        $this->assertSame('old', $block['rows'][0]['cells'][0]['functions'][0]['reframe_role']);
        $this->assertSame('new', $block['rows'][0]['cells'][0]['functions'][1]['reframe_role']);
    }

    public function test_it_accepts_held_mode_full_controls_from_client_visual(): void
    {
        $block = app(SentenceBlockService::class)->format([
            'type' => 'sentence_block',
            'id' => 'sb_held_full_controls',
            'label' => 'Held chord with full controls',
            'beats' => [
                ['label' => '1', 'strong' => true],
                ['label' => '2'],
                ['label' => '3'],
                ['label' => '4'],
                ['label' => '5'],
                ['label' => '6'],
                ['label' => '7'],
                ['label' => '8'],
                ['label' => '1', 'strong' => true],
            ],
            'tap_to_play' => true,
            'show_root_toggle' => true,
            'show_reframe_labels' => true,
            'colour_notes' => false,
            'rows' => [[
                'mode' => 'held',
                'segments' => [
                    ['world' => 'T#', 'beat_from' => 0, 'beat_to' => 3, 'weight' => 4, 'notes' => '1 3# 5', 'root' => ['degree' => '1', 'pitch' => 'A#']],
                    ['world' => 'S#', 'beat_from' => 4, 'beat_to' => 5, 'weight' => 2, 'notes' => '4 6 1', 'root' => ['degree' => '1', 'pitch' => 'E']],
                    ['world' => 'D', 'beat_from' => 6, 'beat_to' => 7, 'weight' => 2, 'notes' => '7 2 4', 'root' => ['degree' => '1', 'pitch' => 'D']],
                    ['world' => 'T#', 'beat_from' => 8, 'beat_to' => 8, 'weight' => 1, 'notes' => '1 3# 5', 'root' => ['degree' => '1', 'pitch' => 'A#']],
                ],
            ]],
        ]);

        $this->assertSame('held', $block['rows'][0]['mode']);
        $this->assertTrue($block['tap_to_play']);
        $this->assertTrue($block['show_root_toggle']);
        $this->assertCount(4, $block['rows'][0]['segments']);
        $this->assertSame('S#', $block['rows'][0]['segments'][1]['world']);
    }

    public function test_it_rejects_non_canonical_payloads(): void
    {
        $this->expectException(InvalidArgumentException::class);

        app(SentenceBlockService::class)->format([
            'title' => 'Old payload',
            'rows' => [['beats' => [['type' => 'chord']]]],
        ]);
    }
}
