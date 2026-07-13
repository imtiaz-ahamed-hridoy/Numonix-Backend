/**
 * Cells Mode Roundtrip Tests
 *
 * Tests the serialization and deserialization of cells mode rows (normal,
 * empty, and pair beats) in the Sentence Visual (Beat Grid) editor.
 * All helper functions are imported from beatGridHelpers.js (the canonical
 * source that mirrors _form.blade.php inline JS).
 *
 * Roundtrip flow:
 *   Editor state  →  serializeBeatGrid()  →  canonical JSON
 *   Canonical JSON  →  canonicalRowsToEditorRows()  →  Editor state
 */

import {
    leadingFor,
    noteObjects,
    rootObject,
    notesToString,
    rootToText,
    chordFunction,
    serializeCellBeat,
    serializeCellRow,
    serializeCellsMode,
    deserializeCellToBeat,
    deserializeCellRow,
    deserializeCellsRows,
} from '../beatGridHelpers';

// ═══════════════════════════════════════════════════════════════════════════
// Tests
// ═══════════════════════════════════════════════════════════════════════════

describe('Cells Mode Roundtrip — Normal Beats', () => {
    test('roundtrips a single normal chord beat', () => {
        const original = [
            {
                title: 'Simple Tonic',
                mode: 'cells',
                beats: [
                    { type: 'normal', function: 'T', superscript: '', notes: '1 3 5', annotation: '', root_annotation: '' },
                ],
            },
        ];

        const canonical = serializeCellsMode(original, [{ label: '1', strong: false }]);
        const restored = deserializeCellsRows(canonical.rows);

        expect(restored).toEqual(original);
    });

    test('roundtrips multiple normal beats across different worlds', () => {
        const original = [
            {
                title: 'T S D',
                mode: 'cells',
                beats: [
                    { type: 'normal', function: 'T', superscript: '', notes: '1 3 5', annotation: '', root_annotation: '' },
                    { type: 'normal', function: 'S', superscript: '', notes: '4 6 1', annotation: '', root_annotation: '' },
                    { type: 'normal', function: 'D', superscript: '', notes: '5 7 2', annotation: '', root_annotation: '' },
                    { type: 'normal', function: 'T', superscript: '', notes: '1 3 5', annotation: '', root_annotation: '' },
                ],
            },
        ];

        const canonical = serializeCellsMode(original);
        const restored = deserializeCellsRows(canonical.rows);

        expect(restored).toEqual(original);
    });

    test('roundtrips a row with empty title (no label field)', () => {
        const original = [
            {
                title: '',
                mode: 'cells',
                beats: [
                    { type: 'normal', function: 'T', superscript: '', notes: '1 3 5', annotation: '', root_annotation: '' },
                ],
            },
        ];

        const canonical = serializeCellsMode(original, [{ label: '1', strong: false }]);

        // Empty title should NOT produce a label field
        expect(canonical.rows[0].label).toBeUndefined();

        const restored = deserializeCellsRows(canonical.rows);
        expect(restored).toEqual(original);
    });

    test('roundtrips mixed empty beats between normal beats', () => {
        const original = [
            {
                title: 'With Rests',
                mode: 'cells',
                beats: [
                    { type: 'normal', function: 'T', superscript: '', notes: '1 3 5', annotation: '', root_annotation: '' },
                    { type: 'empty', annotation: '' },
                    { type: 'normal', function: 'D', superscript: '', notes: '5 7 2', annotation: '', root_annotation: '' },
                    { type: 'empty', annotation: '' },
                ],
            },
        ];

        const canonical = serializeCellsMode(original);
        const restored = deserializeCellsRows(canonical.rows);

        expect(restored).toEqual(original);
    });

    test('roundtrips normal beats with sharp/flat accidentals in notes', () => {
        const original = [
            {
                title: 'Accidentals',
                mode: 'cells',
                beats: [
                    { type: 'normal', function: 'T#', superscript: '', notes: '1 3# 5', annotation: '', root_annotation: '' },
                    { type: 'normal', function: 'Db', superscript: '', notes: '4 6 1', annotation: '', root_annotation: '' },
                    { type: 'normal', function: 'D#', superscript: '', notes: '2 5# 7', annotation: '', root_annotation: '' },
                ],
            },
        ];

        const canonical = serializeCellsMode(original);
        const restored = deserializeCellsRows(canonical.rows);

        expect(restored).toEqual(original);
    });
});

describe('Cells Mode Roundtrip — Pair Beats', () => {
    test('roundtrips a single pair_v_b beat', () => {
        const original = [
            {
                title: 'Pair V-B',
                mode: 'cells',
                beats: [
                    {
                        type: 'pair_v_b',
                        variant: 'B',
                        left: {
                            function: 'T', superscript: '', notes: '1 3 5',
                            annotation: 'OLD', root_annotation: '',
                        },
                        right: {
                            function: 'D', superscript: '', notes: '5 7 2',
                            annotation: 'NEW', root_annotation: '',
                        },
                    },
                ],
            },
        ];

        const canonical = serializeCellsMode(original, [{ label: '1', strong: false }]);
        const restored = deserializeCellsRows(canonical.rows);

        expect(restored).toEqual(original);
    });

    test('roundtrips a single pair_v_a beat', () => {
        const original = [
            {
                title: 'Pair V-A',
                mode: 'cells',
                beats: [
                    {
                        type: 'pair_v_a',
                        variant: 'A',
                        left: {
                            function: 'T', superscript: '', notes: '1 3 5',
                            annotation: 'OLD', root_annotation: '',
                        },
                        right: {
                            function: 'D', superscript: '', notes: '5 7 2',
                            annotation: 'NEW', root_annotation: '',
                        },
                    },
                ],
            },
        ];

        const canonical = serializeCellsMode(original, [{ label: '1', strong: false }]);
        const restored = deserializeCellsRows(canonical.rows);

        expect(restored).toEqual(original);
    });

    test('roundtrips pair beats with root annotations', () => {
        const original = [
            {
                title: 'With Roots',
                mode: 'cells',
                beats: [
                    {
                        type: 'pair_v_b',
                        variant: 'B',
                        left: {
                            function: 'T#', superscript: '', notes: '1 3# 5',
                            annotation: 'OLD', root_annotation: '1 = A♯',
                        },
                        right: {
                            function: 'D', superscript: '', notes: '5 7 2',
                            annotation: 'NEW', root_annotation: '1 = D',
                        },
                    },
                ],
            },
        ];

        const canonical = serializeCellsMode(original, [{ label: '1', strong: false }]);
        const restored = deserializeCellsRows(canonical.rows);

        expect(restored).toEqual(original);
    });

    test('roundtrips mixed normal, empty, and pair beats in one row', () => {
        const original = [
            {
                title: 'Mixed Row',
                mode: 'cells',
                beats: [
                    {
                        type: 'pair_v_b',
                        variant: 'B',
                        left: {
                            function: 'T', superscript: '', notes: '1 3 5',
                            annotation: 'OLD', root_annotation: '',
                        },
                        right: {
                            function: 'D', superscript: '', notes: '5 7 2',
                            annotation: 'NEW', root_annotation: '',
                        },
                    },
                    { type: 'empty', annotation: '' },
                    { type: 'normal', function: 'T', superscript: '', notes: '1 3 5', annotation: '', root_annotation: '' },
                    {
                        type: 'pair_v_a',
                        variant: 'A',
                        left: {
                            function: 'S', superscript: '', notes: '4 6 1',
                            annotation: 'OLD', root_annotation: '',
                        },
                        right: {
                            function: 'D', superscript: '', notes: '5 7 2',
                            annotation: 'NEW', root_annotation: '',
                        },
                    },
                ],
            },
        ];

        const canonical = serializeCellsMode(original);
        const restored = deserializeCellsRows(canonical.rows);

        expect(restored).toEqual(original);
    });

    test('roundtrips pair beats with superscript on both sides', () => {
        const original = [
            {
                title: 'With Superscripts',
                mode: 'cells',
                beats: [
                    {
                        type: 'pair_v_b',
                        variant: 'B',
                        left: {
                            function: 'T', superscript: '7', notes: '1 3 5 7',
                            annotation: 'OLD', root_annotation: '1 = C',
                        },
                        right: {
                            function: 'D', superscript: '7', notes: '5 7 2 4',
                            annotation: 'NEW', root_annotation: '1 = G',
                        },
                    },
                ],
            },
        ];

        const canonical = serializeCellsMode(original, [{ label: '1', strong: false }]);
        const restored = deserializeCellsRows(canonical.rows);

        expect(restored).toEqual(original);
    });
});

describe('Cells Mode Roundtrip — Multiple Rows', () => {
    test('roundtrips two rows with different beat types', () => {
        const original = [
            {
                title: 'Chord Row',
                mode: 'cells',
                beats: [
                    { type: 'normal', function: 'T', superscript: '', notes: '1 3 5', annotation: '', root_annotation: '' },
                    { type: 'normal', function: 'S', superscript: '', notes: '4 6 1', annotation: '', root_annotation: '' },
                    { type: 'normal', function: 'D', superscript: '', notes: '5 7 2', annotation: '', root_annotation: '' },
                ],
            },
            {
                title: 'Reframe Row',
                mode: 'cells',
                beats: [
                    {
                        type: 'pair_v_b',
                        variant: 'B',
                        left: {
                            function: 'T', superscript: '', notes: '1 3 5',
                            annotation: 'OLD', root_annotation: '',
                        },
                        right: {
                            function: 'D', superscript: '', notes: '5 7 2',
                            annotation: 'NEW', root_annotation: '',
                        },
                    },
                    { type: 'empty', annotation: '' },
                    {
                        type: 'pair_v_a',
                        variant: 'A',
                        left: {
                            function: 'S', superscript: '', notes: '4 6 1',
                            annotation: 'OLD', root_annotation: '',
                        },
                        right: {
                            function: 'T', superscript: '', notes: '1 3 5',
                            annotation: 'NEW', root_annotation: '',
                        },
                    },
                ],
            },
        ];

        const canonical = serializeCellsMode(original);
        const restored = deserializeCellsRows(canonical.rows);

        expect(restored).toEqual(original);
    });
});

describe('Mixed Rows (Held + Cells) Roundtrip', () => {
    test('roundtrips a grid with one held row and one cells row', () => {
        const original = [
            {
                title: 'Tonic Held',
                mode: 'held',
                segments: [
                    { world: 'T', beat_from: 0, beat_to: 3, weight: 4, notes: '1 3 5', root: '' },
                ],
            },
            {
                title: 'Chord Row',
                mode: 'cells',
                beats: [
                    { type: 'normal', function: 'T', superscript: '', notes: '1 3 5', annotation: '', root_annotation: '' },
                    { type: 'normal', function: 'D', superscript: '', notes: '5 7 2', annotation: '', root_annotation: '' },
                ],
            },
        ];

        const canonical = serializeCellsMode(original, [
            { label: '1', strong: false },
            { label: '2', strong: false },
            { label: '3', strong: false },
            { label: '4', strong: false },
        ]);
        const restored = deserializeCellsRows(canonical.rows);

        expect(restored).toEqual(original);
    });

    test('roundtrips a grid with multiple held rows and cells rows interleaved', () => {
        const original = [
            {
                title: 'Bass Line',
                mode: 'held',
                segments: [
                    { world: 'T', beat_from: 0, beat_to: 1, weight: 2, notes: '1 3', root: '' },
                    { world: 'S', beat_from: 2, beat_to: 3, weight: 2, notes: '4 6', root: '' },
                ],
            },
            {
                title: 'Chords',
                mode: 'cells',
                beats: [
                    { type: 'normal', function: 'T', superscript: '', notes: '1 3 5', annotation: '', root_annotation: '' },
                    { type: 'normal', function: 'T', superscript: '', notes: '1 3 5', annotation: '', root_annotation: '' },
                    { type: 'normal', function: 'S', superscript: '', notes: '4 6 1', annotation: '', root_annotation: '' },
                    { type: 'normal', function: 'S', superscript: '', notes: '4 6 1', annotation: '', root_annotation: '' },
                ],
            },
            {
                title: 'Alto Line',
                mode: 'held',
                segments: [
                    { world: 'T', beat_from: 0, beat_to: 1, weight: 2, notes: '3 5', root: '' },
                    { world: 'S', beat_from: 2, beat_to: 3, weight: 2, notes: '6 1', root: '1 = F' },
                ],
            },
            {
                title: 'Pair Line',
                mode: 'cells',
                beats: [
                    {
                        type: 'pair_v_b',
                        variant: 'B',
                        left: {
                            function: 'T', superscript: '', notes: '1 3 5',
                            annotation: 'OLD', root_annotation: '',
                        },
                        right: {
                            function: 'S', superscript: '', notes: '4 6 1',
                            annotation: 'NEW', root_annotation: '',
                        },
                    },
                    { type: 'empty', annotation: '' },
                    {
                        type: 'pair_v_a',
                        variant: 'A',
                        left: {
                            function: 'S', superscript: '7', notes: '4 6 1 3',
                            annotation: 'OLD', root_annotation: '1 = F',
                        },
                        right: {
                            function: 'D', superscript: '7', notes: '5 7 2 4',
                            annotation: 'NEW', root_annotation: '1 = G',
                        },
                    },
                    { type: 'normal', function: 'T', superscript: '', notes: '1 3 5', annotation: '', root_annotation: '' },
                ],
            },
        ];

        const canonical = serializeCellsMode(original, [
            { label: '1', strong: false },
            { label: '2', strong: false },
            { label: '3', strong: false },
            { label: '4', strong: false },
        ]);
        const restored = deserializeCellsRows(canonical.rows);

        expect(restored).toEqual(original);
    });

    test('roundtrips a grid with only held rows through serializeCellsMode', () => {
        const original = [
            {
                title: 'Bass',
                mode: 'held',
                segments: [
                    { world: 'T', beat_from: 0, beat_to: 1, weight: 2, notes: '1 3', root: '' },
                ],
            },
            {
                title: 'Treble',
                mode: 'held',
                segments: [
                    { world: 'D', beat_from: 0, beat_to: 1, weight: 2, notes: '5 7', root: '1 = G' },
                ],
            },
        ];

        const canonical = serializeCellsMode(original);
        const restored = deserializeCellsRows(canonical.rows);

        expect(restored).toEqual(original);
    });

    test('held rows with empty label roundtrip correctly through serializeCellsMode', () => {
        const original = [
            {
                title: '',
                mode: 'held',
                segments: [
                    { world: 'T', beat_from: 0, beat_to: 3, weight: 4, notes: '1 3 5', root: '' },
                ],
            },
            {
                title: 'Chords',
                mode: 'cells',
                beats: [
                    { type: 'normal', function: 'T', superscript: '', notes: '1 3 5', annotation: '', root_annotation: '' },
                ],
            },
        ];

        const canonical = serializeCellsMode(original, [{ label: '1', strong: false }]);
        const restored = deserializeCellsRows(canonical.rows);

        expect(restored).toEqual(original);
    });

    test('held row with fractional weight roundtrips through serializeCellsMode', () => {
        const original = [
            {
                title: 'Sustained',
                mode: 'held',
                segments: [
                    { world: 'T', beat_from: 0, beat_to: 3, weight: 3.5, notes: '1 3 5', root: '1 = C#' },
                ],
            },
            {
                title: '',
                mode: 'cells',
                beats: [
                    { type: 'empty', annotation: '' },
                    { type: 'normal', function: 'D', superscript: '', notes: '5 7 2', annotation: '', root_annotation: '' },
                ],
            },
        ];

        const canonical = serializeCellsMode(original, [
            { label: '1', strong: false },
            { label: '2', strong: false },
        ]);
        const restored = deserializeCellsRows(canonical.rows);

        expect(restored).toEqual(original);
    });

    test('held row with both sharp and flat accidentals roundtrips through serializeCellsMode', () => {
        const original = [
            {
                title: 'Mixed Accidentals',
                mode: 'held',
                segments: [
                    { world: 'T#', beat_from: 0, beat_to: 1, weight: 2, notes: '1 3# 5', root: '' },
                    { world: 'Db', beat_from: 2, beat_to: 3, weight: 2, notes: '4 6 1', root: '1 = Db' },
                ],
            },
            {
                title: '',
                mode: 'cells',
                beats: [
                    { type: 'normal', function: 'T#', superscript: '', notes: '1 3# 5', annotation: '', root_annotation: '' },
                    { type: 'empty', annotation: '' },
                ],
            },
        ];

        const canonical = serializeCellsMode(original, [
            { label: '1', strong: false },
            { label: '2', strong: false },
        ]);
        const restored = deserializeCellsRows(canonical.rows);

        expect(restored).toEqual(original);
    });
});

describe('Cells Mode — Serialization Details', () => {
    test('serializes normal beat with correct world and notes', () => {
        const beat = { type: 'normal', function: 'T', superscript: '', notes: '1 3 5', annotation: '', root_annotation: '' };
        const cell = serializeCellBeat(beat, 0);

        expect(cell.type).toBe('normal');
        expect(cell.beat).toBe(1);
        expect(cell.functions).toHaveLength(1);
        expect(cell.functions[0].world).toBe('T');
        expect(cell.functions[0].notes).toEqual([
            { number: '1', leading: false, octave: 0 },
            { number: '3', leading: true, octave: 0 },
            { number: '5', leading: false, octave: 0 },
        ]);
        expect(cell.functions[0].reframe_role).toBeUndefined();
    });

    test('serialization does NOT include color fields for normal beats', () => {
        const beat = {
            type: 'normal', function: 'T', superscript: '', notes: '1 3 5',
            annotation: '', root_annotation: '',
            // These should be stripped during serialization
            func_color: '#ff0000',
            sup_color: '#00ff00',
            bottom_bar_color: '#0000ff',
            bg_color: '#ffff00',
        };
        const cell = serializeCellBeat(beat, 0);

        expect(cell.functions[0].func_color).toBeUndefined();
        expect(cell.functions[0].sup_color).toBeUndefined();
        expect(cell.bg_color).toBeUndefined();
        expect(cell.bottom_bar_color).toBeUndefined();
    });

    test('serializes empty beat correctly', () => {
        const beat = { type: 'empty', annotation: '' };
        const cell = serializeCellBeat(beat, 1);

        expect(cell.type).toBe('empty');
        expect(cell.beat).toBe(2);
        expect(cell.functions).toHaveLength(0);
    });

    test('serializes pair_v_b with variant and roots', () => {
        const beat = {
            type: 'pair_v_b',
            variant: 'B',
            left: {
                function: 'T', superscript: '', notes: '1 3 5',
                annotation: 'OLD', root_annotation: '',
            },
            right: {
                function: 'D', superscript: '', notes: '5 7 2',
                annotation: 'NEW', root_annotation: '',
            },
        };
        const cell = serializeCellBeat(beat, 0);

        expect(cell.type).toBe('pair_v_b');
        expect(cell.beat).toBe(1);
        expect(cell.functions).toHaveLength(2);
        expect(cell.functions[0].world).toBe('T');
        expect(cell.functions[0].reframe_role).toBe('old');
        expect(cell.functions[1].world).toBe('D');
        expect(cell.functions[1].reframe_role).toBe('new');
        expect(cell.reframe.variant).toBe('B');
        expect(cell.reframe.roots.old).toEqual({ degree: null, pitch: null });
        expect(cell.reframe.roots.new).toEqual({ degree: null, pitch: null });
    });

    test('label field in canonical row is set when title is non-empty', () => {
        const row = {
            title: 'My Row',
            mode: 'cells',
            beats: [
                { type: 'normal', function: 'T', superscript: '', notes: '1 3 5', annotation: '', root_annotation: '' },
            ],
        };
        const canonical = serializeCellRow(row);
        expect(canonical.label).toBe('My Row');
    });

    test('label field omitted when title is empty', () => {
        const row = {
            title: '',
            mode: 'cells',
            beats: [
                { type: 'normal', function: 'T', superscript: '', notes: '1 3 5', annotation: '', root_annotation: '' },
            ],
        };
        const canonical = serializeCellRow(row);
        expect(canonical.label).toBeUndefined();
    });
});

describe('Cells Mode — Edge Cases', () => {
    test('deserializes canonical cell with legacy type inference (no explicit type)', () => {
        const cell = {
            beat: 1,
            functions: [
                { world: 'T', notes: [{ number: '1', leading: false, octave: 0 }] },
            ],
        };
        const beat = deserializeCellToBeat(cell);
        expect(beat.type).toBe('normal');
        expect(beat.function).toBe('T');
    });

    test('deserializes canonical cell with legacy type inference for 2 functions', () => {
        const cell = {
            beat: 1,
            functions: [
                { world: 'T#', notes: [], reframe_role: 'old' },
                { world: 'D', notes: [], reframe_role: 'new' },
            ],
            reframe: { variant: 'B', roots: { old: { degree: null, pitch: null }, new: { degree: null, pitch: null } } },
        };
        const beat = deserializeCellToBeat(cell);
        expect(beat.type).toBe('pair_v_b');
        expect(beat.variant).toBe('B');
    });

    test('deserializes canonical cell with legacy type inference for pair_v_a', () => {
        const cell = {
            beat: 1,
            functions: [
                { world: 'T', notes: [], reframe_role: 'old' },
                { world: 'S', notes: [], reframe_role: 'new' },
            ],
            reframe: { variant: 'A', roots: { old: { degree: null, pitch: null }, new: { degree: null, pitch: null } } },
        };
        const beat = deserializeCellToBeat(cell);
        expect(beat.type).toBe('pair_v_a');
        expect(beat.variant).toBe('A');
    });

    test('handles empty beats array in editor row', () => {
        const original = [
            {
                title: 'Empty Row',
                mode: 'cells',
                beats: [],
            },
        ];

        const canonical = serializeCellsMode(original, [{ label: '1', strong: false }]);
        const restored = deserializeCellsRows(canonical.rows);

        expect(restored).toEqual(original);
    });

    test('handles noteObjects with empty string', () => {
        const result = noteObjects('', 'T');
        expect(result).toEqual([]);
    });

    test('notesToString handles null/undefined notes', () => {
        expect(notesToString(null)).toBe('');
        expect(notesToString(undefined)).toBe('');
    });

    test('rootToText handles null/undefined root', () => {
        expect(rootToText(null)).toBe('');
        expect(rootToText(undefined)).toBe('');
    });
});
