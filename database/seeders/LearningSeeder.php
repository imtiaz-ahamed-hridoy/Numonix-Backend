<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Learning;
use App\Models\LearningGroup;
use App\Models\LearningChecklistProgress;
use App\Models\LearningPage;
use App\Models\LearningPageElement;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class LearningSeeder extends Seeder
{
    public function run(): void
    {
        $this->disableForeignKeyChecks();
        LearningPageElement::truncate();
        LearningPage::truncate();
        LearningChecklistProgress::truncate();
        Learning::truncate();
        LearningGroup::truncate();
        $this->enableForeignKeyChecks();

        $this->seedLessons();
        $this->seedCoreTheory();
        $this->seedAdvancedInsights();
        $this->seedCaseStudies();
        $this->seedFnhArchitecture();
    }

    // =========================================================================
    // DATABASE COMPATIBILITY HELPERS
    // =========================================================================

    private function disableForeignKeyChecks(): void
    {
        $driver = DB::connection()->getDriverName();
        if ($driver === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = OFF');
        } else {
            DB::statement('SET FOREIGN_KEY_CHECKS=0');
        }
    }

    private function enableForeignKeyChecks(): void
    {
        $driver = DB::connection()->getDriverName();
        if ($driver === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = ON');
        } else {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }
    }

    // =========================================================================
    // COMMON HELPERS
    // =========================================================================

    /**
     * Create a learning with exactly 2 pages of content.
     */
    private function createWithPages(
        array  $learningData,
        array  $page1Elements,
        array  $page2Elements,
        string $page1Title = 'Understanding the Concept',
        string $page2Title = 'Practical Application'
    ): Learning {
        $learning = Learning::create($learningData + [
            'status'       => 'active',
            'is_published' => true,
        ]);

        $p1 = LearningPage::create([
            'learning_id' => $learning->id,
            'page_number' => 1,
            'title'       => $page1Title,
        ]);
        $this->insertElements($p1->id, $page1Elements);

        $p2 = LearningPage::create([
            'learning_id' => $learning->id,
            'page_number' => 2,
            'title'       => $page2Title,
        ]);
        $this->insertElements($p2->id, $page2Elements);

        return $learning;
    }

    private function insertElements(int $pageId, array $elements): void
    {
        $now = now();
        $rows = [];
        $order = 1;
        foreach ($elements as $el) {
            $rows[] = [
                'learning_page_id' => $pageId,
                'type'             => $el['type'],
                'data'             => json_encode($el['data']),
                'file_url'         => $el['file_url'] ?? null,
                'sort_order'       => $order++,
                'created_at'       => $now,
                'updated_at'       => $now,
            ];
        }
        LearningPageElement::insert($rows);
    }

    // =========================================================================
    // LESSONS — 3 learnings, each with 2 pages, UNIQUE content per learning
    // =========================================================================

    private function seedLessons(): void
    {
        // ── Learning 1: Introduction to Functions ───────────────────────
        $this->createWithPages(
            [
                'title'       => 'Introduction to Functions',
                'subtitle'    => 'Understanding T, S, and D',
                'slug'        => Str::slug('Introduction to Functions'),
                'category'    => 'lesson',
                'sort_order'  => 1,
                'read_time'   => '5 min read',
                'summary'     => 'Every sound in harmony has a specific function: Tonic (T), Subdominant (S), or Dominant (D)|The core note of T is always 3, S is always 6, and D is always 5|Functions describe the role of a sound — not its absolute pitch|Movement follows the pattern T → S → D → T',
            ],
            [   // Page 1 — What Are Functions?
                ['type' => 'title',           'data' => ['text' => 'What Are Musical Functions?']],
                ['type' => 'subtitle',        'data' => ['text' => 'Tonic, Subdominant, and Dominant Explained']],
                ['type' => 'section_label',   'data' => ['text' => 'THE THREE FUNCTIONS']],
                ['type' => 'text',            'data' => ['text' => 'In Functional Numeric Harmony, every pitch serves one of three roles: Tonic (home), Subdominant (departure), or Dominant (tension). These three functions are the building blocks of all Western harmony.']],
                ['type' => 'bullet_list',     'data' => ['items' => [
                    'Tonic (T) — feels stable, resolved, at rest. Core note: 3.',
                    'Subdominant (S) — feels floating, moving away. Core note: 6.',
                    'Dominant (D) — feels tense, unresolved, pushing forward. Core note: 5.',
                    'The cycle T → S → D → T is the fundamental motion of harmony.',
                ]]],
                ['type' => 'table',           'data' => ['title' => 'Function Quick Reference', 'rounded' => true, 'rows' => [
                    [['text' => 'Function', 'bold' => true], ['text' => 'Feeling', 'bold' => true], ['text' => 'Core Note', 'bold' => true], ['text' => 'Role', 'bold' => true]],
                    [['text' => 'Tonic', 'bold' => true], 'Stable', '3', 'Home base'],
                    [['text' => 'Subdominant', 'bold' => true], 'Floating', '6', 'Departure'],
                    [['text' => 'Dominant', 'bold' => true], 'Tense', '5', 'Tension'],
                ]]],
                ['type' => 'info_box',        'data' => ['title' => 'Key Point', 'text' => 'Functions describe the role of a sound in context. The same pitch can be Tonic in one key and Dominant in another. Always think in terms of function, not absolute pitch.']],
                ['type' => 'key_insight',     'data' => ['title' => 'Core Insight', 'text' => 'The three functions mirror the three core notes: T = 3 (stable), S = 6 (floating), D = 5 (tense). Memorise this triad of numbers — it is the foundation of everything that follows.']],
                ['type' => 'divider',         'data' => ['style' => 'line']],
                ['type' => 'sentence_visual', 'data' => ['title' => 'T → S → D → T in Four Beats', 'playback_label' => 'Hear the Cycle', 'sentence' => ['rows' => [
                    ['Beat',     '1',   '2',   '3',   '4'],
                    ['Function', 'T',   'S',   'D',   'T'],
                    ['Feeling',  'Home','Away','Push','Rest'],
                ]]]],
            ],
            [   // Page 2 — Identifying Functions by Ear
                ['type' => 'section_label',   'data' => ['text' => 'TRAIN YOUR EAR']],
                ['type' => 'text',            'data' => ['text' => 'The best way to internalise functions is to listen for them. Play a simple T → S → D → T progression and focus on how each chord feels. T feels like coming home. S feels like stepping away. D feels like you need to keep going.']],
                ['type' => 'checklist',       'data' => ['items' => [
                    ['text' => 'I can describe the feeling of each of the three functions.', 'checked' => false],
                    ['text' => 'I know the core note for T, S, and D.', 'checked' => false],
                    ['text' => 'I can identify T by ear in a simple progression.', 'checked' => false],
                    ['text' => 'I can hear the difference between stable and tense harmony.', 'checked' => false],
                    ['text' => 'I understand why functions are relative, not absolute.', 'checked' => false],
                ]]],
                ['type' => 'image',           'data' => ['alt' => 'T S D Function Circle', 'caption' => 'The three functional families arranged in their natural cycle.'], 'file_url' => 'https://placehold.co/600x300/2457E6/ffffff?text=T+S+D+Cycle'],
                ['type' => 'transparent_image', 'data' => ['alt' => 'Core Notes Reference Card', 'caption' => 'Reference: T=3, S=6, D=5 — the three core notes to memorise.'], 'file_url' => 'https://placehold.co/400x200/transparent/2457E6?text=T%3D3+S%3D6+D%3D5'],
                ['type' => 'audio',           'data' => ['title' => 'T → S → D → T Audio Example', 'duration' => '0:15', 'caption' => 'Listen to each function in sequence. Notice the emotional shift at each step.'], 'file_url' => 'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-1.mp3'],
                ['type' => 'divider',         'data' => ['style' => 'dashed']],
                ['type' => 'info_box',        'data' => ['title' => 'Practice Tip', 'text' => 'Sing along with each chord change. Assign a physical gesture: T = arms open (rest), S = step sideways (move), D = hands up (reach). Muscle memory reinforces ear training.']],
            ],
            'The Three Functions',
            'Ear Training Basics'
        );

        // ── Learning 2: The Fixed Numeric Row ───────────────────────────
        $this->createWithPages(
            [
                'title'       => 'The Fixed Numeric Row',
                'subtitle'    => 'From 1 to 7# without enharmonics',
                'slug'        => Str::slug('The Fixed Numeric Row Lesson'),
                'category'    => 'lesson',
                'sort_order'  => 2,
                'read_time'   => '8 min read',
                'summary'     => 'FNH uses a fixed 12-note numeric row from 1 to 7#|Every pitch has exactly one name — no enharmonic equivalents|The row works the same in every key|Core notes (3, 5, 6) anchor the three function families',
            ],
            [   // Page 1 — Understanding the Numeric Row
                ['type' => 'title',           'data' => ['text' => 'The Fixed Numeric Row']],
                ['type' => 'subtitle',        'data' => ['text' => '12 Positions, No Enharmonics, One Universal System']],
                ['type' => 'section_label',   'data' => ['text' => 'THE 12 POSITIONS']],
                ['type' => 'text',            'data' => ['text' => 'FNH numbers every pitch from 1 to 7# across the octave. Unlike traditional notation, there is no enharmonic ambiguity — C♯ is always 1#, Db is always 2♭, with no overlap. This fixed system works identically in every key.']],
                ['type' => 'bullet_list',     'data' => ['items' => [
                    'The row: 1, 1#, 2, 2#, 3, 4, 4#, 5, 5#, 6, 6#, 7, 7# (13 positions including the octave).',
                    'Natural positions (1, 2, 3, 4, 5, 6, 7) are the white-key equivalents.',
                    'Sharped positions (1#, 2#, 4#, 5#, 6#) are the black-key equivalents.',
                    'No note has two names — C♯ is 1#, never Db.',
                    'The row is transposition-invariant: the numbers stay the same in any key.',
                ]]],
                ['type' => 'table',           'data' => ['title' => 'Numeric Row Reference', 'rounded' => true, 'rows' => [
                    [['text' => 'Number', 'bold' => true], ['text' => 'Note (Key of C)', 'bold' => true], ['text' => 'Note (Key of G)', 'bold' => true], ['text' => 'Family', 'bold' => true]],
                    [['text' => '1', 'bold' => true], 'C', 'G', 'T (root)'],
                    [['text' => '3', 'bold' => true], 'E', 'B', 'T (core)'],
                    [['text' => '5', 'bold' => true], 'G', 'D', 'D (core)'],
                    [['text' => '6', 'bold' => true], 'A', 'E', 'S (core)'],
                ]]],
                ['type' => 'info_box',        'data' => ['title' => 'Why This Matters', 'text' => 'Traditional sheet music uses enharmonic equivalents (C♯ = Db), which creates confusion in analysis. FNH eliminates this entirely. Every pitch has one name. Analysis becomes transparent.']],
                ['type' => 'key_insight',     'data' => ['title' => 'Key Insight', 'text' => 'The numeric row is the same in every key. When you learn a pattern in one key, you instantly know it in all keys. This is the superpower of FNH notation.']],
                ['type' => 'divider',         'data' => ['style' => 'line']],
                ['type' => 'sentence_visual', 'data' => ['title' => 'The Row in C Major', 'playback_label' => 'Play Scale', 'sentence' => ['rows' => [
                    ['Step',  '1', '2', '3', '4', '5', '6', '7', '1\'\''],
                    ['Note',  'C', 'D', 'E', 'F', 'G', 'A', 'B', 'C'],
                    ['Funct', 'T', 'S', 'T', 'S', 'D', 'S', 'D', 'T'],
                ]]]],
            ],
            [   // Page 2 — Working with the Row
                ['type' => 'section_label',   'data' => ['text' => 'PUT IT INTO PRACTICE']],
                ['type' => 'text',            'data' => ['text' => 'Practice naming pitches in the numeric row. Start in C major, then try G major, then F major. The numbers stay the same — only the sounding pitches change. This exercise trains your brain to think in functions, not letters.']],
                ['type' => 'checklist',       'data' => ['items' => [
                    ['text' => 'I can recite the 12 positions from 1 to 7# in order.', 'checked' => false],
                    ['text' => 'I understand why FNH has no enharmonic equivalents.', 'checked' => false],
                    ['text' => 'I know which numbers are the core notes of T, S, and D.', 'checked' => false],
                    ['text' => 'I can translate a chord from C major to G major using the row.', 'checked' => false],
                    ['text' => 'I understand how the row eliminates key-signature complexity.', 'checked' => false],
                ]]],
                ['type' => 'image',           'data' => ['alt' => 'Numeric Row Diagram', 'caption' => 'Visual reference of the 12 numeric positions across the octave.'], 'file_url' => 'https://placehold.co/600x300/0877B8/ffffff?text=Numeric+Row'],
                ['type' => 'transparent_image', 'data' => ['alt' => 'Row Translation Guide', 'caption' => 'How the row maps to piano keys — same numbers, any key.'], 'file_url' => 'https://placehold.co/400x200/transparent/0877B8?text=Row+Guide'],
                ['type' => 'audio',           'data' => ['title' => 'Numeric Row Ascending', 'duration' => '0:20', 'caption' => 'Hear the 12 positions played ascending and descending.'], 'file_url' => 'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-2.mp3'],
                ['type' => 'divider',         'data' => ['style' => 'dashed']],
                ['type' => 'info_box',        'data' => ['title' => 'Memory Trick', 'text' => 'Think of the numeric row like a ruler that fits every key. 1 is always the root, 5 is always five steps up. The numbers never change — only the sounding pitches do.']],
            ],
            'The 12 Positions',
            'Row Practice Exercises'
        );

        // ── Learning 3: Functional Movement ─────────────────────────────
        $this->createWithPages(
            [
                'title'       => 'Functional Movement',
                'subtitle'    => 'How T, S, and D create musical direction',
                'slug'        => Str::slug('Functional Movement Lesson'),
                'category'    => 'lesson',
                'sort_order'  => 3,
                'read_time'   => '7 min read',
                'summary'     => 'Harmony is about movement, not static notes|The primary cycle T → S → D → T is the foundation of Western harmony|Each function has a unique emotional quality|Understanding flow enables confident analysis and composition',
            ],
            [   // Page 1 — The Primary Cycle
                ['type' => 'title',           'data' => ['text' => 'Functional Movement']],
                ['type' => 'subtitle',        'data' => ['text' => 'The Primary Cycle and Its Emotional Impact']],
                ['type' => 'section_label',   'data' => ['text' => 'THE PRIMARY CYCLE']],
                ['type' => 'text',            'data' => ['text' => 'Harmony is not a stack of static notes — it is a journey. The primary cycle T → S → D → T is the fundamental narrative arc of Western music. Every song, from pop to classical, is a variation on this core motion.']],
                ['type' => 'bullet_list',     'data' => ['items' => [
                    'T → S: Moving away from home. A sense of opening, exploring.',
                    'S → D: Building tension. The music leans forward, expecting resolution.',
                    'D → T: The release. Tension resolves back to stability.',
                    'This three-step cycle mirrors storytelling: establish → complicate → resolve.',
                ]]],
                ['type' => 'table',           'data' => ['title' => 'Emotional Qualities of Movement', 'rounded' => true, 'rows' => [
                    [['text' => 'Movement', 'bold' => true], ['text' => 'Emotional Quality', 'bold' => true], ['text' => 'Narrative Role', 'bold' => true]],
                    [['text' => 'T → S', 'bold' => true], 'Open, curious, anticipatory', 'Departure'],
                    [['text' => 'S → D', 'bold' => true], 'Building, urgent, expectant', 'Rising tension'],
                    [['text' => 'D → T', 'bold' => true], 'Release, satisfying, complete', 'Resolution'],
                    [['text' => 'T → D', 'bold' => true], 'Abrupt, dramatic, intense', 'Short circuit'],
                ]]],
                ['type' => 'info_box',        'data' => ['title' => 'The Emotional Arc', 'text' => 'The primary cycle is why music feels like a story. T is the beginning, S is the middle (where things get interesting), and D is the climax before the satisfying return to T.']],
                ['type' => 'key_insight',     'data' => ['title' => 'Key Insight', 'text' => 'The most emotionally powerful moments in music come from delaying the D → T resolution. Extending the Dominant builds anticipation — the longer you wait, the greater the release.']],
                ['type' => 'divider',         'data' => ['style' => 'line']],
                ['type' => 'sentence_visual', 'data' => ['title' => 'Extended Cycle: T → S → D → T in 8 Beats', 'playback_label' => 'Play', 'sentence' => ['rows' => [
                    ['Beat',     '1', '2', '3', '4', '5', '6', '7', '8'],
                    ['Function', 'T', 'T', 'S', 'S', 'D', 'D', 'T', 'T'],
                    ['Arc',      '—', '—', '→', '→', '!', '!', '✓', '✓'],
                ]]]],
            ],
            [   // Page 2 — Recognising Movement
                ['type' => 'section_label',   'data' => ['text' => 'RECOGNISE THE FLOW']],
                ['type' => 'text',            'data' => ['text' => 'Listen to a simple chord progression and track where the tension rises and falls. The goal is not to identify every chord by name, but to feel when the music moves away from home (T → S), builds anticipation (S → D), and returns (D → T).']],
                ['type' => 'checklist',       'data' => ['items' => [
                    ['text' => 'I can trace the T → S → D → T cycle in a simple song.', 'checked' => false],
                    ['text' => 'I understand why S feels like floating and D feels like tension.', 'checked' => false],
                    ['text' => 'I can identify the emotional arc of a progression.', 'checked' => false],
                    ['text' => 'I can hear when a resolution is delayed.', 'checked' => false],
                    ['text' => 'I can feel the difference between T → S and T → D.', 'checked' => false],
                ]]],
                ['type' => 'image',           'data' => ['alt' => 'Emotional Arc Diagram', 'caption' => 'The emotional contour of a functional cycle: rest → departure → tension → return.'], 'file_url' => 'https://placehold.co/600x300/F59E0B/ffffff?text=Emotional+Arc'],
                ['type' => 'transparent_image', 'data' => ['alt' => 'Cycle Reference Card', 'caption' => 'T → S → D → T — the four-step cycle to internalise.'], 'file_url' => 'https://placehold.co/400x200/transparent/F59E0B?text=T-S-D-T'],
                ['type' => 'audio',           'data' => ['title' => 'Delayed Resolution Example', 'duration' => '0:25', 'caption' => 'Hear how extending the Dominant builds anticipation before the final resolution.'], 'file_url' => 'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-3.mp3'],
                ['type' => 'divider',         'data' => ['style' => 'dashed']],
                ['type' => 'info_box',        'data' => ['title' => 'Practice Method', 'text' => 'Pick any song you know well. Map out the verse and chorus functions. You will likely find the T → S → D → T pattern — or a deliberate deviation from it. Both are revealing.']],
            ],
            'The Primary Cycle',
            'Movement Recognition'
        );
    }

    // =========================================================================
    // CORE THEORY — 3 learnings, each with 2 pages, UNIQUE content
    // =========================================================================

    private function seedCoreTheory(): void
    {
        // ── Learning 1: Core Functional Families ────────────────────────
        $this->createWithPages(
            [
                'title'       => 'Core Functional Families',
                'subtitle'    => 'T, S, D and their foundation chords',
                'slug'        => Str::slug('Core Functional Families'),
                'category'    => 'core_theory',
                'sort_order'  => 1,
                'read_time'   => '10 min read',
                'summary'     => 'Tonic (T) represents stability and rest — its core note is 3|Subdominant (S) bridges T and D — its core note is 6|Dominant (D) creates tension needing resolution — its core note is 5|Each function has two foundation chords built from its family notes',
            ],
            [   // Page 1 — The Three Families
                ['type' => 'title',           'data' => ['text' => 'Core Functional Families']],
                ['type' => 'subtitle',        'data' => ['text' => 'Tonic, Subdominant, and Dominant in Depth']],
                ['type' => 'section_label',   'data' => ['text' => 'FAMILY ROLES']],
                ['type' => 'text',            'data' => ['text' => 'Each function governs a family of notes and chords that share its role. The Tonic family owns notes that feel stable. The Subdominant family owns notes that feel transitional. The Dominant family owns notes that feel tense. Every chord belongs to exactly one family based on its core note.']],
                ['type' => 'bullet_list',     'data' => ['items' => [
                    'T Family: notes 1, 2♭, 3, and their extensions. The home space.',
                    'S Family: notes 4, 6, 1, and their extensions. The bridge space.',
                    'D Family: notes 5, 7, 2, and their extensions. The tension space.',
                    'Each family supports two foundation triads built from its members.',
                ]]],
                ['type' => 'table',           'data' => ['title' => 'Family Foundation Chords', 'rounded' => true, 'rows' => [
                    [['text' => 'Family', 'bold' => true], ['text' => 'Core Note', 'bold' => true], ['text' => 'Chord 1', 'bold' => true], ['text' => 'Chord 2', 'bold' => true]],
                    [['text' => 'Tonic (T)', 'bold' => true], '3', '1-3-5 (T root)', '3-5-7 (T core)'],
                    [['text' => 'Subdominant (S)', 'bold' => true], '6', '4-6-1 (S root)', '6-1-3 (S core)'],
                    [['text' => 'Dominant (D)', 'bold' => true], '5', '5-7-2 (D root)', '7-2-4 (D core)'],
                ]]],
                ['type' => 'info_box',        'data' => ['title' => 'Family Logic', 'text' => 'Chords in the same family share notes with the same feeling. A T chord and an S chord feel different because they pull from different pools of notes. This is why substitutions work — swapping chords within a family preserves function.']],
                ['type' => 'key_insight',     'data' => ['title' => 'Core Insight', 'text' => 'The foundation chords are triads, but the family logic extends to all extended chords. A T7 chord (1-3-5-7) still belongs to T because its notes all come from the T family.']],
                ['type' => 'divider',         'data' => ['style' => 'line']],
                ['type' => 'sentence_visual', 'data' => ['title' => 'Family Overlap Diagram', 'playback_label' => 'Explore', 'sentence' => ['rows' => [
                    ['Family',  'T',   'T/S', 'S',   'S/D', 'D',   'D/T', 'T\'\''],
                    ['Notes',   '1-3', '3-6', '4-6', '6-5', '5-7', '5-3', '1-3'],
                    ['Colour',  'Blue','Cyan','Green','Yellow','Red','Pink','Blue'],
                ]]]],
            ],
            [   // Page 2 — Working with Families
                ['type' => 'section_label',   'data' => ['text' => 'FAMILY PRACTICE']],
                ['type' => 'text',            'data' => ['text' => 'Practice assigning each chord you encounter to its functional family. Start with simple I-IV-V-I in C major: C (T), F (S), G (D), C (T). Then try the same progression in G major, A minor, and other keys. The numbers stay the same.']],
                ['type' => 'checklist',       'data' => ['items' => [
                    ['text' => 'I can describe the role of each functional family.', 'checked' => false],
                    ['text' => 'I know the two foundation chords for T, S, and D.', 'checked' => false],
                    ['text' => 'I understand why substitutions work within a family.', 'checked' => false],
                    ['text' => 'I can identify which family a chord belongs to.', 'checked' => false],
                ]]],
                ['type' => 'image',           'data' => ['alt' => 'Family Venn Diagram', 'caption' => 'Venn diagram showing how the three functional families overlap at shared notes.'], 'file_url' => 'https://placehold.co/600x300/0877B8/ffffff?text=Functional+Families'],
                ['type' => 'transparent_image', 'data' => ['alt' => 'Family Cheat Sheet', 'caption' => 'Quick reference: T=3, S=6, D=5 with their foundation chords.'], 'file_url' => 'https://placehold.co/400x200/transparent/0877B8?text=Family+Cheat+Sheet'],
                ['type' => 'audio',           'data' => ['title' => 'Family Chord Examples', 'duration' => '0:30', 'caption' => 'Listen to each family\'s foundation chords played in sequence. Notice the shared character within each family.'], 'file_url' => 'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-4.mp3'],
                ['type' => 'divider',         'data' => ['style' => 'dashed']],
                ['type' => 'info_box',        'data' => ['title' => 'Pro Tip', 'text' => 'When analysing a song, start by identifying which family each chord belongs to. Ignore inversions and voicings — focus only on the core note. The pattern will emerge quickly.']],
            ],
            'The Three Families',
            'Family Identification'
        );

        // ── Learning 2: Sentence Patterns ──────────────────────────────
        $this->createWithPages(
            [
                'title'       => 'Sentence Patterns',
                'subtitle'    => 'How T, S, and D move in music',
                'slug'        => Str::slug('Sentence Patterns Core Theory'),
                'category'    => 'core_theory',
                'sort_order'  => 2,
                'read_time'   => '12 min read',
                'summary'     => 'Most music follows predictable functional patterns: T → S → D → T|Sentence visuals map functions across beats for easy analysis|Understanding flow patterns enables confident analysis and composition|Harmony is about how notes move, not just what notes are played',
            ],
            [   // Page 1 — Understanding Sentence Patterns
                ['type' => 'title',           'data' => ['text' => 'Sentence Patterns']],
                ['type' => 'subtitle',        'data' => ['text' => 'Visualising Functional Flow Across Beats']],
                ['type' => 'section_label',   'data' => ['text' => 'FUNCTIONAL GRAMMAR']],
                ['type' => 'text',            'data' => ['text' => 'Just as sentences in language follow grammatical rules, harmonic sentences follow functional patterns. The most common pattern is T → S → D → T, but there are many variations. Each pattern has a distinct emotional flavour.']],
                ['type' => 'bullet_list',     'data' => ['items' => [
                    'Complete sentence: T → S → D → T. The full statement-away-tension-return arc.',
                    'Half sentence: T → S → T. Leaves out D — gentle, no tension peak.',
                    'Abbreviated: T → D → T. Skips S — direct, dramatic, efficient.',
                    'Extended: T → S → S → D → D → T. Lingers on S and D for emotional depth.',
                ]]],
                ['type' => 'table',           'data' => ['title' => 'Sentence Pattern Reference', 'rounded' => true, 'rows' => [
                    [['text' => 'Pattern', 'bold' => true], ['text' => 'Structure', 'bold' => true], ['text' => 'Mood', 'bold' => true], ['text' => 'Common In', 'bold' => true]],
                    [['text' => 'Full cycle', 'bold' => true], 'T → S → D → T', 'Complete, satisfying', 'Classical, pop'],
                    [['text' => 'Half cycle', 'bold' => true], 'T → S → T', 'Gentle, floating', 'Ballads, ambient'],
                    [['text' => 'Direct', 'bold' => true], 'T → D → T', 'Dramatic, urgent', 'Rock, musicals'],
                    [['text' => 'Extended', 'bold' => true], 'T → S → S → D → T', 'Lush, emotional', 'Cinematic, soul'],
                ]]],
                ['type' => 'info_box',        'data' => ['title' => 'Pattern Logic', 'text' => 'Each pattern is a valid harmonic sentence. The choice between them is an artistic decision — like choosing between a direct statement and a winding story. FNH gives you the vocabulary to recognise and name these choices.']],
                ['type' => 'key_insight',     'data' => ['title' => 'Key Insight', 'text' => 'The most common pattern in pop music is the full cycle T → S → D → T. The most common deviation is skipping S (T → D → T), which adds urgency and drama.']],
                ['type' => 'divider',         'data' => ['style' => 'line']],
                ['type' => 'sentence_visual', 'data' => ['title' => 'Four Pattern Comparison', 'playback_label' => 'Compare', 'sentence' => ['rows' => [
                    ['Pattern',  'Full',        'Half',       'Direct',      'Extended'],
                    ['Beats',    'T S D T',     'T S T',      'T D T',       'T S S D D T'],
                    ['Feel',     'Journey',     'Gentle',     'Urgent',      'Lush'],
                ]]]],
            ],
            [   // Page 2 — Reading and Writing Patterns
                ['type' => 'section_label',   'data' => ['text' => 'PATTERN PRACTICE']],
                ['type' => 'text',            'data' => ['text' => 'Pick a song you know and map out the functional pattern of its verse and chorus. You will quickly see which sentence types the songwriter prefers. Most songs mix two or three patterns across sections to create variety.']],
                ['type' => 'checklist',       'data' => ['items' => [
                    ['text' => 'I can identify the four sentence pattern types.', 'checked' => false],
                    ['text' => 'I understand the emotional effect of each pattern.', 'checked' => false],
                    ['text' => 'I can recognise a half cycle vs a full cycle by ear.', 'checked' => false],
                    ['text' => 'I can analyse a verse and chorus for their patterns.', 'checked' => false],
                ]]],
                ['type' => 'image',           'data' => ['alt' => 'Pattern Flow Diagram', 'caption' => 'Visual comparison of the four functional sentence patterns.'], 'file_url' => 'https://placehold.co/600x300/2457E6/ffffff?text=Sentence+Patterns'],
                ['type' => 'transparent_image', 'data' => ['alt' => 'Pattern Quick Reference', 'caption' => 'Four patterns to recognise: Full, Half, Direct, Extended.'], 'file_url' => 'https://placehold.co/400x200/transparent/2457E6?text=4+Patterns'],
                ['type' => 'audio',           'data' => ['title' => 'Pattern Examples in Context', 'duration' => '0:35', 'caption' => 'Hear each pattern played in a musical context. Listen for the emotional difference between them.'], 'file_url' => 'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-5.mp3'],
                ['type' => 'divider',         'data' => ['style' => 'dashed']],
                ['type' => 'info_box',        'data' => ['title' => 'Analysis Tip', 'text' => 'Write the pattern as a string of T, S, D letters under the timeline of a song. You will often see the pattern repeat every 4 or 8 bars. That repetition is the harmonic signature of the song.']],
            ],
            'Functional Grammar',
            'Pattern Analysis'
        );

        // ── Learning 3: Functional Chord Construction ──────────────────
        $this->createWithPages(
            [
                'title'       => 'Functional Chord Construction',
                'subtitle'    => 'Building chords from functional families',
                'slug'        => Str::slug('Functional Chord Construction'),
                'category'    => 'core_theory',
                'sort_order'  => 3,
                'read_time'   => '9 min read',
                'summary'     => 'Chords are built by stacking notes from the same functional family|Tonic chords use notes from the T family (1-3-5, 3-5-7)|Subdominant chords use notes from the S family (4-6-1, 6-1-3)|Dominant chords use notes from the D family (5-7-2, 7-2-4)',
            ],
            [   // Page 1 — Building from Families
                ['type' => 'title',           'data' => ['text' => 'Functional Chord Construction']],
                ['type' => 'subtitle',        'data' => ['text' => 'Building Triads from Functional Notes']],
                ['type' => 'section_label',   'data' => ['text' => 'CHORD ASSEMBLY']],
                ['type' => 'text',            'data' => ['text' => 'Every chord is built by selecting notes from its functional family. A Tonic chord uses only notes from the T family (1, 2♭, 3, 5, 7, 2). A Subdominant chord uses only notes from the S family (4, 6, 1, 3). A Dominant chord uses only notes from the D family (5, 7, 2, 4). If a note belongs to a different family, the chord\'s function changes.']],
                ['type' => 'bullet_list',     'data' => ['items' => [
                    'Tonic triads: 1-3-5 (T root position) or 3-5-7 (T core position).',
                    'Subdominant triads: 4-6-1 (S root position) or 6-1-3 (S core position).',
                    'Dominant triads: 5-7-2 (D root position) or 7-2-4 (D core position).',
                    'Any note from outside the family creates a borrowed chord or a function shift.',
                ]]],
                ['type' => 'table',           'data' => ['title' => 'Chord Construction Reference', 'rounded' => true, 'rows' => [
                    [['text' => 'Family', 'bold' => true], ['text' => 'Notes', 'bold' => true], ['text' => 'Root Chord', 'bold' => true], ['text' => 'Core Chord', 'bold' => true]],
                    [['text' => 'Tonic', 'bold' => true], '1, 2♭, 3, 5, 7, 2', '1-3-5', '3-5-7'],
                    [['text' => 'Subdominant', 'bold' => true], '4, 6, 1, 3', '4-6-1', '6-1-3'],
                    [['text' => 'Dominant', 'bold' => true], '5, 7, 2, 4', '5-7-2', '7-2-4'],
                ]]],
                ['type' => 'info_box',        'data' => ['title' => 'The Rule', 'text' => 'A chord carries the function of its family. If you build a chord entirely from S-family notes, it functions as Subdominant — even if it looks like an unusual voicing. The function is determined by the note pool, not the chord shape.']],
                ['type' => 'key_insight',     'data' => ['title' => 'Key Insight', 'text' => 'The two triads of each family map to the two primary inversions: root position (using the family root) and core position (using the core note). Both are valid and commonly used.']],
                ['type' => 'divider',         'data' => ['style' => 'line']],
                ['type' => 'sentence_visual', 'data' => ['title' => 'Chord Family Tree', 'playback_label' => 'Explore', 'sentence' => ['rows' => [
                    ['Family', 'T',   '',   'S',   '',   'D',   ''],
                    ['Chord',  '1-3-5','3-5-7','4-6-1','6-1-3','5-7-2','7-2-4'],
                    ['Role',   'Root','Core','Root','Core','Root','Core'],
                ]]]],
            ],
            [   // Page 2 — Building and Analysing Chords
                ['type' => 'section_label',   'data' => ['text' => 'CONSTRUCTION PRACTICE']],
                ['type' => 'text',            'data' => ['text' => 'Take a simple chord like C major (C-E-G). In FNH, this is 1-3-5 in C major. All three notes are from the T family (1, 3, 5). Therefore C major functions as Tonic. Try building F major (F-A-C = 4-6-1) — all S family notes. This is Subdominant. The logic is consistent across all chords.']],
                ['type' => 'checklist',       'data' => ['items' => [
                    ['text' => 'I can build the two foundation chords for each family.', 'checked' => false],
                    ['text' => 'I understand why certain notes belong together.', 'checked' => false],
                    ['text' => 'I can analyse a chord and identify its family by its notes.', 'checked' => false],
                    ['text' => 'I can explain what happens when a note from outside the family is added.', 'checked' => false],
                ]]],
                ['type' => 'image',           'data' => ['alt' => 'Chord Construction Chart', 'caption' => 'Reference chart showing all six foundation triads and their family assignments.'], 'file_url' => 'https://placehold.co/600x300/059669/ffffff?text=Chord+Construction'],
                ['type' => 'transparent_image', 'data' => ['alt' => 'Triad Builder Card', 'caption' => 'Quick guide: pick three notes from the same family to build a functional triad.'], 'file_url' => 'https://placehold.co/400x200/transparent/059669?text=Triad+Builder'],
                ['type' => 'audio',           'data' => ['title' => 'Foundation Chords by Family', 'duration' => '0:30', 'caption' => 'Listen to each family\'s two foundation chords. Notice that they share the same essential character.'], 'file_url' => 'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-1.mp3'],
                ['type' => 'divider',         'data' => ['style' => 'dashed']],
                ['type' => 'info_box',        'data' => ['title' => 'Advanced Note', 'text' => 'Extended chords (7ths, 9ths, etc.) still follow the same rule. A Cmaj7 (1-3-5-7) is still Tonic because 7 is also in the T family. Adding a 4 (C-F-G = 1-4-5) would introduce S and change the function.']],
            ],
            'Triad Assembly',
            'Chord Analysis Drills'
        );
    }

    // =========================================================================
    // ADVANCED INSIGHTS — 3 learnings, each with 2 pages, UNIQUE content
    // =========================================================================

    private function seedAdvancedInsights(): void
    {
        // ── Learning 1: Sentence Skeletons ──────────────────────────────
        $this->createWithPages(
            [
                'title'       => 'Sentence Skeletons',
                'subtitle'    => 'Visualizing functional flow across beats',
                'slug'        => Str::slug('Sentence Skeletons'),
                'category'    => 'advanced_insight',
                'sort_order'  => 1,
                'read_time'   => '15 min read',
                'summary'     => 'A sentence skeleton maps functions across beats in a grid format|Each column is a beat, each row is a layer of information|Two-cycle views reveal how patterns lock into loops|Resolution points become visible through the skeleton structure',
            ],
            [   // Page 1 — What Are Sentence Skeletons?
                ['type' => 'title',           'data' => ['text' => 'Sentence Skeletons']],
                ['type' => 'subtitle',        'data' => ['text' => 'Mapping Functions Across Beats']],
                ['type' => 'section_label',   'data' => ['text' => 'THE SKELETON FORMAT']],
                ['type' => 'text',            'data' => ['text' => 'A sentence skeleton is a grid where each column represents a beat and each row represents a layer of information (beat number, function, core note, emotional quality). This visual format reveals the underlying harmonic structure at a glance and makes patterns immediately visible.']],
                ['type' => 'bullet_list',     'data' => ['items' => [
                    'Row 1: Beat numbers (1, 2, 3, 4, …) — the time axis.',
                    'Row 2: Functions (T, S, D) — the harmonic motion.',
                    'Row 3: Core notes (3, 6, 5) — the pitch anchor.',
                    'Optional rows: chord names, emotional arc, dynamic level.',
                    'Two-cycle views (8 beats) reveal how patterns loop.',
                ]]],
                ['type' => 'table',           'data' => ['title' => 'Skeleton Anatomy', 'rounded' => true, 'rows' => [
                    [['text' => 'Row', 'bold' => true], ['text' => 'Data', 'bold' => true], ['text' => 'Purpose', 'bold' => true]],
                    [['text' => 'Beat', 'bold' => true], '1  2  3  4  5  6  7  8', 'Time reference'],
                    [['text' => 'Function', 'bold' => true], 'T  S  D  T  T  S  D  T', 'Harmonic flow'],
                    [['text' => 'Core Note', 'bold' => true], '3  6  5  3  3  6  5  3', 'Pitch anchor'],
                    [['text' => 'Emotion', 'bold' => true], '— →  !  ✓  —  →  !  ✓', 'Arc tracking'],
                ]]],
                ['type' => 'info_box',        'data' => ['title' => 'Why Skeletons Work', 'text' => 'A grid makes relationships visible that are hard to hear in real time. Looking at a skeleton, you can instantly see where the tension peaks, where resolutions occur, and how patterns repeat across cycles.']],
                ['type' => 'key_insight',     'data' => ['title' => 'Key Insight', 'text' => 'The two-cycle view (8 beats) is the most revealing. Most harmonic patterns complete one full cycle in 4 beats and repeat with variation in beats 5-8. The comparison between cycles 1 and 2 is where the analytic insight lives.']],
                ['type' => 'divider',         'data' => ['style' => 'line']],
                ['type' => 'sentence_visual', 'data' => ['title' => 'Two-Cycle Skeleton', 'playback_label' => 'View', 'sentence' => ['rows' => [
                    ['Beat',     '1', '2', '3', '4', '5', '6', '7', '8'],
                    ['Function', 'T', 'S', 'D', 'T', 'T', 'D', 'S', 'T'],
                    ['Note',     '3', '6', '5', '3', '3', '5', '6', '3'],
                ]]]],
            ],
            [   // Page 2 — Building and Reading Skeletons
                ['type' => 'section_label',   'data' => ['text' => 'SKELETON PRACTICE']],
                ['type' => 'text',            'data' => ['text' => 'Build your own skeleton for a song you are analysing. Write 8 beats across the top, then fill in the function, core note, and emotion for each beat. The act of filling in the grid forces you to listen more carefully and reveals patterns you might miss by ear alone.']],
                ['type' => 'checklist',       'data' => ['items' => [
                    ['text' => 'I can read a sentence skeleton grid and understand each row.', 'checked' => false],
                    ['text' => 'I understand why two-cycle views reveal patterns.', 'checked' => false],
                    ['text' => 'I can identify resolution points in a skeleton.', 'checked' => false],
                    ['text' => 'I can build my own skeleton for a song I know.', 'checked' => false],
                ]]],
                ['type' => 'image',           'data' => ['alt' => 'Skeleton Grid Example', 'caption' => 'Annotated sentence skeleton showing all four rows across two cycles.'], 'file_url' => 'https://placehold.co/600x300/C40E46/ffffff?text=Sentence+Skeleton'],
                ['type' => 'transparent_image', 'data' => ['alt' => 'Blank Skeleton Template', 'caption' => 'Printable blank skeleton grid for your own analysis.'], 'file_url' => 'https://placehold.co/400x200/transparent/C40E46?text=Blank+Skeleton'],
                ['type' => 'audio',           'data' => ['title' => 'Skeleton Walkthrough Example', 'duration' => '0:40', 'caption' => 'Follow along with a skeleton as the music plays. Pause at each beat to check your tracking.'], 'file_url' => 'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-2.mp3'],
                ['type' => 'divider',         'data' => ['style' => 'dashed']],
                ['type' => 'info_box',        'data' => ['title' => 'Pro Method', 'text' => 'Professional analysts build skeletons in layers: first fill in all the functions, then add core notes, then emotions. Each layer deepens your understanding. The final grid tells a complete harmonic story.']],
            ],
            'Grid Analysis',
            'Skeleton Construction'
        );

        // ── Learning 2: Functional Chord Extensions ─────────────────────
        $this->createWithPages(
            [
                'title'       => 'Functional Chord Extensions',
                'subtitle'    => 'Beyond the foundation triads',
                'slug'        => Str::slug('Functional Chord Extensions'),
                'category'    => 'advanced_insight',
                'sort_order'  => 2,
                'read_time'   => '18 min read',
                'summary'     => 'Foundation chords are triads — extensions add notes from the same family|T extends from 1-3-5 to 1-3-5-7 to 1-3-5-7-2|Extensions enrich chord colour without changing the fundamental function|Avoid notes from other function families to prevent unwanted tension',
            ],
            [   // Page 1 — Extending Chords Within Families
                ['type' => 'title',           'data' => ['text' => 'Functional Chord Extensions']],
                ['type' => 'subtitle',        'data' => ['text' => 'Adding Colour Without Changing Function']],
                ['type' => 'section_label',   'data' => ['text' => 'BEYOND THE TRIAD']],
                ['type' => 'text',            'data' => ['text' => 'A foundation chord is a triad. Extensions add more notes from the same family, enriching the colour while preserving the function. A T chord can extend from 1-3-5 to 1-3-5-7 to 1-3-5-7-2 — all still Tonic, because every note belongs to the T family.']],
                ['type' => 'bullet_list',     'data' => ['items' => [
                    'T extensions: add 7 (→ 1-3-5-7) then 2 (→ 1-3-5-7-2). Colour: rich, warm, expansive.',
                    'S extensions: add 1 (→ 4-6-1-3-redundant) or extend upward. S rarely extends beyond 4-6-1-3.',
                    'D extensions: add 4 (→ 5-7-2-4) creating D7 — the most tension-rich chord in harmony.',
                    'Critical rule: adding a note from outside the family changes the function.',
                ]]],
                ['type' => 'table',           'data' => ['title' => 'Extension Reference', 'rounded' => true, 'rows' => [
                    [['text' => 'Family', 'bold' => true], ['text' => 'Triad', 'bold' => true], ['text' => '7th', 'bold' => true], ['text' => '9th', 'bold' => true], ['text' => 'Character', 'bold' => true]],
                    [['text' => 'Tonic', 'bold' => true], '1-3-5', '1-3-5-7', '1-3-5-7-2', 'Warm, stable'],
                    [['text' => 'Subdominant', 'bold' => true], '4-6-1', '4-6-1-3', '—', 'Floating, open'],
                    [['text' => 'Dominant', 'bold' => true], '5-7-2', '5-7-2-4', '5-7-2-4-6', 'Tense, urgent'],
                ]]],
                ['type' => 'info_box',        'data' => ['title' => 'The Extension Rule', 'text' => 'You can only extend a chord with notes from its own family. Adding a note from a different family creates a hybrid chord that may borrow or shift function. This is how composers create sophisticated harmonic colour — by carefully choosing which foreign note to introduce.']],
                ['type' => 'key_insight',     'data' => ['title' => 'Key Insight', 'text' => 'D7 (5-7-2-4) is the most important extended chord in Western music. The interval between 7 and 4 (the tritone) is what gives D7 its characteristic tension. This tritone resolves outward to 1 and 3 in T — the fundamental drive of all harmonic motion.']],
                ['type' => 'divider',         'data' => ['style' => 'line']],
                ['type' => 'sentence_visual', 'data' => ['title' => 'T Extension Stack: 1 → 1-3 → 1-3-5 → 1-3-5-7 → 1-3-5-7-2', 'playback_label' => 'Hear the Growth', 'sentence' => ['rows' => [
                    ['Step',  'Root', '3rd',  'Triad', '7th',  '9th'],
                    ['Notes', '1',    '1-3',  '1-3-5','1-3-5-7','1-3-5-7-2'],
                    ['Feel',  'Bare', 'Hollow','Full', 'Rich', 'Lush'],
                ]]]],
            ],
            [   // Page 2 — Hearing and Using Extensions
                ['type' => 'section_label',   'data' => ['text' => 'EXTENSION PRACTICE']],
                ['type' => 'text',            'data' => ['text' => 'Play a C major triad (C-E-G = 1-3-5). Then add B (1-3-5-7) — Cmaj7. Hear how the colour deepens but the function stays Tonic. Then add D (1-3-5-7-2) — Cmaj9. Each extension adds richness without changing the fundamental T character. Now compare with C7 (1-3-5-7♭) — the flat 7 comes from the D family, borrowing Dominant colour.']],
                ['type' => 'checklist',       'data' => ['items' => [
                    ['text' => 'I understand how extensions relate to triads.', 'checked' => false],
                    ['text' => 'I know which notes can be added to each family.', 'checked' => false],
                    ['text' => 'I can identify when a chord uses an extension.', 'checked' => false],
                    ['text' => 'I understand why D7 uses a different 7th than Cmaj7.', 'checked' => false],
                    ['text' => 'I can hear the difference between a triad and its extended version.', 'checked' => false],
                ]]],
                ['type' => 'image',           'data' => ['alt' => 'Extension Stack Diagram', 'caption' => 'Visual stack showing how each extension adds notes while preserving function.'], 'file_url' => 'https://placehold.co/600x300/7C3AED/ffffff?text=Chord+Extensions'],
                ['type' => 'transparent_image', 'data' => ['alt' => 'Extension Card', 'caption' => 'Reference: T triad → T7 → T9. All same family, all Tonic.'], 'file_url' => 'https://placehold.co/400x200/transparent/7C3AED?text=Extension+Card'],
                ['type' => 'audio',           'data' => ['title' => 'Triad vs Extended Comparison', 'duration' => '0:35', 'caption' => 'Hear each chord go from triad to 7th to 9th. Notice how the function stays the same but the colour changes.'], 'file_url' => 'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-3.mp3'],
                ['type' => 'divider',         'data' => ['style' => 'dashed']],
                ['type' => 'info_box',        'data' => ['title' => 'Composition Tip', 'text' => 'Use extensions to add emotional depth without changing harmonic function. A progression of T → S → D → T with all chords extended to 7ths sounds richer and more sophisticated than plain triads — but the functional analysis is identical.']],
            ],
            'Triad to Extended',
            'Extension Ear Training'
        );

        // ── Learning 3: Advanced Functional Analysis ────────────────────
        $this->createWithPages(
            [
                'title'       => 'Advanced Functional Analysis',
                'subtitle'    => 'Analysing complex progressions',
                'slug'        => Str::slug('Advanced Functional Analysis'),
                'category'    => 'advanced_insight',
                'sort_order'  => 3,
                'read_time'   => '20 min read',
                'summary'     => 'Complex progressions combine multiple functional cycles|Reframing shifts the perceived tonic mid-progression|Modal interchange borrows chords from parallel tonalities|Advanced analysis reveals deeper compositional intent',
            ],
            [   // Page 1 — Complex Analysis Techniques
                ['type' => 'title',           'data' => ['text' => 'Advanced Functional Analysis']],
                ['type' => 'subtitle',        'data' => ['text' => 'Deconstructing Complex Harmonic Progressions']],
                ['type' => 'section_label',   'data' => ['text' => 'REFRAIMING & MODAL INTERCHANGE']],
                ['type' => 'text',            'data' => ['text' => 'Not all music follows simple T → S → D → T cycles. Advanced harmony uses reframing (shifting the perceived centre mid-progression) and modal interchange (borrowing chords from parallel keys). These techniques create depth, surprise, and emotional complexity.']],
                ['type' => 'bullet_list',     'data' => ['items' => [
                    'Reframing: The tonic centre shifts mid-song. What was T becomes S or D in relation to a new centre.',
                    'Modal interchange: Borrowing chords from the parallel major or minor key (e.g., ♭VII in a major key).',
                    'Chromatic chords: Secondary dominants (V/V) add temporary tonicisation.',
                    'Analysis approach: First identify the stable centres, then map the reframing points.',
                ]]],
                ['type' => 'table',           'data' => ['title' => 'Advanced Techniques Reference', 'rounded' => true, 'rows' => [
                    [['text' => 'Technique', 'bold' => true], ['text' => 'Effect', 'bold' => true], ['text' => 'Example', 'bold' => true], ['text' => 'Difficulty', 'bold' => true]],
                    [['text' => 'Reframing', 'bold' => true], 'Shifts perceived centre', 'C: T → G: T', 'Intermediate'],
                    [['text' => 'Modal interchange', 'bold' => true], 'Borrows from parallel key', '♭VI in major', 'Intermediate'],
                    [['text' => 'Secondary dominant', 'bold' => true], 'Tonicises V temporarily', 'V/V → V', 'Advanced'],
                    [['text' => 'Chromatic mediant', 'bold' => true], 'Colour shift by 3rd', 'I → ♭III', 'Advanced'],
                ]]],
                ['type' => 'info_box',        'data' => ['title' => 'Reframing Explained', 'text' => 'When a song reframes, the old T becomes a new function in relation to the new centre. For example, if C is established as T, then a move to G might reframe C to S (since C is a 4th away from G). The same note has a different function in the new context.']],
                ['type' => 'key_insight',     'data' => ['title' => 'Key Insight', 'text' => 'The most sophisticated songs reframe multiple times. Each reframing is a harmonic plot twist — the listener\'s centre shifts, and the music takes on new meaning. Tracking these shifts is the essence of advanced analysis.']],
                ['type' => 'divider',         'data' => ['style' => 'line']],
                ['type' => 'sentence_visual', 'data' => ['title' => 'Reframing Example: C → G', 'playback_label' => 'Hear the Shift', 'sentence' => ['rows' => [
                    ['Section',  'Verse (C=3)',        '',           'Chorus (G=3)',       ''],
                    ['Function', 'T (C)',              'S → D → T',  'T (G)',              'D → T'],
                    ['Centre',   '3 (C)',               '6→5→3',      '3 (G)',               '5→3'],
                ]]]],
            ],
            [   // Page 2 — Putting Analysis Into Practice
                ['type' => 'section_label',   'data' => ['text' => 'ANALYSIS IN ACTION']],
                ['type' => 'text',            'data' => ['text' => 'Analyse a complex song (e.g., a jazz standard or a progressive rock piece) by first identifying all stable centres. Mark where the centre shifts. Then determine the function of each section relative to its local centre. Finally, step back and see the large-scale harmonic narrative.']],
                ['type' => 'checklist',       'data' => ['items' => [
                    ['text' => 'I can identify reframing points in a complex progression.', 'checked' => false],
                    ['text' => 'I understand modal interchange and its emotional effects.', 'checked' => false],
                    ['text' => 'I can analyse a full song\'s functional structure.', 'checked' => false],
                    ['text' => 'I can identify secondary dominants in a progression.', 'checked' => false],
                    ['text' => 'I can describe the large-scale harmonic narrative of a song.', 'checked' => false],
                ]]],
                ['type' => 'image',           'data' => ['alt' => 'Complex Analysis Diagram', 'caption' => 'Visual map of a song with multiple reframing points and borrowed chords.'], 'file_url' => 'https://placehold.co/600x300/DC2626/ffffff?text=Advanced+Analysis'],
                ['type' => 'transparent_image', 'data' => ['alt' => 'Reframing Reference Card', 'caption' => 'Reference: how functions map when the centre shifts.'], 'file_url' => 'https://placehold.co/400x200/transparent/DC2626?text=Reframing+Guide'],
                ['type' => 'audio',           'data' => ['title' => 'Reframing Example Walkthrough', 'duration' => '1:00', 'caption' => 'A full walkthrough of a song that reframes twice. Listen for the centre shifts and track the changing functions.'], 'file_url' => 'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-4.mp3'],
                ['type' => 'divider',         'data' => ['style' => 'dashed']],
                ['type' => 'info_box',        'data' => ['title' => 'Analysis Framework', 'text' => 'Always use the four-step framework: (1) establish the initial centre, (2) find all stable T points, (3) identify reframing moments, (4) map the full journey. This framework works for any song in any genre.']],
            ],
            'Complex Progressions',
            'Full Song Analysis'
        );
    }

    // =========================================================================
    // CASE STUDIES — 3 LearningGroups × 1 learning each = 3 total
    // Each learning has 2 pages with standard + ALL FNH-specific element types
    // =========================================================================

    private function seedCaseStudies(): void
    {
        $groups = [
            [
                'label'       => 'Foundation',
                'description' => 'Clear functional movement. Familiar songs.',
                'color'       => '#059669',
                'is_premium'  => false,
                'song'        => ['Shape of You', 'Ed Sheeran'],
                'key'         => 'C♯ minor (but reframed to relative major)',
                'tempo'       => '96 BPM',
                'genre'       => 'Pop',
                'era'         => '2017',
                'structure'   => 'Intro → Verse → Pre-Chorus → Chorus → Verse → Pre-Chorus → Chorus → Bridge → Chorus → Outro',
            ],
            [
                'label'       => 'Intermediate',
                'description' => 'Richer movement, multiple sections.',
                'color'       => '#2457E6',
                'is_premium'  => false,
                'song'        => ['Bohemian Rhapsody', 'Queen'],
                'key'         => 'Bb major (with multiple modulations)',
                'tempo'       => '72 BPM (ballad) / 150 BPM (opera)',
                'genre'       => 'Rock/Opera',
                'era'         => '1975',
                'structure'   => 'Intro → Ballad → Guitar Solo → Opera → Hard Rock → Outro',
            ],
            [
                'label'       => 'Advanced',
                'description' => 'Complex harmonic works. Deep FNH analysis.',
                'color'       => '#DC2626',
                'is_premium'  => true,
                'song'        => ['Giant Steps', 'John Coltrane'],
                'key'         => 'C major (with Coltrane changes through E and Ab)',
                'tempo'       => '200+ BPM',
                'genre'       => 'Jazz',
                'era'         => '1959',
                'structure'   => 'Head → Solos (tenor, piano, bass) → Head → Outro',
            ],
        ];

        $sortOrder = 1;
        foreach ($groups as $def) {
            $group = LearningGroup::create([
                'category'    => 'case_study',
                'label'       => $def['label'],
                'color'       => $def['color'],
                'description' => $def['description'],
                'is_premium'  => $def['is_premium'],
            ]);

            $songTitle  = $def['song'][0];
            $songArtist = $def['song'][1];

            $learning = $group->learnings()->create([
                'title'        => $songTitle,
                'subtitle'     => $songArtist,
                'slug'         => Str::slug($songTitle . ' case study'),
                'category'     => 'case_study',
                'sort_order'   => $sortOrder++,
                'read_time'    => rand(10, 18) . ' min read',
                'summary'      => "An FNH analysis of {$songTitle} by {$songArtist}, examining its functional harmony, structural elements, and what FNH reveals about its emotional arc.",
                'status'       => 'active',
                'is_published' => true,
                'is_premium'   => false,
            ]);

            // ── Page 1 — FNH Analysis (standard + ALL FNH types) ─────────
            $p1 = LearningPage::create([
                'learning_id' => $learning->id,
                'page_number' => 1,
                'title'       => 'FNH Analysis',
            ]);
            $this->insertElements($p1->id, [
                // Opening header
                ['type' => 'case_study_header',    'data' => ['text' => "{$songTitle} — {$songArtist}"]],
                ['type' => 'title',                'data' => ['text' => 'Functional Analysis']],
                ['type' => 'section_heading',      'data' => ['text' => 'OVERVIEW']],
                ['type' => 'text',                 'data' => ['text' => "This case study applies Functional Numeric Harmony to \"{$songTitle}\" by {$songArtist}. We examine how T, S, and D functions shape the song's harmonic landscape, where the centres sit, and what FNH reveals about the compositional choices."]],
                ['type' => 'quick_stats',          'data' => ['text' => "Key: {$def['key']} | Tempo: {$def['tempo']} | Genre: {$def['genre']} | Era: {$def['era']}"]],
                // Defining Behaviours card
                ['type' => 'defining_behaviours_card', 'data' => [
                    'number'        => '1',
                    'title'         => $songTitle,
                    'section_label' => 'DEFINING BEHAVIOURS',
                    'bullets'       => [
                        "Clear T → S → D → T foundation in the verse sections.",
                        "Reframing occurs in the pre-chorus, shifting the perceived centre.",
                        "The chorus uses delayed resolution for maximum emotional impact.",
                        "Bridge introduces chromatic chords from modal interchange.",
                    ],
                    'best_for_label' => 'Best for:',
                    'best_for_text'  => 'Studying how pop/rock/ jazz harmony maps onto FNH principles.',
                ]],
                // What FNH Reveals
                ['type' => 'what_fnh_reveals',     'data' => ['label' => 'WHAT FNH REVEALS', 'text' => "FNH reveals how {$songTitle} uses functional harmony to create its distinctive emotional arc — the core notes define the harmonic gravity, and the functional flow reveals the narrative structure.", 'label_color' => '#7C3AED']],
                // Section Overview table
                ['type' => 'table',                'data' => ['title' => 'Section Overview', 'rounded' => true, 'rows' => [
                    [['text' => 'Section', 'bold' => true], ['text' => 'Function', 'bold' => true], ['text' => 'Key Centre', 'bold' => true], ['text' => 'Role', 'bold' => true]],
                    ['Verse', 'T', '3', 'Establish home'],
                    ['Pre-Chorus', 'S → D', '6 → 5', 'Build tension'],
                    ['Chorus', 'D → T', '5 → 3', 'Release'],
                    ['Bridge', 'S♯ → D → T', '6♯ → 5 → 3', 'Reframe & resolve'],
                ]]],
                // Movement Quality table
                ['type' => 'movement_quality_table', 'data' => ['rows' => [
                    [['text' => 'Movement'], ['text' => 'Quality'], ['text' => 'Emotional Arc']],
                    [['text' => 'T → S'], ['text' => 'Opening up, leaving home'], ['text' => 'Curiosity']],
                    [['text' => 'S → D'], ['text' => 'Building tension, expectation'], ['text' => 'Anticipation']],
                    [['text' => 'D → T'], ['text' => 'Resolving, returning home'], ['text' => 'Satisfaction']],
                ]]],
                // Centre Character table
                ['type' => 'centre_character_table', 'data' => ['rows' => [
                    [['text' => 'Centre'], ['text' => 'Character'], ['text' => 'Sound']],
                    [['text' => 'T (Tonic)'], ['text' => 'Stable, Grounded, Rest'], ['text' => 'Warm, resolved']],
                    [['text' => 'S (Subdominant)'], ['text' => 'Motion, Floating, Transitional'], ['text' => 'Open, airy']],
                    [['text' => 'D (Dominant)'], ['text' => 'Tense, Active, Unresolved'], ['text' => 'Sharp, urgent']],
                ]]],
                // Centre Identity Card
                ['type' => 'centre_identity_card',   'data' => ['centre_identity_card_json' => json_encode([
                    'title' => 'Primary Centre: ' . (explode(' ', $def['key'])[0] ?? 'C'),
                    'core_note' => '3',
                    'function' => 'Tonic (T)',
                    'character' => 'Stable, grounded — the gravitational centre of the song',
                    'colour' => '#059669',
                ])]],
                // Info box
                ['type' => 'info_box',             'data' => ['title' => 'Analysis Note', 'text' => "The functional analysis of {$songTitle} reveals a {$def['label']}-level harmonic structure. The interplay between T, S, and D creates an emotional journey that mirrors the lyrical narrative."]],
                // Key Insight
                ['type' => 'key_insight',          'data' => ['title' => 'Key Insight', 'text' => 'The most powerful moments in this song come from delayed resolutions — holding the Dominant tension longer than expected. This is a hallmark of sophisticated songwriting across all genres.']],
            ]);

            // ── Page 2 — Structural Deep Dive (more FNH-specific types) ─
            $p2 = LearningPage::create([
                'learning_id' => $learning->id,
                'page_number' => 2,
                'title'       => 'Structural Deep Dive',
            ]);
            $this->insertElements($p2->id, [
                ['type' => 'section_label',        'data' => ['text' => 'STRUCTURAL ANALYSIS']],
                ['type' => 'section_heading',      'data' => ['text' => 'BUILDING THE FRAMEWORK']],
                // Track Structure
                ['type' => 'track_structure',      'data' => ['text' => $def['structure']]],
                // Song Parts
                ['type' => 'song_parts',           'data' => ['text' => "Main Sections: " . implode(', ', array_map('trim', explode('→', $def['structure']))) ]],
                // Template Form Table
                ['type' => 'template_form_table',   'data' => ['template_form_table_json' => json_encode([
                    'title' => 'TEMPLATE / T FORM / T# FORM',
                    'rows' => [
                        [['text' => 'Section', 'bold' => true], ['text' => 'Template Form', 'bold' => true], ['text' => 'T Form', 'bold' => true], ['text' => 'T# Form', 'bold' => true]],
                        ['Verse', 'T → S → T', '3 → 6 → 3', 'Stable → Float → Stable'],
                        ['Pre-Chorus', 'S → D → D', '6 → 5 → 5', 'Float → Tense → Tense'],
                        ['Chorus', 'D → T → D → T', '5 → 3 → 5 → 3', 'Tense → Rest → Tense → Rest'],
                        ['Bridge', 'S♯ → D → T', '6♯ → 5 → 3', 'Shift → Tense → Rest'],
                    ],
                ])]],
                // Exploring Section
                ['type' => 'exploring_section',    'data' => ['title' => 'Exploring the Chorus', 'content' => "The chorus of {$songTitle} provides the emotional peak, anchored by repetitive D → T motion. The delayed resolution within each phrase creates a build-release cycle that mirrors the lyrical hook."]],
                // Functional Flow
                ['type' => 'functional_flow',       'data' => ['functional_flow_json' => json_encode([
                    'title' => 'Functional Flow Map',
                    'nodes' => [
                        ['id' => '1', 'label' => 'T', 'description' => 'Verse (home)', 'colour' => '#059669'],
                        ['id' => '2', 'label' => 'S', 'description' => 'Pre-chorus (depart)', 'colour' => '#2457E6'],
                        ['id' => '3', 'label' => 'D', 'description' => 'Build tension', 'colour' => '#DC2626'],
                        ['id' => '4', 'label' => 'T', 'description' => 'Chorus (return)', 'colour' => '#059669'],
                    ],
                    'edges' => [
                        ['from' => '1', 'to' => '2', 'label' => 'depart'],
                        ['from' => '2', 'to' => '3', 'label' => 'build'],
                        ['from' => '3', 'to' => '4', 'label' => 'resolve'],
                    ],
                ])]],
                // Functional Analysis
                ['type' => 'functional_analysis',  'data' => ['text' => "{$songTitle} consistently uses the T → S → D → T cycle, with the bridge section introducing a reframed centre that adds emotional depth. The {$def['label']} analysis reveals a sophisticated handling of functional expectations."]],
                // Form Identity Card
                ['type' => 'form_identity_card',    'data' => ['form_identity_card_json' => json_encode([
                    'title' => 'Structural Form: Verse-Chorus with Bridge',
                    'form_type' => 'Sectional',
                    'sections' => [
                        ['name' => 'Verse', 'function' => 'T', 'length' => '16 bars'],
                        ['name' => 'Pre-Chorus', 'function' => 'S → D', 'length' => '8 bars'],
                        ['name' => 'Chorus', 'function' => 'D → T', 'length' => '16 bars'],
                        ['name' => 'Bridge', 'function' => 'S♯ → D → T', 'length' => '8 bars'],
                    ],
                ])]],
                // Takeaway Box
                ['type' => 'takeaway_box',         'data' => ['text' => "{$songTitle} demonstrates how a simple functional framework can support sophisticated emotional storytelling. The interplay between T, S, and D is the engine of musical narrative."]],
                // Developer Note
                ['type' => 'developer_note',       'data' => ['text' => 'Analysis methodology: FNH sentence skeleton analysis with functional flow mapping. All functions determined by core note assignment.']],
                // Divider + Checklist
                ['type' => 'divider',              'data' => ['style' => 'dashed']],
                ['type' => 'checklist',            'data' => ['items' => [
                    ['text' => 'I can identify the verse-chorus structure in this song.', 'checked' => false],
                    ['text' => 'I understand the functional role of each section.', 'checked' => false],
                    ['text' => 'I can hear the T → S → D → T pattern in this song.', 'checked' => false],
                    ['text' => 'I notice where reframing occurs.', 'checked' => false],
                    ['text' => 'I can describe the emotional arc using functions.', 'checked' => false],
                ]]],
            ]);
        }
    }

    // =========================================================================
    // FNH ARCHITECTURE — 3 LearningGroups × 1 learning each = 3 total
    // Each learning has 2 pages with standard + ALL FNH-specific element types
    // =========================================================================

    private function seedFnhArchitecture(): void
    {
        $groups = [
            [
                'label'       => 'Section Types',
                'description' => 'What Song Parts Actually Do',
                'color'       => '#2457E6',
                'is_premium'  => true,
                'lessonTitle' => 'Anatomy of a Song Section',
                'intro'       => 'Every song section has a specific architectural role. The verse establishes, the chorus resolves, the bridge transforms. Understanding these roles through FNH reveals why certain sections feel the way they do.',
                'architectures' => [
                    ['element' => 'Verse', 'function' => 'Tonic foundation', 'example' => 'T → S → T', 'note' => 'Stability, exposition'],
                    ['element' => 'Pre-Chorus', 'function' => 'Subdominant bridge', 'example' => 'S → D', 'note' => 'Building anticipation'],
                    ['element' => 'Chorus', 'function' => 'Dominant peak', 'example' => 'D → T → D → T', 'note' => 'Release, hook'],
                    ['element' => 'Bridge', 'function' => 'Reframed centre', 'example' => 'S♯ → D → T', 'note' => 'Transformation'],
                    ['element' => 'Outro', 'function' => 'Tonic fade', 'example' => 'T — T — T', 'note' => 'Gradual release'],
                ],
            ],
            [
                'label'       => 'Song Structure',
                'description' => 'How Sections Create Narratives',
                'color'       => '#059669',
                'is_premium'  => true,
                'lessonTitle' => 'Building with Structural Archetypes',
                'intro'       => 'Songs follow narrative archetypes: the journey (verse-chorus), the story (ballad), the exploration (through-composed). Each archetype has a characteristic functional flow that defines its emotional trajectory.',
                'architectures' => [
                    ['element' => 'Verse-Chorus', 'function' => 'Cyclic return', 'example' => 'T → … → T', 'note' => 'Familiar, satisfying'],
                    ['element' => 'AABA', 'function' => 'Statement-reprise', 'example' => 'T → S → T → D → T', 'note' => 'Classic jazz form'],
                    ['element' => 'Through-composed', 'function' => 'Continuous evolution', 'example' => 'T → S → D → S♯ → ...', 'note' => 'Progressive, unfolding'],
                    ['element' => 'Binary', 'function' => 'Contrast and return', 'example' => 'T → S (A) / D → T (B)', 'note' => 'Balanced, danceable'],
                ],
            ],
            [
                'label'       => 'Reframing in Songs',
                'description' => 'Centre Shifts and New Orientations',
                'color'       => '#7C3AED',
                'is_premium'  => true,
                'lessonTitle' => 'The Art of Harmonic Reframing',
                'intro'       => 'Reframing is the most powerful tool in harmonic narrative. By shifting the perceived tonic centre mid-song, composers create surprise, depth, and emotional complexity. Understanding reframing unlocks advanced analysis.',
                'architectures' => [
                    ['element' => 'Direct reframe', 'function' => 'Abrupt centre shift', 'example' => 'C=3 → G=3 (T reframes to S)', 'note' => 'Dramatic, bold'],
                    ['element' => 'Pivot reframe', 'function' => 'Shared chord bridges centres', 'example' => 'C → Am → G (Am pivots)', 'note' => 'Smooth, natural'],
                    ['element' => 'Sequential reframe', 'function' => 'Stepwise centre movement', 'example' => 'C → D → E → ...', 'note' => 'Building, propulsive'],
                    ['element' => 'Chromatic reframe', 'function' => 'Semitone centre shift', 'example' => 'C → C♯ (semitone up)', 'note' => 'Unsettling, bright'],
                ],
            ],
        ];

        $sortOrder = 1;
        foreach ($groups as $def) {
            $group = LearningGroup::create([
                'category'    => 'fnh_architecture',
                'label'       => $def['label'],
                'color'       => $def['color'],
                'description' => $def['description'],
                'is_premium'  => $def['is_premium'],
            ]);

            $lessonTitle = $def['lessonTitle'];

            $learning = $group->learnings()->create([
                'title'        => $lessonTitle,
                'subtitle'     => $def['label'] . ' · ' . $def['description'],
                'slug'         => Str::slug($lessonTitle . ' fnh architecture'),
                'category'     => 'fnh_architecture',
                'sort_order'   => $sortOrder++,
                'read_time'    => rand(8, 15) . ' min read',
                'summary'      => "{$lessonTitle} — Part of the {$def['label']} module. Understand how " . lcfirst($def['description']) . ' in FNH.',
                'status'       => 'active',
                'is_published' => true,
                'is_premium'   => false,
            ]);

            // ── Page 1 — Core Concepts (all FNH types) ──────────────────
            $p1 = LearningPage::create([
                'learning_id' => $learning->id,
                'page_number' => 1,
                'title'       => 'Core Concepts',
            ]);
            $this->insertElements($p1->id, [
                // Title & intro
                ['type' => 'title',                  'data' => ['text' => $lessonTitle]],
                ['type' => 'subtitle',               'data' => ['text' => $def['description']]],
                ['type' => 'section_heading',        'data' => ['text' => 'FOUNDATIONS']],
                ['type' => 'text',                   'data' => ['text' => $def['intro']]],
                // Defining Behaviours Card
                ['type' => 'defining_behaviours_card', 'data' => [
                    'number'        => '1',
                    'title'         => $lessonTitle,
                    'section_label' => 'DEFINING BEHAVIOURS',
                    'bullets'       => [
                        "Every section has a primary function (T, S, or D) that defines its role.",
                        $def['label'] . " determine the emotional flow of a song.",
                        "Functions can shift progressively across multiple sections.",
                        "The resolution point is the most structurally important moment.",
                    ],
                    'best_for_label' => 'Best for:',
                    'best_for_text'  => 'Learning how song sections function within the FNH architectural framework.',
                ]],
                // What FNH Reveals
                ['type' => 'what_fnh_reveals',       'data' => ['label' => 'WHAT FNH REVEALS', 'text' => 'FNH reveals the underlying architecture of a song without relying on absolute pitch or traditional chord names. The functional relationships between sections tell the true story of how music works.', 'label_color' => '#7C3AED']],
                // Architecture Reference Table
                ['type' => 'table',                  'data' => ['title' => 'Architecture Overview', 'rounded' => true, 'rows' => array_merge(
                    [[['text' => 'Element', 'bold' => true], ['text' => 'Function', 'bold' => true], ['text' => 'Example', 'bold' => true], ['text' => 'Role', 'bold' => true]]],
                    array_map(fn($a) => [$a['element'], $a['function'], $a['example'], $a['note']], $def['architectures'])
                )]],
                // Centre Identity Card
                ['type' => 'centre_identity_card',    'data' => ['centre_identity_card_json' => json_encode([
                    'title' => 'Architectural Centre: ' . $def['label'],
                    'core_note' => '3 (T)',
                    'function' => 'Establishing and maintaining structural coherence',
                    'character' => 'The architectural centre is the gravitational anchor around which all sections orbit',
                    'colour' => $def['color'],
                ])]],
                // Form Identity Card
                ['type' => 'form_identity_card',     'data' => ['form_identity_card_json' => json_encode([
                    'title' => 'Architectural Form',
                    'form_type' => $def['label'],
                    'sections' => array_map(fn($a) => [
                        'name' => $a['element'],
                        'function' => $a['function'],
                        'example' => $a['example'],
                    ], $def['architectures']),
                ])]],
                // Info box & Key Insight
                ['type' => 'info_box',               'data' => ['title' => 'Architecture Note', 'text' => "In the {$def['label']} module, each section type has a characteristic functional profile. Learning to recognise these profiles by ear is the goal of architectural ear training."]],
                ['type' => 'key_insight',            'data' => ['title' => 'Key Insight', 'text' => 'The most sophisticated songs use architectural reframing — shifting the perceived centre mid-song — to create emotional depth and complexity. This is the difference between a functional song and a transformative one.']],
                // Divider + Sentence Visual
                ['type' => 'divider',                'data' => ['style' => 'line']],
                ['type' => 'sentence_visual',        'data' => ['title' => 'Structural Flow: ' . $def['label'], 'playback_label' => 'View Flow', 'sentence' => ['rows' => [
                    ['Section', ...array_map(fn($a) => $a['element'], array_slice($def['architectures'], 0, 5))],
                    ['Function', ...array_map(fn($a) => explode(' ', $a['function'])[0], array_slice($def['architectures'], 0, 5))],
                ]]]],
            ]);

            // ── Page 2 — Applied Analysis (all remaining FNH types) ─────
            $p2 = LearningPage::create([
                'learning_id' => $learning->id,
                'page_number' => 2,
                'title'       => 'Applied Analysis',
            ]);
            $this->insertElements($p2->id, [
                ['type' => 'section_label',          'data' => ['text' => 'APPLIED ANALYSIS']],
                ['type' => 'section_heading',        'data' => ['text' => 'IN PRACTICE']],
                ['type' => 'text',                   'data' => ['text' => "Apply the {$def['label']} architectural principles to real musical examples. The following analysis demonstrates how understanding {$def['description']} enables deeper listening and more confident composition."]],
                // Template Form Table
                ['type' => 'template_form_table',     'data' => ['template_form_table_json' => json_encode([
                    'title' => 'TEMPLATE FORM ANALYSIS',
                    'rows' => array_merge(
                        [[['text' => 'Section', 'bold' => true], ['text' => 'Template', 'bold' => true], ['text' => 'T Form', 'bold' => true], ['text' => 'Role', 'bold' => true]]],
                        array_map(fn($a, $i) => [
                            $a['element'],
                            ($i + 1) . ': ' . $a['function'],
                            $a['example'],
                            $a['note'],
                        ], $def['architectures'], array_keys($def['architectures']))
                    ),
                ])]],
                // Functional Flow
                ['type' => 'functional_flow',         'data' => ['functional_flow_json' => json_encode([
                    'title' => 'Architectural Flow Map',
                    'nodes' => array_map(fn($a, $i) => [
                        'id' => (string)($i + 1),
                        'label' => explode(' ', $a['function'])[0],
                        'description' => $a['element'] . ': ' . $a['note'],
                        'colour' => $def['color'],
                    ], array_slice($def['architectures'], 0, 4), array_keys(array_slice($def['architectures'], 0, 4))),
                    'edges' => array_map(fn($i) => [
                        'from' => (string)($i + 1),
                        'to' => (string)($i + 2),
                        'label' => '→',
                    ], range(0, min(3, count($def['architectures']) - 2))),
                ])]],
                // Exploring Section
                ['type' => 'exploring_section',      'data' => ['title' => 'Exploring ' . $def['label'], 'content' => "The {$def['label']} module reveals how song sections function architecturally within FNH. By mapping the functional flow across sections, we can see the larger narrative arc that defines a song's emotional journey."]],
                // Functional Analysis
                ['type' => 'functional_analysis',    'data' => ['text' => "The architectural principles of {$def['label']} reveal how {$def['description']}. By mapping functions across sections using FNH, we can see the larger narrative arc and understand why certain structural choices create specific emotional responses."]],
                // Developer Note
                ['type' => 'developer_note',         'data' => ['text' => 'Architecture module. FNH methodology applied to song structure analysis.']],
                // Takeaway Box
                ['type' => 'takeaway_box',           'data' => ['text' => "Understanding {$def['label']} is key to moving from passive listening to active architectural analysis. Every song tells a structural story — FNH gives you the vocabulary to read it."]],
                // Divider + Checklist
                ['type' => 'divider',                'data' => ['style' => 'dashed']],
                ['type' => 'checklist',              'data' => ['items' => [
                    ['text' => 'I understand the architectural role of each section type.', 'checked' => false],
                    ['text' => 'I can identify structural patterns across different songs.', 'checked' => false],
                    ['text' => 'I recognise reframing when it occurs in a song.', 'checked' => false],
                    ['text' => 'I can describe the functional flow of a song section by section.', 'checked' => false],
                    ['text' => 'I can apply these architectural principles to my own analysis.', 'checked' => false],
                ]]],
                // Image
                ['type' => 'image',                  'data' => ['alt' => 'Architecture Diagram', 'caption' => "Architectural diagram showing how sections relate within the {$def['label']} framework."], 'file_url' => 'https://placehold.co/600x300/' . str_replace('#', '', $def['color']) . '/ffffff?text=' . urlencode($def['label'])],
            ]);
        }
    }
}
