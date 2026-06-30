<?php

namespace App\Services;

class LearningElementFormatter
{
    /**
     * Format a learning element's data payload based on its type.
     *
     * @param string $type The element type
     * @param mixed $data The raw JSON data of the element
     * @param iterable|null $checklistProgressMap Any user progress associated with checklist elements
     * @param int $elementId The ID of the element (needed for checklist progress)
     * @return array The formatted data array
     */
    public static function format(string $type, $data, $checklistProgressMap = [], int $elementId = 0): array
    {
        $data = is_array($data) ? $data : (array) ($data ?? []);

        return match ($type) {
            'checklist' => self::formatChecklist($data, $elementId, $checklistProgressMap),
            'table' => self::formatTable($data),
            'sentence_visual' => self::formatSentenceVisual($data),
            'what_fnh_reveals' => self::formatWhatFnhReveals($data),
            'template_form_table' => self::formatTemplateFormTable($data),
            'defining_behaviours_card' => self::formatDefiningBehavioursCard($data),
            'movement_quality_table' => self::formatMovementQualityTable($data),
            'centre_character_table' => self::formatCentreCharacterTable($data),
            'functional_flow' => self::formatFunctionalFlow($data),
            'section_heading' => self::formatSectionHeading($data),
            'exploring_section' => self::formatExploringSection($data),
            'centre_identity_card' => self::formatCentreIdentityCard($data),
            'form_identity_card' => self::formatFormIdentityCard($data),
            default => $data,
        };
    }

    private static function formatChecklist(array $data, int $elementId, $checklistProgressMap): array
    {
        if (isset($data['items'])) {
            $progress = $checklistProgressMap[$elementId] ?? null;
            $checkedIndexes = $progress
                ? array_map('intval', $progress->checked_items ?? [])
                : [];

            $data['items'] = collect($data['items'])->map(function ($item, $index) use ($checkedIndexes) {
                if (is_array($item)) {
                    $item['checked'] = in_array((int) $index, $checkedIndexes, true);
                }
                return $item;
            })->all();

            $totalItems = count($data['items']);
            $checkedCount = count($checkedIndexes);
            $data['completed_count'] = $checkedCount;
            $data['total_count'] = $totalItems;

            unset($data['footer']);
        }
        return $data;
    }

    private static function formatTable(array $data): array
    {
        if (isset($data['rows'])) {
            $normalizedRows = collect($data['rows'])->map(function ($row) {
                if (!is_array($row)) return [self::normalizeTableCell($row)];
                return collect($row)->map(fn ($cell) => self::normalizeTableCell($cell))->all();
            })->all();

            $numCols = !empty($normalizedRows[0]) ? count($normalizedRows[0]) : 0;
            $numRows = count($normalizedRows);
            $rowColors = $data['row_colors'] ?? [];
            $colColors = $data['col_colors'] ?? [];

            $rows = [];
            for ($r = 0; $r < $numRows; $r++) {
                $columns = [];
                for ($c = 0; $c < $numCols; $c++) {
                    $cell = $normalizedRows[$r][$c] ?? self::normalizeTableCell('');
                    $cell['column'] = $c + 1;
                    
                    // Apply column color if cell doesn't have its own color AND row doesn't have a color
                    if (empty($cell['bg_color']) && empty($rowColors[$r]) && !empty($colColors[$c])) {
                        $cell['bg_color'] = $colColors[$c];
                    }
                    
                    $columns[] = $cell;
                }
                
                $rowPayload = [
                    'row'     => $r + 1,
                ];
                
                // Apply row color
                if (!empty($rowColors[$r])) {
                    $rowPayload['bg_color'] = $rowColors[$r];
                }
                
                $rowPayload['columns'] = $columns;
                $rows[] = $rowPayload;
            }

            $data['rows']          = $rows;
            $data['total_rows']    = $numRows;
            $data['total_columns'] = $numCols;
            
            unset($data['row_colors'], $data['col_colors']);
        }
        return $data;
    }

    private static function formatSentenceVisual(array $data): array
    {
        $funcColors = ['T' => '#2457E6', 'S' => '#16A34A', 'D' => '#DC2626'];

        $normalizeChord = function ($beat) use ($funcColors) {
            $func = $beat['function'] ?? 'T';

            // Normalize highlighted_notes: handle new admin dashboard string inputs and legacy object formats
            $rawHi = $beat['highlighted_notes'] ?? [];
            $highlightedNotes = [];
            $hiNoteString = null;

            if (is_string($rawHi)) {
                // New admin panel saves a comma-separated string (e.g., "3#, 5" or "(46#1)")
                $hiNoteString = $rawHi;
                $highlightedNotes = array_values(array_filter(array_map('trim', explode(',', $rawHi))));
            } elseif (is_array($rawHi) && count($rawHi) > 0) {
                // Legacy: stored as array of objects [{index, color}] or integers
                foreach ($rawHi as $hi) {
                    if (is_array($hi) && isset($hi['index'])) {
                        $highlightedNotes[] = [
                            'index' => (int) $hi['index'],
                            'color' => $hi['color'] ?? '#DC2626',
                        ];
                    } elseif (is_int($hi) || is_numeric($hi)) {
                        $highlightedNotes[] = [
                            'index' => (int) $hi,
                            'color' => '#DC2626',
                        ];
                    } elseif (is_string($hi)) {
                        $highlightedNotes[] = trim($hi);
                    }
                }
            }

            // Extract notes (handle both array and string inputs from new admin panel)
            $notes = $beat['notes'] ?? [];
            if (is_string($notes)) {
                $notes = trim($notes) !== '' ? array_values(array_filter(array_map('trim', explode(' ', $notes)))) : [];
            } elseif (!is_array($notes)) {
                $notes = [];
            }

            $normalized = [
                'function'          => $func,
                'superscript'       => $beat['superscript'] ?? null,
                'notes'             => $notes,
                'highlighted_notes' => $highlightedNotes,
                'bottom_bar_color'  => $beat['bottom_bar_color'] ?? $beat['bar_color'] ?? ($funcColors[$func] ?? '#2457E6'),
                'annotation'        => $beat['annotation'] ?? $beat['top_annotation'] ?? null,
            ];

            // New admin panel variant fields
            if ($hiNoteString !== null) {
                $normalized['hi_note'] = $hiNoteString;
            } elseif (isset($beat['hi_note']) && $beat['hi_note'] !== '') {
                $normalized['hi_note'] = $beat['hi_note'];
            }
            if (!empty($beat['fnc_color'])) {
                $normalized['fnc_color'] = $beat['fnc_color'];
            }
            if (!empty($beat['sup_color'])) {
                $normalized['sup_color'] = $beat['sup_color'];
            }
            if (!empty($beat['hi_note_color'])) {
                $normalized['hi_note_color'] = $beat['hi_note_color'];
            }
            if (!empty($beat['tint_color'])) {
                $normalized['tint_color'] = $beat['tint_color'];
            } elseif (!empty($beat['bg_color'])) {
                $normalized['tint_color'] = $beat['bg_color'];
            }
            
            // Bottom annotation / Root label
            if (isset($beat['root_label']) && $beat['root_label'] !== '') {
                $normalized['root_label'] = $beat['root_label'];
            } elseif (isset($beat['root_annotation']) && $beat['root_annotation'] !== '') {
                $normalized['root_label'] = $beat['root_annotation'];
            }

            $span = (int) ($beat['span'] ?? 1);
            if ($span > 1) {
                $normalized['span'] = $span;
            }

            return $normalized;
        };

        if (isset($data['rows']) && is_array($data['rows'])) {
            $formattedRows = [];
            foreach ($data['rows'] as $row) {
                $grouped = [];
                $beatNum = 1;
                $rawBeats = is_array($row['beats'] ?? null) ? array_values($row['beats']) : [];
                foreach ($rawBeats as $current) {
                    $currentType = $current['type'] ?? 'chord';
                    $span = (int) ($current['span'] ?? 1);
                    $currentBeat = $beatNum;
                    $endBeat = $currentBeat + $span - 1;
                    $beatLabel = $span > 1 ? "{$currentBeat}-{$endBeat}" : "{$currentBeat}";
                    
                    $beatNum += $span;

                    if ($currentType === 'pair') {
                        $entry = [
                            'beat'       => $currentBeat,
                            'end_beat'   => $endBeat,
                            'beat_label' => $beatLabel,
                            'type'       => 'pair',
                            'left'       => $normalizeChord($current['left'] ?? []),
                            'right'      => $normalizeChord($current['right'] ?? []),
                        ];
                        if ($span > 1) {
                            $entry['span'] = $span;
                        }
                        if (!empty($current['annotation'])) {
                            $entry['annotation'] = $current['annotation'];
                        }
                        $grouped[] = $entry;
                        continue;
                    }

                    if ($currentType === 'chord') {
                        $normalized = array_merge(
                            [
                                'beat'       => $currentBeat,
                                'end_beat'   => $endBeat,
                                'beat_label' => $beatLabel,
                                'type'       => 'chord'
                            ],
                            $normalizeChord($current)
                        );
                        if ($span > 1) {
                            $normalized['span'] = $span;
                        }
                        $grouped[] = $normalized;
                        continue;
                    }

                    if ($currentType === 'empty') {
                        $entry = [
                            'beat'       => $currentBeat,
                            'end_beat'   => $endBeat,
                            'beat_label' => $beatLabel,
                            'type'       => 'empty',
                        ];
                        if ($span > 1) {
                            $entry['span'] = $span;
                        }
                        if (!is_null($current['annotation'] ?? null) && $current['annotation'] !== '') {
                            $entry['annotation'] = $current['annotation'];
                        }
                        $grouped[] = $entry;
                        continue;
                    }
                }

                // Build row payload — title is optional; omit when blank
                // We calculate total_beats based on the final $beatNum - 1
                $rowPayload = ['beats' => $grouped, 'total_beats' => $beatNum - 1];
                $rowTitle = trim($row['title'] ?? '');
                if ($rowTitle !== '') {
                    $rowPayload['title'] = $rowTitle;
                }
                $formattedRows[] = $rowPayload;
            }
            $data['rows'] = $formattedRows;

            // For backward compatibility, expose the first row's beats at the top level
            if (count($formattedRows) > 0) {
                $data['beats']       = $formattedRows[0]['beats'];
                $data['total_beats'] = $formattedRows[0]['total_beats'];
            } else {
                $data['beats']       = [];
                $data['total_beats'] = 0;
            }
        } elseif (isset($data['beats']) && is_array($data['beats'])) {
            $rawBeats = array_values($data['beats']);
            $grouped  = [];
            $beatNum  = 1;
            foreach ($rawBeats as $current) {
                $currentType = $current['type'] ?? 'chord';
                $span = (int) ($current['span'] ?? 1);
                $currentBeat = $beatNum;
                $endBeat = $currentBeat + $span - 1;
                $beatLabel = $span > 1 ? "{$currentBeat}-{$endBeat}" : "{$currentBeat}";
                
                $beatNum += $span;

                if ($currentType === 'pair') {
                    $entry = [
                        'beat'       => $currentBeat,
                        'end_beat'   => $endBeat,
                        'beat_label' => $beatLabel,
                        'type'       => 'pair',
                        'left'       => $normalizeChord($current['left'] ?? []),
                        'right'      => $normalizeChord($current['right'] ?? []),
                    ];
                    if ($span > 1) {
                        $entry['span'] = $span;
                    }
                    $grouped[] = $entry;
                    continue;
                }

                if ($currentType === 'chord') {
                    $normalized = array_merge(
                        [
                            'beat'       => $currentBeat,
                            'end_beat'   => $endBeat,
                            'beat_label' => $beatLabel,
                            'type'       => 'chord'
                        ],
                        $normalizeChord($current)
                    );
                    if ($span > 1) {
                        $normalized['span'] = $span;
                    }
                    $grouped[] = $normalized;
                    continue;
                }

                if ($currentType === 'empty') {
                    $entry = [
                        'beat'       => $currentBeat,
                        'end_beat'   => $endBeat,
                        'beat_label' => $beatLabel,
                        'type'       => 'empty'
                    ];
                    if ($span > 1) {
                        $entry['span'] = $span;
                    }
                    if (!is_null($current['annotation'] ?? null) && $current['annotation'] !== '') {
                        $entry['annotation'] = $current['annotation'];
                    }
                    $grouped[] = $entry;
                    continue;
                }
            }

            $data['beats']       = $grouped;
            $data['total_beats'] = $beatNum - 1;
            // Migrate legacy flat-beats to rows structure (no title — blank row)
            $data['rows'] = [['beats' => $grouped, 'total_beats' => $beatNum - 1]];
        }

        if (isset($data['sentence']['rows']) && !isset($data['beats'])) {
            $data['beats']            = [];
            $data['total_beats']      = 0;
            $data['_legacy_sentence'] = $data['sentence'];
            unset($data['sentence']);
        }

        $data['example_title']       = $data['example_title'] ?? null;
        $data['example_description'] = $data['example_description'] ?? null;
        $data['title']               = $data['title'] ?? null;
        $data['show_root_button']    = (bool) ($data['show_root_button'] ?? false);
        $data['playback_label']      = $data['playback_label'] ?? null;

        return $data;
    }

    private static function formatWhatFnhReveals(array $data): array
    {
        $data['label']       = $data['label'] ?? 'WHAT FNH REVEALS';
        $data['text']        = $data['text'] ?? '';
        $data['label_color'] = $data['label_color'] ?? '#7C3AED';
        return $data;
    }

    private static function formatTemplateFormTable(array $data): array
    {
        $data['t_form_color']       = $data['t_form_color'] ?? '#2457E6';
        $data['t_sharp_form_color'] = $data['t_sharp_form_color'] ?? '#E97B00';
        $rows = $data['rows'] ?? [];
        $data['rows'] = collect($rows)->map(function ($row, $index) {
            return [
                'row'           => $index + 1,
                'template'      => $row['template'] ?? '',
                't_form'        => $row['t_form'] ?? '',
                't_sharp_form'  => $row['t_sharp_form'] ?? '',
                'row_color'     => $row['row_color'] ?? '',
            ];
        })->values()->all();
        $data['total_rows'] = count($data['rows']);
        return $data;
    }

    private static function formatDefiningBehavioursCard(array $data): array
    {
        $data['number']        = $data['number'] ?? '';
        $data['title']         = $data['title'] ?? '';
        $data['section_label'] = $data['section_label'] ?? 'DEFINING BEHAVIOURS';
        $data['bullets']       = is_array($data['bullets'] ?? null) ? array_values($data['bullets']) : [];
        $data['total_bullets'] = count($data['bullets']);
        $bestFor = $data['best_for'] ?? [];
        $data['best_for'] = [
            'label' => $bestFor['label'] ?? 'Best for:',
            'text'  => $bestFor['text'] ?? '',
        ];
        return $data;
    }

    private static function formatMovementQualityTable(array $data): array
    {
        $rows = $data['rows'] ?? [];
        $data['rows'] = collect($rows)->map(function ($row, $index) {
            return [
                'row'               => $index + 1,
                'movement'          => $row['movement'] ?? '',
                'movement_color'    => $row['movement_color'] ?? '#16A34A',
                'emotional_quality' => $row['emotional_quality'] ?? '',
                'from_t'            => $row['from_t'] ?? '',
                'from_t_sharp'      => $row['from_t_sharp'] ?? '',
            ];
        })->values()->all();
        $data['total_rows'] = count($data['rows']);
        return $data;
    }

    private static function formatCentreCharacterTable(array $data): array
    {
        $rows = $data['rows'] ?? [];
        $data['rows'] = collect($rows)->map(function ($row, $index) {
            return [
                'row'                  => $index + 1,
                'centre'               => $row['centre'] ?? '',
                'centre_color'         => $row['centre_color'] ?? '#2457E6',
                'character'            => $row['character'] ?? '',
                'what_home_feels_like' => $row['what_home_feels_like'] ?? '',
            ];
        })->values()->all();
        $data['total_rows'] = count($data['rows']);
        return $data;
    }

    private static function formatFunctionalFlow(array $data): array
    {
        $data['title'] = $data['title'] ?? '';
        $steps = $data['steps'] ?? [];
        $data['steps'] = collect($steps)->map(function ($step, $index) {
            return [
                'position' => $index + 1,
                'label'    => $step['label'] ?? '',
                'color'    => $step['color'] ?? '#94A3B8',
            ];
        })->values()->all();
        $data['total_steps'] = count($data['steps']);
        return $data;
    }

    private static function formatSectionHeading(array $data): array
    {
        $data['text'] = $data['text'] ?? '';
        return $data;
    }

    private static function formatExploringSection(array $data): array
    {
        $data = self::decodeEmbeddedJsonPayload($data, 'exploring_section_json');

        $data['title']    = $data['title'] ?? '';
        $data['subtitle'] = $data['subtitle'] ?? '';
        $formulas = $data['formulas'] ?? [];
        $data['formulas'] = collect($formulas)->map(function ($formula, $index) {
            return [
                'position' => $index + 1,
                'label'    => self::valueOrDefault($formula['label'] ?? null, 'T'),
                'formula'  => self::valueOrDefault($formula['formula'] ?? null, 'T->S->D->(open)'),
                'color'    => $formula['color'] ?? '#2457E6',
            ];
        })->values()->all();
        $data['total_formulas'] = count($data['formulas']);
        return $data;
    }

    private static function formatCentreIdentityCard(array $data): array
    {
        $data = self::decodeEmbeddedJsonPayload($data, 'centre_identity_card_json');

        $centres = $data['centres'] ?? [];
        $data['layout'] = count($centres) > 1 ? 'grid' : 'single';
        $data['centres'] = collect($centres)->map(function ($centre, $index) {
            return [
                'position'    => $index + 1,
                'centre'      => self::valueOrDefault($centre['centre'] ?? null, 'T'),
                'character'   => self::valueOrDefault($centre['character'] ?? null, 'Deep, grounded'),
                'description' => self::valueOrDefault($centre['description'] ?? null, 'Resting in depth'),
                'colour'      => $centre['colour'] ?? '#2457E6',
            ];
        })->values()->all();
        $data['total_centres'] = count($data['centres']);
        return $data;
    }

    private static function formatFormIdentityCard(array $data): array
    {
        $cards = $data['cards'] ?? [];
        $data['layout'] = count($cards) > 1 ? 'pair' : 'single';
        $data['cards'] = collect($cards)->map(function ($card, $index) {
            return [
                'position'    => $index + 1,
                'label'       => $card['label'] ?? '',
                'character'   => $card['character'] ?? '',
                'description' => $card['description'] ?? '',
                'colour'      => $card['colour'] ?? '#2457E6',
            ];
        })->values()->all();
        $data['total_cards'] = count($data['cards']);
        return $data;
    }

    private static function decodeEmbeddedJsonPayload(array $data, string $key): array
    {
        if (empty($data[$key]) || !is_string($data[$key])) {
            return $data;
        }

        $decoded = json_decode($data[$key], true);
        if (!is_array($decoded)) {
            unset($data[$key]);
            return $data;
        }

        unset($data[$key]);

        return array_replace($data, $decoded);
    }

    private static function valueOrDefault($value, string $default): string
    {
        if (!is_string($value)) {
            return $default;
        }

        $value = trim($value);

        return $value === '' ? $default : $value;
    }

    private static function normalizeTableCell($cell): array
    {
        if (is_array($cell)) {
            return [
                'text'     => $cell['text'] ?? '',
                'bold'     => (bool) ($cell['bold'] ?? false),
                'bg_color' => $cell['bg_color'] ?? null,
            ];
        }

        return [
            'text'     => is_string($cell) ? $cell : '',
            'bold'     => false,
            'bg_color' => null,
        ];
    }
}
