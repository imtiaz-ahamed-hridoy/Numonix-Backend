/**
 * Cells Mode Helper Function Unit Tests
 *
 * Tests the individual helper functions used for cells mode serialization
 * and deserialization in the Sentence Visual (Beat Grid) editor.
 *
 * Unlike cellsModeRoundtrip.test.js which tests end-to-end roundtrips,
 * this file tests each helper function in isolation with edge cases.
 */

import {
    newChordBeat,
    newEmptyBeat,
    newPairBeat,
    normChordSub,
    normBeat,
    canonicalFunctionToChord,
    canonicalCellToBeat,
    serializeCellBeat,
    serializeCellRow,
    serializeCellsMode,
    deserializeCellToBeat,
    deserializeCellRow,
    deserializeCellsRows,
    canonicalRowsToEditorRows,
} from '../beatGridHelpers';

// ═══════════════════════════════════════════════════════════════════════════
// Factory functions
// ═══════════════════════════════════════════════════════════════════════════

describe('newChordBeat', () => {
    test('returns a normal chord beat with default T function', () => {
        const beat = newChordBeat();
        expect(beat).toEqual({
            type: 'normal',
            function: 'T',
            superscript: '',
            notes: '1 3 5',
            annotation: '',
            root_annotation: '',
        });
    });
});

describe('newEmptyBeat', () => {
    test('returns an empty beat', () => {
        const beat = newEmptyBeat();
        expect(beat).toEqual({
            type: 'empty',
            function: '',
            superscript: '',
            notes: '',
            annotation: '',
        });
    });
});

describe('newPairBeat', () => {
    test('returns pair_v_b by default', () => {
        const beat = newPairBeat();
        expect(beat.type).toBe('pair_v_b');
        expect(beat.variant).toBe('B');
        expect(beat.left.function).toBe('T');
        expect(beat.left.annotation).toBe('OLD');
        expect(beat.right.function).toBe('D');
        expect(beat.right.annotation).toBe('NEW');
    });

    test('returns pair_v_a when variant is A', () => {
        const beat = newPairBeat('A');
        expect(beat.type).toBe('pair_v_a');
        expect(beat.variant).toBe('A');
    });
});

// ═══════════════════════════════════════════════════════════════════════════
// Normalization: normChordSub
// ═══════════════════════════════════════════════════════════════════════════

describe('normChordSub', () => {
    test('handles null/undefined input with defaults', () => {
        expect(normChordSub(null).function).toBe('T');
        expect(normChordSub(undefined).function).toBe('T');
        expect(normChordSub(null).notes).toBe('1 3 5');
    });

    test('preserves all fields when provided', () => {
        const input = {
            function: 'D',
            superscript: '7',
            notes: '5 7 2 4',
            annotation: 'DOM',
            root_annotation: '1 = G',
        };
        const result = normChordSub(input);
        expect(result.function).toBe('D');
        expect(result.superscript).toBe('7');
        expect(result.notes).toBe('5 7 2 4');
        expect(result.annotation).toBe('DOM');
        expect(result.root_annotation).toBe('1 = G');
    });

    test('converts array notes to space-separated string', () => {
        const result = normChordSub({ notes: ['5', '7', '2'] });
        expect(result.notes).toBe('5 7 2');
    });

    test('fills missing fields with defaults', () => {
        const result = normChordSub({ function: 'S' });
        expect(result.function).toBe('S');
        expect(result.superscript).toBe('');
        expect(result.notes).toBe('');
        expect(result.annotation).toBe('');
        expect(result.root_annotation).toBe('');
    });

    test('handles non-object input with defaults', () => {
        // Strings and numbers are not objects — returns defaults
        expect(normChordSub('string').function).toBe('T');
        expect(normChordSub(42).function).toBe('T');
        // Arrays are typeof 'object', so they pass the guard and
        // are processed normally (missing fields default)
        expect(normChordSub([]).function).toBe('T');
        expect(normChordSub([]).notes).toBe('');
    });
});

// ═══════════════════════════════════════════════════════════════════════════
// Normalization: normBeat
// ═══════════════════════════════════════════════════════════════════════════

describe('normBeat', () => {
    test('throws on null/undefined input', () => {
        // normBeat does not guard against null/undefined —
        // these should throw since .type cannot be read
        expect(() => normBeat(null)).toThrow();
        expect(() => normBeat(undefined)).toThrow();
    });

    test('normalizes legacy type "chord" to "normal"', () => {
        const input = { type: 'chord', function: 'D', notes: '5 7 2' };
        const result = normBeat(input);
        expect(result.type).toBe('normal');
        expect(result.function).toBe('D');
        expect(result.notes).toBe('5 7 2');
    });

    test('normalizes legacy type "pair" to "pair_v_b"', () => {
        const input = {
            type: 'pair',
            left: { function: 'T', notes: '1 3 5' },
            right: { function: 'D', notes: '5 7 2' },
        };
        const result = normBeat(input);
        expect(result.type).toBe('pair_v_b');
        expect(result.variant).toBe('B');
        expect(result.left.function).toBe('T');
        expect(result.right.function).toBe('D');
    });

    test('normalizes empty beat type', () => {
        const input = { type: 'empty', annotation: 'REST' };
        const result = normBeat(input);
        expect(result.type).toBe('empty');
        expect(result.annotation).toBe('REST');
    });

    test('converts array notes to string in normal beats', () => {
        const input = { type: 'normal', function: 'T', notes: ['1', '3', '5'] };
        const result = normBeat(input);
        expect(result.notes).toBe('1 3 5');
    });

    test('converts array notes to string in pair beats', () => {
        const input = {
            type: 'pair_v_b',
            variant: 'B',
            left: { function: 'T', notes: ['1', '3', '5'] },
            right: { function: 'D', notes: ['5', '7', '2'] },
        };
        const result = normBeat(input);
        expect(result.left.notes).toBe('1 3 5');
        expect(result.right.notes).toBe('5 7 2');
    });

    test('infers variant B for pair_v_b when variant missing', () => {
        const input = {
            type: 'pair_v_b',
            left: { function: 'T', notes: '' },
            right: { function: 'D', notes: '' },
        };
        const result = normBeat(input);
        expect(result.variant).toBe('B');
    });

    test('infers variant A for pair_v_a when variant missing', () => {
        const input = {
            type: 'pair_v_a',
            left: { function: 'T', notes: '' },
            right: { function: 'D', notes: '' },
        };
        const result = normBeat(input);
        expect(result.variant).toBe('A');
    });

    test('defaults type to "normal" when type is missing', () => {
        const input = { function: 'S', notes: '4 6 1' };
        const result = normBeat(input);
        expect(result.type).toBe('normal');
    });
});

// ═══════════════════════════════════════════════════════════════════════════
// canonicalFunctionToChord
// ═══════════════════════════════════════════════════════════════════════════

describe('canonicalFunctionToChord', () => {
    test('converts canonical function to chord format', () => {
        const fn = { world: 'T', notes: [{ number: '1' }, { number: '3' }, { number: '5' }] };
        const chord = canonicalFunctionToChord(fn);
        expect(chord.function).toBe('T');
        expect(chord.notes).toBe('1 3 5');
        expect(chord.annotation).toBe('');
    });

    test('adds annotation from role', () => {
        const fn = { world: 'D', notes: [{ number: '5' }] };
        const chord = canonicalFunctionToChord(fn, 'old');
        expect(chord.function).toBe('D');
        expect(chord.annotation).toBe('OLD');
    });

    test('handles empty notes array', () => {
        const fn = { world: 'T', notes: [] };
        const chord = canonicalFunctionToChord(fn);
        expect(chord.notes).toBe('');
    });

    test('defaults world to T when missing', () => {
        const fn = { notes: [{ number: '1' }] };
        const chord = canonicalFunctionToChord(fn);
        expect(chord.function).toBe('T');
    });
});

// ═══════════════════════════════════════════════════════════════════════════
// canonicalCellToBeat (direct, not through roundtrip)
// ═══════════════════════════════════════════════════════════════════════════

describe('canonicalCellToBeat', () => {
    test('converts normal canonical cell to chord sub-object', () => {
        // canonicalCellToBeat returns a chord sub-object (no type field)
        // type field is added by deserializeCellToBeat, not canonicalCellToBeat
        const cell = {
            beat: 1,
            type: 'normal',
            functions: [{ world: 'T', notes: [{ number: '1' }, { number: '3' }, { number: '5' }] }],
        };
        const beat = canonicalCellToBeat(cell);
        expect(beat.function).toBe('T');
        expect(beat.notes).toBe('1 3 5');
        expect(beat.annotation).toBe('');
        expect(beat.superscript).toBe('');
        expect(beat.root_annotation).toBe('');
    });

    test('converts empty canonical cell to newEmptyBeat', () => {
        const cell = { beat: 1, type: 'empty', functions: [] };
        const beat = canonicalCellToBeat(cell);
        expect(beat).toEqual(newEmptyBeat());
    });

    test('converts pair_v_b canonical cell to editor pair beat', () => {
        const cell = {
            beat: 1,
            type: 'pair_v_b',
            functions: [
                { world: 'T', notes: [{ number: '1' }], reframe_role: 'old' },
                { world: 'D', notes: [{ number: '5' }], reframe_role: 'new' },
            ],
            reframe: {
                variant: 'B',
                roots: { old: { degree: null, pitch: null }, new: { degree: null, pitch: null } },
            },
        };
        const beat = canonicalCellToBeat(cell);
        expect(beat.type).toBe('pair_v_b');
        expect(beat.variant).toBe('B');
        expect(beat.left.function).toBe('T');
        expect(beat.right.function).toBe('D');
    });

    test('converts pair_v_a canonical cell to editor pair beat', () => {
        const cell = {
            beat: 1,
            type: 'pair_v_a',
            functions: [
                { world: 'T', notes: [{ number: '1' }], reframe_role: 'old' },
                { world: 'D', notes: [{ number: '5' }], reframe_role: 'new' },
            ],
            reframe: {
                variant: 'A',
                roots: { old: { degree: null, pitch: null }, new: { degree: null, pitch: null } },
            },
        };
        const beat = canonicalCellToBeat(cell);
        expect(beat.type).toBe('pair_v_a');
        expect(beat.variant).toBe('A');
    });

    test('passes root_annotation through from reframe roots', () => {
        const cell = {
            beat: 1,
            type: 'pair_v_b',
            functions: [
                { world: 'T', notes: [{ number: '1' }], reframe_role: 'old' },
                { world: 'D', notes: [{ number: '5' }], reframe_role: 'new' },
            ],
            reframe: {
                variant: 'B',
                roots: { old: { degree: '1', pitch: 'C' }, new: { degree: '1', pitch: 'G' } },
            },
        };
        const beat = canonicalCellToBeat(cell);
        expect(beat.left.root_annotation).toBe('1 = C');
        expect(beat.right.root_annotation).toBe('1 = G');
    });

    test('infers type from functions count (legacy) using deserializeCellToBeat', () => {
        // canonicalCellToBeat does not add type — use deserializeCellToBeat
        // which adds the type field

        // 1 function with no type → normal
        const normalCell = { beat: 1, functions: [{ world: 'T', notes: [{ number: '1' }] }] };
        expect(deserializeCellToBeat(normalCell).type).toBe('normal');

        // 2 functions with no type → pair_v_b (default)
        const pairCell = {
            beat: 1,
            functions: [
                { world: 'T', notes: [], reframe_role: 'old' },
                { world: 'D', notes: [], reframe_role: 'new' },
            ],
            reframe: { variant: 'B', roots: { old: { degree: null, pitch: null }, new: { degree: null, pitch: null } } },
        };
        expect(deserializeCellToBeat(pairCell).type).toBe('pair_v_b');

        // 0 functions with no type → empty
        const emptyCell = { beat: 1, functions: [] };
        expect(deserializeCellToBeat(emptyCell).type).toBe('empty');
    });

    test('handles missing functions array by returning newEmptyBeat', () => {
        const cell = { beat: 1 };
        const beat = canonicalCellToBeat(cell);
        expect(beat).toEqual(newEmptyBeat());
    });
});

// ═══════════════════════════════════════════════════════════════════════════
// serializeCellBeat (direct, not through roundtrip)
// ═══════════════════════════════════════════════════════════════════════════

describe('serializeCellBeat', () => {
    test('serializes normal beat with func and superscript', () => {
        const beat = { type: 'normal', function: 'D', superscript: '7', notes: '5 7 2 4', annotation: '', root_annotation: '' };
        const cell = serializeCellBeat(beat, 0);
        expect(cell.type).toBe('normal');
        expect(cell.beat).toBe(1);
        expect(cell.functions[0].world).toBe('D');
        expect(cell.functions[0].superscript).toBe('7');
    });

    test('serializes pair_v_a with proper reframe structure', () => {
        const beat = {
            type: 'pair_v_a',
            variant: 'A',
            left: { function: 'S', superscript: '', notes: '4 6 1', annotation: 'OLD', root_annotation: '1 = F' },
            right: { function: 'D', superscript: '7', notes: '5 7 2 4', annotation: 'NEW', root_annotation: '' },
        };
        const cell = serializeCellBeat(beat, 0);
        expect(cell.type).toBe('pair_v_a');
        expect(cell.reframe.variant).toBe('A');
        expect(cell.reframe.roots.old).toEqual({ degree: '1', pitch: 'F' });
        expect(cell.reframe.roots.new).toEqual({ degree: null, pitch: null });
    });

    test('handles legacy "pair" type as pair_v_b', () => {
        const beat = {
            type: 'pair',
            variant: 'B',
            left: { function: 'T', superscript: '', notes: '1 3 5', annotation: 'OLD', root_annotation: '' },
            right: { function: 'D', superscript: '', notes: '5 7 2', annotation: 'NEW', root_annotation: '' },
        };
        const cell = serializeCellBeat(beat, 0);
        expect(cell.type).toBe('pair_v_b');
        expect(cell.reframe.variant).toBe('B');
    });
});

// ═══════════════════════════════════════════════════════════════════════════
// serializeCellRow structure
// ═══════════════════════════════════════════════════════════════════════════

describe('serializeCellRow', () => {
    test('produces canonical row with cells array', () => {
        const row = {
            title: 'My Row',
            mode: 'cells',
            beats: [
                { type: 'normal', function: 'T', superscript: '', notes: '1 3 5', annotation: '', root_annotation: '' },
                { type: 'empty', annotation: '' },
            ],
        };
        const canonical = serializeCellRow(row);
        expect(canonical.mode).toBe('cells');
        expect(canonical.cells).toHaveLength(2);
        expect(canonical.label).toBe('My Row');
        expect(canonical.cells[0].type).toBe('normal');
        expect(canonical.cells[1].type).toBe('empty');
    });

    test('omits label when title is empty', () => {
        const row = { title: '', mode: 'cells', beats: [] };
        const canonical = serializeCellRow(row);
        expect(canonical.label).toBeUndefined();
    });
});

// ═══════════════════════════════════════════════════════════════════════════
// deserializeCellRow — sparse / out-of-order beats
// ═══════════════════════════════════════════════════════════════════════════

describe('deserializeCellRow', () => {
    test('fills gaps between beats with empty beats', () => {
        const canonical = {
            mode: 'cells',
            cells: [
                { beat: 1, type: 'normal', functions: [{ world: 'T', notes: [{ number: '1' }] }] },
                { beat: 3, type: 'normal', functions: [{ world: 'D', notes: [{ number: '5' }] }] },
            ],
        };
        const row = deserializeCellRow(canonical);
        expect(row.beats).toHaveLength(3);
        expect(row.beats[0].type).toBe('normal');
        expect(row.beats[0].notes).toBe('1');
        expect(row.beats[1].type).toBe('empty');
        expect(row.beats[2].type).toBe('normal');
        expect(row.beats[2].notes).toBe('5');
    });

    test('handles out-of-order beats', () => {
        const canonical = {
            mode: 'cells',
            cells: [
                { beat: 4, type: 'pair_v_b', functions: [
                    { world: 'T', notes: [{ number: '1' }], reframe_role: 'old' },
                    { world: 'D', notes: [{ number: '5' }], reframe_role: 'new' },
                ], reframe: { variant: 'B', roots: { old: { degree: null, pitch: null }, new: { degree: null, pitch: null } } } },
                { beat: 1, type: 'normal', functions: [{ world: 'T', notes: [{ number: '1' }] }] },
            ],
        };
        const row = deserializeCellRow(canonical);
        expect(row.beats).toHaveLength(4);
        expect(row.beats[0].type).toBe('normal');
        expect(row.beats[3].type).toBe('pair_v_b');
    });

    test('returns empty row from empty cells array', () => {
        const canonical = { mode: 'cells', cells: [] };
        const row = deserializeCellRow(canonical);
        expect(row.beats).toHaveLength(0);
        expect(row.mode).toBe('cells');
    });

    test('uses label as title when present', () => {
        const canonical = {
            mode: 'cells',
            label: 'My Row Label',
            cells: [{ beat: 1, type: 'empty', functions: [] }],
        };
        const row = deserializeCellRow(canonical);
        expect(row.title).toBe('My Row Label');
    });
});

// ═══════════════════════════════════════════════════════════════════════════
// serializeCellsMode — beats parameter
// ═══════════════════════════════════════════════════════════════════════════

describe('serializeCellsMode', () => {
    test('uses provided beats parameter', () => {
        const rows = [{ title: '', mode: 'cells', beats: [{ type: 'empty', annotation: '' }] }];
        const beats = [
            { label: 'I', strong: true },
            { label: 'II', strong: false },
        ];
        const result = serializeCellsMode(rows, beats);
        expect(result.beats).toEqual(beats);
    });

    test('generates default 4-beat ruler when beats not provided', () => {
        const rows = [{ title: '', mode: 'cells', beats: [] }];
        const result = serializeCellsMode(rows);
        expect(result.beats).toHaveLength(4);
        expect(result.beats[0]).toEqual({ label: '1', strong: false });
        expect(result.beats[3]).toEqual({ label: '4', strong: false });
    });

    test('returns held rows through serializeHeldRow', () => {
        const rows = [{
            title: 'Held',
            mode: 'held',
            segments: [{ world: 'T', beat_from: 0, beat_to: 3, weight: 4, notes: '1 3 5', root: '' }],
        }];
        const result = serializeCellsMode(rows);
        expect(result.rows[0].mode).toBe('held');
        expect(result.rows[0].segments[0].notes).toBeInstanceOf(Array);
        expect(result.rows[0].segments[0].notes[0]).toHaveProperty('number', '1');
    });
});

// ═══════════════════════════════════════════════════════════════════════════
// canonicalRowsToEditorRows
// ═══════════════════════════════════════════════════════════════════════════

describe('canonicalRowsToEditorRows', () => {
    test('converts cells rows with ruler beats', () => {
        // canonicalRowsToEditorRows calls canonicalCellToBeat internally,
        // which returns chord sub-objects (no type). The type field is
        // only present when using deserializeCellToBeat via deserializeCellRow.
        // This test verifies structure and content via deserializeCellRow instead.
        const rows = [{
            mode: 'cells',
            cells: [
                { beat: 1, type: 'normal', functions: [{ world: 'T', notes: [{ number: '1' }, { number: '3' }, { number: '5' }] }] },
                { beat: 2, type: 'pair_v_b', functions: [
                    { world: 'T', notes: [{ number: '1' }], reframe_role: 'old' },
                    { world: 'D', notes: [{ number: '5' }], reframe_role: 'new' },
                ], reframe: { variant: 'B', roots: { old: { degree: null, pitch: null }, new: { degree: null, pitch: null } } } },
                { beat: 3, type: 'empty', functions: [] },
            ],
        }];
        const editorRows = canonicalRowsToEditorRows(rows);
        expect(editorRows).toHaveLength(1);
        expect(editorRows[0].beats).toHaveLength(3);
        expect(editorRows[0].beats[0].function).toBe('T');
        expect(editorRows[0].beats[0].notes).toBe('1 3 5');
        expect(editorRows[0].beats[1].left.function).toBe('T');
        expect(editorRows[0].beats[1].right.function).toBe('D');
        expect(editorRows[0].beats[2].annotation).toBe('');
    });

    test('uses rulerBeats length when beats exceed cell count', () => {
        const rows = [{
            mode: 'cells',
            cells: [{ beat: 1, type: 'normal', functions: [{ world: 'T', notes: [] }] }],
        }];
        // Ruler has 4 beats but only 1 cell → should produce 4 beats (with gaps filled as empty)
        const editorRows = canonicalRowsToEditorRows(rows, [
            { label: '1', strong: true },
            { label: '2', strong: false },
            { label: '3', strong: false },
            { label: '4', strong: false },
        ]);
        expect(editorRows[0].beats).toHaveLength(4);
        // canonicalRowsToEditorRows uses canonicalCellToBeat internally
        // which returns chord sub-objects (no type field).
        // Verify by checking function/notes instead.
        expect(editorRows[0].beats[0].function).toBe('T');
        expect(editorRows[0].beats[0].notes).toBe('');
        // Gaps should be filled with newEmptyBeat()
        expect(editorRows[0].beats[1].type).toBe('empty');
        expect(editorRows[0].beats[2].type).toBe('empty');
        expect(editorRows[0].beats[3].type).toBe('empty');
    });

    test('passes through held rows', () => {
        const rows = [{
            mode: 'held',
            label: 'Held Row',
            segments: [
                { world: 'T', beat_from: 0, beat_to: 3, weight: 4, notes: [{ number: '1' }], root: { degree: '1', pitch: 'C' } },
            ],
        }];
        const editorRows = canonicalRowsToEditorRows(rows);
        expect(editorRows[0].mode).toBe('held');
        expect(editorRows[0].title).toBe('Held Row');
        expect(editorRows[0].segments[0].notes).toBe('1');
    });

    test('uses label as title in cells rows', () => {
        const rows = [{
            mode: 'cells',
            label: 'My Row',
            cells: [{ beat: 1, type: 'empty', functions: [] }],
        }];
        const editorRows = canonicalRowsToEditorRows(rows);
        expect(editorRows[0].title).toBe('My Row');
    });
});

// ═══════════════════════════════════════════════════════════════════════════
// deserializeCellToBeat — edge cases
// ═══════════════════════════════════════════════════════════════════════════

describe('deserializeCellToBeat — additional edge cases', () => {
    test('handles missing functions key as empty/rest beat', () => {
        // When type is 'normal' but functions is missing, deserializeCellToBeat
        // defaults to empty functions array, so it returns an empty beat
        const cell = { beat: 1, type: 'normal' };
        const beat = deserializeCellToBeat(cell);
        expect(beat.type).toBe('empty');
        expect(beat.annotation).toBe('');
    });

    test('handles null/undefined functions as empty beat', () => {
        expect(deserializeCellToBeat({ beat: 1, type: 'normal', functions: null }).type).toBe('empty');
        expect(deserializeCellToBeat({ beat: 1, type: 'normal', functions: undefined }).type).toBe('empty');
    });

    test('handles functions without world key', () => {
        const cell = { beat: 1, type: 'normal', functions: [{ notes: [{ number: '1' }] }] };
        const beat = deserializeCellToBeat(cell);
        expect(beat.function).toBe('T');
    });

    test('handles 2 functions with no reframe variant (defaults to B)', () => {
        const cell = {
            beat: 1,
            functions: [
                { world: 'T', notes: [], reframe_role: 'old' },
                { world: 'D', notes: [], reframe_role: 'new' },
            ],
            reframe: { roots: { old: { degree: null, pitch: null }, new: { degree: null, pitch: null } } },
        };
        const beat = deserializeCellToBeat(cell);
        expect(beat.type).toBe('pair_v_b');
        expect(beat.variant).toBe('B');
    });
});

// ═══════════════════════════════════════════════════════════════════════════
// deserializeCellsRows
// ═══════════════════════════════════════════════════════════════════════════

describe('deserializeCellsRows', () => {
    test('passes through held rows via deserializeToHeldRow', () => {
        const rows = [{
            mode: 'held',
            label: 'Held Row',
            segments: [
                { world: 'T', beat_from: 0, beat_to: 1, weight: 2, notes: [{ number: '1' }], root: { degree: null, pitch: null } },
            ],
        }];
        const result = deserializeCellsRows(rows);
        expect(result[0].mode).toBe('held');
        expect(result[0].title).toBe('Held Row');
        expect(result[0].segments[0].notes).toBe('1');
    });
});
