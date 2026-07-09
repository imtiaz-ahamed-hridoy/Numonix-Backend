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

            $this->validateCellsRow($row, $rowIndex, count($beats));
        }
    }

    private function validateCellsRow(array $row, int $rowIndex, int $beatCount): void
    {
        foreach ($row['cells'] ?? [] as $cellIndex => $cell) {
            $beat = (int) ($cell['beat'] ?? 0);
            if ($beat < 1 || $beat > $beatCount) {
                throw new InvalidArgumentException("Row {$rowIndex} cell {$cellIndex} references an invalid beat.");
            }

            $functions = $cell['functions'] ?? [];
            if (count($functions) > 2) {
                throw new InvalidArgumentException('A sentence cell may contain at most two functions.');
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
