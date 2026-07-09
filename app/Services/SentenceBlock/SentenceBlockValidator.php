<?php

namespace App\Services\SentenceBlock;

use InvalidArgumentException;

class SentenceBlockValidator
{
    public function validate(array $block): void
    {
        if (($block['type'] ?? null) !== 'sentence_block') {
            throw new InvalidArgumentException('Sentence block type must be sentence_block.');
        }

        // Reject obsolete properties
        if (array_key_exists('colour_notes', $block)) {
            throw new InvalidArgumentException('Obsolete property colour_notes must not be present.');
        }
        if (array_key_exists('playback', $block)) {
            throw new InvalidArgumentException('Obsolete property playback must not be present.');
        }

        $beats = $block['beats'] ?? [];
        if (!is_array($beats) || count($beats) === 0) {
            throw new InvalidArgumentException('Sentence block requires at least one beat.');
        }

        foreach ($block['rows'] ?? [] as $rowIndex => $row) {
            $mode = $row['mode'] ?? 'cells';
            if ($mode === 'held') {
                $this->validateHeldRow($row, $rowIndex, count($beats));
                continue;
            }

            $this->validateCellsRow($row, $rowIndex, $beats);
        }
    }

    private function validateCellsRow(array $row, int $rowIndex, array $beats): void
    {
        $beatCount = count($beats);
        $occupiedBeats = [];
        $validTypes = ['normal', 'empty', 'pair_v_a', 'pair_v_b'];

        foreach ($row['cells'] ?? [] as $cellIndex => $cell) {
            // Validate mandatory type
            $type = $cell['type'] ?? null;
            if ($type === null || !in_array($type, $validTypes, true)) {
                throw new InvalidArgumentException("Row {$rowIndex} cell {$cellIndex} requires a valid type (normal, empty, pair_v_a, pair_v_b).");
            }

            $beat = (int) ($cell['beat'] ?? 0);
            if ($beat < 1 || $beat > $beatCount) {
                throw new InvalidArgumentException("Row {$rowIndex} cell {$cellIndex} references an invalid beat.");
            }
            if (isset($occupiedBeats[$beat])) {
                throw new InvalidArgumentException("Row {$rowIndex} has duplicate cells for beat {$beat}.");
            }
            $occupiedBeats[$beat] = true;

            $functions = $cell['functions'] ?? [];
            if (count($functions) > 2) {
                throw new InvalidArgumentException('A sentence cell may contain at most two functions.');
            }

            // Pair types must have exactly 2 functions
            if (in_array($type, ['pair_v_a', 'pair_v_b'], true) && count($functions) !== 2) {
                throw new InvalidArgumentException("Row {$rowIndex} cell {$cellIndex} of type {$type} requires exactly 2 functions.");
            }

            if (count($functions) === 2) {
                $roles = array_values(array_filter(array_column($functions, 'reframe_role')));
                sort($roles);
                if ($roles !== ['new', 'old']) {
                    throw new InvalidArgumentException('Reframe cells require old and new function roles.');
                }
                if (empty($cell['reframe']['variant'])) {
                    throw new InvalidArgumentException('Reframe cells require a variant.');
                }
            }

            foreach ($functions as $function) {
                $leading = array_filter($function['notes'] ?? [], fn ($note) => !empty($note['leading']));
                if (count($leading) !== 1 && count($function['notes'] ?? []) > 0) {
                    throw new InvalidArgumentException('Each function with notes requires exactly one leading note.');
                }
            }
        }
    }

    private function validateHeldRow(array $row, int $rowIndex, int $beatCount): void
    {
        $lastTo = -1;
        foreach ($row['segments'] ?? [] as $segmentIndex => $segment) {
            $from = (int) ($segment['beat_from'] ?? -1);
            $to = (int) ($segment['beat_to'] ?? -1);
            if ($from < 0 || $to < $from || $to >= $beatCount) {
                throw new InvalidArgumentException("Held row {$rowIndex} segment {$segmentIndex} has an invalid beat span.");
            }
            if ($from <= $lastTo) {
                throw new InvalidArgumentException("Held row {$rowIndex} has overlapping segments.");
            }
            $lastTo = $to;
        }
    }
}
