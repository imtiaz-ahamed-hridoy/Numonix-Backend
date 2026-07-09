<?php

namespace App\Services\SentenceBlock;

use App\Enums\SentenceFunctionWorld;
use InvalidArgumentException;

class SentenceBlockMapper
{
    public function toCanonical(array $data, int|string|null $id = null): array
    {
        if (($data['type'] ?? null) !== 'sentence_block') {
            throw new InvalidArgumentException('Sentence visual payload must be canonical type sentence_block.');
        }

        if (!isset($data['beats'], $data['rows']) || !is_array($data['beats']) || !is_array($data['rows'])) {
            throw new InvalidArgumentException('Sentence block requires canonical beats and rows arrays.');
        }

        return [
            'type' => 'sentence_block',
            'id' => (string) ($data['id'] ?? ($id ? "sb_{$id}" : '')),
            'label' => $data['label'] ?? null,
            'beats' => array_values(array_map(fn (array $beat) => $this->beat($beat), $data['beats'])),
            'tap_to_play' => (bool) ($data['tap_to_play'] ?? false),
            'show_root_toggle' => (bool) ($data['show_root_toggle'] ?? false),
            'show_reframe_labels' => (bool) ($data['show_reframe_labels'] ?? true),
            'colour_notes' => (bool) ($data['colour_notes'] ?? false),
            'rows' => array_values(array_map(fn (array $row) => $this->row($row), $data['rows'])),
            'playback' => [
                'beat_duration_ms' => 500,
                'loop' => false,
                'row_order' => 'sequential',
                'auto_scroll' => true,
                'highlight_reframe_as_unit' => true,
            ],
        ];
    }

    private function beat(array $beat): array
    {
        $payload = [
            'label' => (string) ($beat['label'] ?? ''),
            'strong' => (bool) ($beat['strong'] ?? false),
        ];

        $span = (int) ($beat['span'] ?? 1);
        if ($span > 1) {
            $payload['span'] = $span;
        }

        return $payload;
    }

    private function row(array $row): array
    {
        if (($row['mode'] ?? 'cells') === 'held') {
            return [
                'mode' => 'held',
                ...(!empty($row['label']) ? ['label' => (string) $row['label']] : []),
                'segments' => array_values(array_map(fn (array $segment) => $this->segment($segment), $row['segments'] ?? [])),
            ];
        }

        return [
            'mode' => 'cells',
            ...(!empty($row['label']) ? ['label' => (string) $row['label']] : []),
            'cells' => array_values(array_map(fn (array $cell) => $this->cell($cell), $row['cells'] ?? [])),
        ];
    }

    private function cell(array $cell): array
    {
        $functions = array_values(array_map(fn (array $function) => $this->function($function), $cell['functions'] ?? []));
        $payload = [
            'beat' => (int) ($cell['beat'] ?? 1),
            'functions' => $functions,
        ];

        if (count($functions) === 2) {
            $payload['reframe'] = [
                'variant' => $cell['reframe']['variant'] ?? 'A',
                'roots' => [
                    'old' => $cell['reframe']['roots']['old'] ?? ['degree' => null, 'pitch' => null],
                    'new' => $cell['reframe']['roots']['new'] ?? ['degree' => null, 'pitch' => null],
                ],
            ];
        }

        return $payload;
    }

    private function segment(array $segment): array
    {
        return [
            'world' => SentenceFunctionWorld::normalize($segment['world'] ?? null),
            'notes' => $this->notes($segment['notes'] ?? [], $segment['world'] ?? null),
            'beat_from' => (int) ($segment['beat_from'] ?? 0),
            'beat_to' => (int) ($segment['beat_to'] ?? 0),
            'weight' => (float) ($segment['weight'] ?? 1),
            ...(!empty($segment['root']) ? ['root' => $segment['root']] : []),
        ];
    }

    private function function(array $function): array
    {
        $world = SentenceFunctionWorld::normalize($function['world'] ?? null);
        $payload = [
            'world' => $world,
            'notes' => $this->notes($function['notes'] ?? [], $world),
        ];

        if (isset($function['reframe_role'])) {
            $payload['reframe_role'] = $function['reframe_role'];
        }

        return $payload;
    }

    private function notes(array|string|null $notes, ?string $world = null): array
    {
        if (is_string($notes)) {
            $notes = preg_split('/\s+/', trim($notes)) ?: [];
        }

        return array_values(array_map(function ($note) use ($world) {
            if (is_array($note)) {
                return [
                    'number' => (string) ($note['number'] ?? ''),
                    'leading' => (bool) ($note['leading'] ?? false),
                    'octave' => (int) ($note['octave'] ?? 0),
                ];
            }

            $number = (string) $note;
            $leading = SentenceFunctionWorld::leadingNoteFor($world);

            return [
                'number' => $number,
                'leading' => $number !== '' && $leading !== '' && rtrim($number, '#b') === $leading,
                'octave' => 0,
            ];
        }, array_filter($notes ?? [], fn ($note) => $note !== '' && $note !== null)));
    }
}
