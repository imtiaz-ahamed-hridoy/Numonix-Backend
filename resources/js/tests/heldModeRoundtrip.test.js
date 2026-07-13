/**
 * Held Mode Roundtrip Tests
 *
 * Tests the serialization and deserialization of held mode rows in the
 * Sentence Visual (Beat Grid) editor. All helper functions are imported
 * from beatGridHelpers.js (the canonical source that mirrors
 * _form.blade.php inline JS).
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
    serializeHeldRow,
    serializeHeldRows,
    deserializeToHeldRow,
    deserializeHeldRows,
} from '../beatGridHelpers';

// ═══════════════════════════════════════════════════════════════════════════
// Tests
// ═══════════════════════════════════════════════════════════════════════════

describe('Held Mode Roundtrip', () => {
    // ─── Basic roundtrip ────────────────────────────────────────────────

    test('roundtrips a single held segment with all fields', () => {
        const original = [
            {
                title: 'Tonic Held',
                mode: 'held',
                segments: [
                    {
                        world: 'T',
                        beat_from: 0,
                        beat_to: 3,
                        weight: 4,
                        notes: '1 3 5',
                        root: '1 = A♯',
                    },
                ],
            },
        ];

        const canonical = serializeHeldRows(original);
        const restored = deserializeHeldRows(canonical);

        expect(restored).toEqual(original);
    });

    test('roundtrips multiple held segments', () => {
        const original = [
            {
                title: 'Progression',
                mode: 'held',
                segments: [
                    { world: 'T', beat_from: 0, beat_to: 3, weight: 4, notes: '1 3 5', root: '1 = C' },
                    { world: 'S', beat_from: 4, beat_to: 5, weight: 2, notes: '4 6 1', root: '1 = F' },
                    { world: 'D', beat_from: 6, beat_to: 7, weight: 2, notes: '5 7 2', root: '1 = G' },
                    { world: 'T', beat_from: 8, beat_to: 8, weight: 1, notes: '1 3 5', root: '1 = C' },
                ],
            },
        ];

        const canonical = serializeHeldRows(original);
        const restored = deserializeHeldRows(canonical);

        expect(restored).toEqual(original);
    });

    test('roundtrips empty segments array', () => {
        const original = [
            {
                title: 'Empty Held',
                mode: 'held',
                segments: [],
            },
        ];

        const canonical = serializeHeldRows(original);
        const restored = deserializeHeldRows(canonical);

        expect(restored).toEqual(original);
    });

    test('roundtrips multiple held rows', () => {
        const original = [
            {
                title: 'Row 1',
                mode: 'held',
                segments: [{ world: 'T', beat_from: 0, beat_to: 3, weight: 4, notes: '1 3 5', root: '' }],
            },
            {
                title: 'Row 2',
                mode: 'held',
                segments: [{ world: 'D', beat_from: 0, beat_to: 7, weight: 8, notes: '5 7 2', root: '1 = G' }],
            },
        ];

        const canonical = serializeHeldRows(original);
        const restored = deserializeHeldRows(canonical);

        expect(restored).toEqual(original);
    });

    // ─── Edge cases ──────────────────────────────────────────────────────

    test('handles missing optional fields with defaults', () => {
        const original = [
            {
                title: '',
                mode: 'held',
                segments: [
                    {
                        // All fields missing — should use defaults
                    },
                ],
            },
        ];

        // What we expect after defaults are filled during roundtrip
        const expected = [
            {
                title: '',
                mode: 'held',
                segments: [
                    { world: 'T', beat_from: 0, beat_to: 0, weight: 1, notes: '', root: '' },
                ],
            },
        ];

        const canonical = serializeHeldRows(original);
        const restored = deserializeHeldRows(canonical);

        expect(restored).toEqual(expected);
    });

    test('handles sharps in world and notes', () => {
        const original = [
            {
                title: 'Sharp World',
                mode: 'held',
                segments: [
                    { world: 'T#', beat_from: 0, beat_to: 2, weight: 3, notes: '1 3# 5', root: '1 = C#' },
                ],
            },
        ];

        const canonical = serializeHeldRows(original);
        const restored = deserializeHeldRows(canonical);

        expect(restored).toEqual(original);
    });

    test('handles flats in world and notes', () => {
        const original = [
            {
                title: 'Flat World',
                mode: 'held',
                segments: [
                    { world: 'Db', beat_from: 0, beat_to: 1, weight: 2, notes: '4 6 1', root: '1 = Db' },
                ],
            },
        ];

        const canonical = serializeHeldRows(original);
        const restored = deserializeHeldRows(canonical);

        expect(restored).toEqual(original);
    });

    test('handles leading note detection through roundtrip', () => {
        // Leading: T→3, D→2, S→6, T#→3, S#→6, D#→7, Db→4
        const original = [
            {
                title: 'Leading Notes',
                mode: 'held',
                segments: [
                    { world: 'T', beat_from: 0, beat_to: 0, weight: 1, notes: '1 3 5', root: '' },
                    { world: 'S', beat_from: 1, beat_to: 1, weight: 1, notes: '4 6 1', root: '' },
                    { world: 'D', beat_from: 2, beat_to: 2, weight: 1, notes: '2 5 7', root: '' },
                ],
            },
        ];

        const canonical = serializeHeldRows(original);

        // Verify leading note detection during serialization
        // Row has 3 segments: T(1 3 5), S(4 6 1), D(2 5 7)
        expect(canonical[0].segments[0].notes[0]).toEqual({ number: '1', leading: false, octave: 0 });
        expect(canonical[0].segments[0].notes[1]).toEqual({ number: '3', leading: true, octave: 0 });
        expect(canonical[0].segments[0].notes[2]).toEqual({ number: '5', leading: false, octave: 0 });
        expect(canonical[0].segments[1].notes[1]).toEqual({ number: '6', leading: true, octave: 0 });
        expect(canonical[0].segments[2].notes[0]).toEqual({ number: '2', leading: true, octave: 0 });

        // Full roundtrip should preserve the text representation
        const restored = deserializeHeldRows(canonical);
        expect(restored).toEqual(original);
    });

    test('handles root annotation edge cases (no equals sign, empty)', () => {
        const testCases = [
            { root: '', expected: '' },
            { root: 'A♯', expected: 'A♯' },
            { root: '1 = A♯', expected: '1 = A♯' },
            { root: 'b7 = C', expected: 'b7 = C' },
            { root: '1 = C#', expected: '1 = C#' },
        ];

        testCases.forEach(({ root, expected }) => {
            const original = [
                {
                    title: '',
                    mode: 'held',
                    segments: [{ world: 'T', beat_from: 0, beat_to: 0, weight: 1, notes: '1', root }],
                },
            ];

            const canonical = serializeHeldRows(original);
            const restored = deserializeHeldRows(canonical);

            expect(restored[0].segments[0].root).toBe(expected);
        });
    });

    test('handles label to title mapping through roundtrip', () => {
        const canonicalRows = [
            {
                mode: 'held',
                label: 'My Row Label',
                segments: [
                    { world: 'T', beat_from: 0, beat_to: 3, weight: 4, notes: [{ number: '1', leading: false, octave: 0 }], root: { degree: null, pitch: null } },
                ],
            },
        ];

        const restored = deserializeHeldRows(canonicalRows);

        expect(restored[0].title).toBe('My Row Label');
    });

    test('treats undefined label as empty title', () => {
        const canonicalRows = [
            {
                mode: 'held',
                segments: [
                    { world: 'T', beat_from: 0, beat_to: 0, weight: 1, notes: [], root: { degree: null, pitch: null } },
                ],
            },
        ];

        const restored = deserializeHeldRows(canonicalRows);

        expect(restored[0].title).toBe('');
    });

    test('omits empty label during serialization', () => {
        const editorRows = [
            {
                title: '',
                mode: 'held',
                segments: [
                    { world: 'T', beat_from: 0, beat_to: 0, weight: 1, notes: '1', root: '' },
                ],
            },
        ];

        const canonical = serializeHeldRows(editorRows);

        // Empty title should NOT produce a label field
        expect(canonical[0].label).toBeUndefined();
    });

    // ─── Note object ↔ string conversions ───────────────────────────────

    test('noteObjects parses note string into array of objects', () => {
        const result = noteObjects('1 3# 5', 'T');
        expect(result).toEqual([
            { number: '1', leading: false, octave: 0 },
            { number: '3#', leading: true, octave: 0 }, // leadingFor('T')=3, '3#'.replace(/[#b]$/,'')='3'
            { number: '5', leading: false, octave: 0 },
        ]);
    });

    test('notesToString converts note array back to string', () => {
        const notes = [
            { number: '1', leading: false, octave: 0 },
            { number: '3', leading: true, octave: 0 },
            { number: '5', leading: false, octave: 0 },
        ];
        expect(notesToString(notes)).toBe('1 3 5');
    });

    test('rootObject parses "1 = A♯" into degree/pitch', () => {
        expect(rootObject('1 = A♯')).toEqual({ degree: '1', pitch: 'A♯' });
    });

    test('rootObject parses plain pitch without equals', () => {
        expect(rootObject('A♯')).toEqual({ degree: null, pitch: 'A♯' });
    });

    test('rootObject handles empty string', () => {
        expect(rootObject('')).toEqual({ degree: null, pitch: null });
    });

    test('rootToText converts root object back to text', () => {
        expect(rootToText({ degree: '1', pitch: 'A♯' })).toBe('1 = A♯');
    });

    test('rootToText handles null degree', () => {
        expect(rootToText({ degree: null, pitch: 'A♯' })).toBe('A♯');
    });

    test('rootToText handles null pitch', () => {
        expect(rootToText({ degree: '1', pitch: null })).toBe('1');
    });

    test('rootToText handles null root', () => {
        expect(rootToText(null)).toBe('');
    });

    // ─── leadingFor helper ───────────────────────────────────────────────

    test('leadingFor returns correct lead note for each world', () => {
        expect(leadingFor('T')).toBe('3');
        expect(leadingFor('T#')).toBe('3');
        expect(leadingFor('S')).toBe('6');
        expect(leadingFor('S#')).toBe('6');
        expect(leadingFor('D')).toBe('2');
        expect(leadingFor('D#')).toBe('7');
        expect(leadingFor('Db')).toBe('4');
        expect(leadingFor('X')).toBe('');
        expect(leadingFor('')).toBe('');
    });

    // ─── Float weight handling ───────────────────────────────────────────

    test('handles fractional weight values', () => {
        const original = [
            {
                title: '',
                mode: 'held',
                segments: [
                    { world: 'T', beat_from: 0, beat_to: 3, weight: 3.5, notes: '1 3 5', root: '' },
                ],
            },
        ];

        const canonical = serializeHeldRows(original);
        const restored = deserializeHeldRows(canonical);

        expect(restored[0].segments[0].weight).toBe(3.5);
    });
});
