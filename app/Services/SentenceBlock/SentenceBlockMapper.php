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
            'label' => $data['label'] ?? null,
            'beats' => array_values(array_map(fn (array $beat) => $this->beat($beat), $data['beats'])),
            'tap_to_play' => (bool) ($data['tap_to_play'] ?? false),
            'show_root_toggle' => (bool) ($data['show_root_toggle'] ?? false),
            'show_reframe_labels' => (bool) ($data['show_reframe_labels'] ?? true),
            'rows' => array_values(array_map(fn (array $row) => $this->row($row), $data['rows'])),
        ];
    }

    private function beat(array $beat): array
    {
        return [
            'label' => (string) ($beat['label'] ?? ''),
            'strong' => (bool) ($beat['strong'] ?? false),
        ];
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

        $type = $cell['type'] ?? null;
        if ($type === null || !in_array($type, ['normal', 'empty', 'pair_v_a', 'pair_v_b'], true)) {
            // Infer type from functions count and reframe variant for backward compatibility
            $type = match (count($functions)) {
                2 => ($cell['reframe']['variant'] ?? 'B') === 'A' ? 'pair_v_a' : 'pair_v_b',
                0 => 'empty',
                default => 'normal',
            };
        }

        $payload = [
            'type' => $type,
            'beat' => (int) ($cell['beat'] ?? 1),
            'functions' => $functions,
        ];

        if (count($functions) === 2) {
            $payload['reframe'] = [
                'variant' => $cell['reframe']['variant'] ?? ($type === 'pair_v_a' ? 'A' : 'B'),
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
            'notes' => $this->notes($segment['notes'] ?? []),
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
            'notes' => $this->notes($function['notes'] ?? []),
        ];

        if (isset($function['reframe_role'])) {
            $payload['reframe_role'] = $function['reframe_role'];
        }

        if (isset($function['highlighted_notes'])) {
            $payload['highlighted_notes'] = $function['highlighted_notes'];
        }

        return $payload;
    }

    private function notes(array|string|null $notes): array
    {
        if (is_string($notes)) {
            $notes = preg_split('/\s+/', trim($notes)) ?: [];
        }

        return array_values(array_map(function ($note) {
            if (is_array($note)) {
                return [
                    'number' => (string) ($note['number'] ?? ''),
                ];
            }

            return [
                'number' => (string) $note,
            ];
        }, array_filter($notes ?? [], fn ($note) => $note !== '' && $note !== null)));
    }
}
