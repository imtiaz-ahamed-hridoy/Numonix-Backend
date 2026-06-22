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
        // Disable FK checks so truncate works even with constraints
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        LearningPageElement::truncate();
        LearningPage::truncate();
        LearningChecklistProgress::truncate();
        Learning::truncate();
        LearningGroup::truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');



        $this->seedLesson();
        $this->seedLesson2();
        $this->seedCoreTheory();
        $this->seedCoreTheory2();
        $this->seedAdvancedInsight();
        $this->seedAdvancedInsight2();
        $this->seedAllElementsDemo();
        $this->seedCaseStudies();
        $this->seedFnhArchitecture();
    }

    // -------------------------------------------------------------------------
    // LESSONS
    // -------------------------------------------------------------------------

    private function seedLesson(): void
    {
        $learning = Learning::create([
            'title'        => 'Introduction to Functions',
            'subtitle'     => 'Understanding T, S, and D',
            'slug'         => Str::slug('Introduction to Functions'),
            'category'     => 'lesson',
            'status'       => 'active',
            'is_published' => true,
            'sort_order'   => 1,
            'read_time'    => '5 min read',
            'summary'      => 'Every sound in harmony has a specific function: Tonic (T), Subdominant (S), or Dominant (D)|The core note of T is always 3, S is always 6, and D is always 5|Functions describe the role of a sound — not its absolute pitch|Movement follows the pattern T → S → D → T',
        ]);

        // Page 1 – Title, Text, Table, Info Box, Key Insight
        $p1 = LearningPage::create([
            'learning_id' => $learning->id,
            'page_number' => 1,
            'title'       => 'The Three Families',
        ]);
        LearningPageElement::insert([
            ['learning_page_id' => $p1->id, 'type' => 'title',       'data' => json_encode(['text' => 'What is a Function?']), 'sort_order' => 1, 'file_url' => null, 'created_at' => now(), 'updated_at' => now()],
            ['learning_page_id' => $p1->id, 'type' => 'text',        'data' => json_encode(['text' => 'In FNH every sound serves a specific function. We classify these into three main families: Tonic (T), Subdominant (S), and Dominant (D).']), 'sort_order' => 2, 'file_url' => null, 'created_at' => now(), 'updated_at' => now()],
            ['learning_page_id' => $p1->id, 'type' => 'table',       'data' => json_encode([
                'title' => 'The Three Families',
                'rounded' => true,
                'rows' => [
                    [['text' => 'Family', 'bold' => true], ['text' => 'Core Note', 'bold' => true], ['text' => 'Feel', 'bold' => true]],
                    [['text' => 'Tonic (T)', 'bold' => true], ['text' => '3', 'bold' => true], 'Stable, at rest'],
                    [['text' => 'Subdominant (S)', 'bold' => true], ['text' => '6', 'bold' => true], 'Moving away or towards'],
                    [['text' => 'Dominant (D)', 'bold' => true], ['text' => '5', 'bold' => true], 'Tension, needing resolution'],
                ],
            ]), 'sort_order' => 3, 'file_url' => null, 'created_at' => now(), 'updated_at' => now()],
            ['learning_page_id' => $p1->id, 'type' => 'info_box',    'data' => json_encode(['title' => 'Remember', 'text' => 'Functions describe the role of a sound in harmony — not its absolute pitch. T feels stable, S feels like motion, D feels like tension.']), 'sort_order' => 4, 'file_url' => null, 'created_at' => now(), 'updated_at' => now()],
            ['learning_page_id' => $p1->id, 'type' => 'key_insight',  'data' => json_encode(['title' => 'Key Insight', 'text' => 'The core note of T is always 3, S is always 6, and D is always 5, regardless of key.']), 'sort_order' => 5, 'file_url' => null, 'created_at' => now(), 'updated_at' => now()],
        ]);

        // Page 2 – Bullet List, Checklist, Navigation
        $p2 = LearningPage::create([
            'learning_id' => $learning->id,
            'page_number' => 2,
            'title'       => 'Core Rules',
        ]);
        LearningPageElement::insert([
            ['learning_page_id' => $p2->id, 'type' => 'section_label', 'data' => json_encode(['text' => 'Foundation Rules']), 'sort_order' => 1, 'file_url' => null, 'created_at' => now(), 'updated_at' => now()],
            ['learning_page_id' => $p2->id, 'type' => 'bullet_list',   'data' => json_encode(['items' => ['Every chord belongs to one function family.', 'A chord can move between T → S → D → T.', 'The resolution always returns to T.']]), 'sort_order' => 2, 'file_url' => null, 'created_at' => now(), 'updated_at' => now()],
            ['learning_page_id' => $p2->id, 'type' => 'checklist',     'data' => json_encode(['items' => [['text' => 'I understand what T, S, D mean.', 'checked' => false], ['text' => 'I know the core notes for each function.', 'checked' => false], ['text' => 'I understand how functions relate to movement.', 'checked' => false]]]), 'sort_order' => 3, 'file_url' => null, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    private function seedLesson2(): void
    {
        $learning = Learning::create([
            'title'        => 'The Fixed Numeric Row',
            'subtitle'     => 'From 1 to 7# without enharmonics',
            'slug'         => Str::slug('The Fixed Numeric Row Lesson'),
            'category'     => 'lesson',
            'status'       => 'active',
            'is_published' => true,
            'sort_order'   => 2,
            'read_time'    => '8 min read',
            'summary'      => 'FNH uses a fixed 12-note numeric row from 1 to 7#|Every pitch has exactly one name — no enharmonic equivalents|The row works the same in every key|Core notes (3, 5, 6) anchor the three function families',
        ]);

        $p1 = LearningPage::create([
            'learning_id' => $learning->id,
            'page_number' => 1,
            'title'       => 'The Numeric Row',
        ]);
        LearningPageElement::insert([
            ['learning_page_id' => $p1->id, 'type' => 'title',         'data' => json_encode(['text' => 'The 12 Notes of FNH']), 'sort_order' => 1, 'file_url' => null, 'created_at' => now(), 'updated_at' => now()],
            ['learning_page_id' => $p1->id, 'type' => 'text',          'data' => json_encode(['text' => 'FNH uses a fixed, unambiguous numeric row from 1 to 7#. Unlike traditional note names, every pitch has exactly one name — no enharmonics.']), 'sort_order' => 3, 'file_url' => null, 'created_at' => now(), 'updated_at' => now()],
            ['learning_page_id' => $p1->id, 'type' => 'bullet_list',   'data' => json_encode(['items' => ['12 fixed positions — each unique.', 'No enharmonic equivalents (no B# = C).', 'Works the same in every key.']]), 'sort_order' => 4, 'file_url' => null, 'created_at' => now(), 'updated_at' => now()],
            ['learning_page_id' => $p1->id, 'type' => 'checklist',     'data' => json_encode(['items' => [['text' => 'I can name all 12 positions in order.', 'checked' => false], ['text' => 'I understand why there are no enharmonics.', 'checked' => false], ['text' => 'I know which numbers are the core notes of T, S, D.', 'checked' => false]]]), 'sort_order' => 6, 'file_url' => null, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    // -------------------------------------------------------------------------
    // CORE THEORY
    // -------------------------------------------------------------------------

    private function seedCoreTheory(): void
    {
        $learning = Learning::create([
            'title'        => 'Core Functional Families',
            'subtitle'     => 'T, S, D and their foundation chords',
            'slug'         => Str::slug('Core Functional Families'),
            'category'     => 'core_theory',
            'status'       => 'active',
            'is_published' => true,
            'sort_order'   => 1,
            'read_time'    => '10 min read',
            'summary'      => 'Tonic (T) represents stability and rest — its core note is 3|Subdominant (S) bridges T and D — its core note is 6|Dominant (D) creates tension needing resolution — its core note is 5|Each function has two foundation chords built from its family notes',
        ]);

        $p1 = LearningPage::create([
            'learning_id' => $learning->id,
            'page_number' => 1,
            'title'       => 'Tonic (T)',
        ]);
        LearningPageElement::insert([
            ['learning_page_id' => $p1->id, 'type' => 'subtitle',     'data' => json_encode(['text' => 'Tonic – The Resolution Point']), 'sort_order' => 1, 'file_url' => null, 'created_at' => now(), 'updated_at' => now()],
            ['learning_page_id' => $p1->id, 'type' => 'text',         'data' => json_encode(['text' => 'The Tonic family represents stability and rest. Harmony resolves to T. Its core note is 3.']), 'sort_order' => 2, 'file_url' => null, 'created_at' => now(), 'updated_at' => now()],

            ['learning_page_id' => $p1->id, 'type' => 'info_box',     'data' => json_encode(['title' => 'Ear-Training Tip', 'text' => 'T feels like "coming home". It is the point where tension resolves into rest.']), 'sort_order' => 4, 'file_url' => null, 'created_at' => now(), 'updated_at' => now()],
        ]);

        $p2 = LearningPage::create([
            'learning_id' => $learning->id,
            'page_number' => 2,
            'title'       => 'Subdominant (S) & Dominant (D)',
        ]);
        LearningPageElement::insert([
            ['learning_page_id' => $p2->id, 'type' => 'subtitle',     'data' => json_encode(['text' => 'Subdominant – The Bridge']), 'sort_order' => 1, 'file_url' => null, 'created_at' => now(), 'updated_at' => now()],
            ['learning_page_id' => $p2->id, 'type' => 'text',         'data' => json_encode(['text' => 'S bridges T and D. Its core note is 6. Foundation chords: 4-6-1 and 6-1-3.']), 'sort_order' => 2, 'file_url' => null, 'created_at' => now(), 'updated_at' => now()],
            ['learning_page_id' => $p2->id, 'type' => 'subtitle',     'data' => json_encode(['text' => 'Dominant – The Tension']), 'sort_order' => 3, 'file_url' => null, 'created_at' => now(), 'updated_at' => now()],
            ['learning_page_id' => $p2->id, 'type' => 'text',         'data' => json_encode(['text' => 'D creates tension that drives back to T. Its core note is 5. Foundation chords: 5-7-2 and 7-2-4.']), 'sort_order' => 4, 'file_url' => null, 'created_at' => now(), 'updated_at' => now()],
            ['learning_page_id' => $p2->id, 'type' => 'table',        'data' => json_encode(['headers' => ['Family', 'Core Note', 'Foundation Chords'], 'rows' => [['T (Tonic)', '3', '1-3-5 · 3-5-7'], ['S (Subdominant)', '6', '4-6-1 · 6-1-3'], ['D (Dominant)', '5', '5-7-2 · 7-2-4']]]), 'sort_order' => 5, 'file_url' => null, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    private function seedCoreTheory2(): void
    {
        $learning = Learning::create([
            'title'        => 'Sentence Patterns',
            'subtitle'     => 'How T, S, and D move in music',
            'slug'         => Str::slug('Sentence Patterns Core Theory'),
            'category'     => 'core_theory',
            'status'       => 'active',
            'is_published' => true,
            'sort_order'   => 2,
            'read_time'    => '12 min read',
            'summary'      => 'Most music follows predictable functional patterns: T → S → D → T|Sentence visuals map functions across beats for easy analysis|Understanding flow patterns enables confident analysis and composition|Harmony is about how notes move, not just what notes are played',
        ]);

        $p1 = LearningPage::create([
            'learning_id' => $learning->id,
            'page_number' => 1,
            'title'       => 'Flow Patterns',
        ]);
        LearningPageElement::insert([
            ['learning_page_id' => $p1->id, 'type' => 'title',          'data' => json_encode(['text' => 'Common Flow Patterns']), 'sort_order' => 1, 'file_url' => null, 'created_at' => now(), 'updated_at' => now()],
            ['learning_page_id' => $p1->id, 'type' => 'text',           'data' => json_encode(['text' => 'Most music follows predictable functional patterns. Understanding these patterns lets you analyze and compose with confidence.']), 'sort_order' => 2, 'file_url' => null, 'created_at' => now(), 'updated_at' => now()],
            ['learning_page_id' => $p1->id, 'type' => 'sentence_visual', 'data' => json_encode(['title' => 'Standard Cadence Pattern', 'playback_label' => 'Play Example', 'sentence' => ['rows' => [['Beat', '1', '2', '3', '4'], ['Function', 'T', 'S', 'D', 'T'], ['Core Note', '3', '6', '5', '3']]]]), 'sort_order' => 3, 'file_url' => null, 'created_at' => now(), 'updated_at' => now()],
            ['learning_page_id' => $p1->id, 'type' => 'sentence_visual', 'data' => json_encode(['title' => 'Extended Four-Bar Pattern', 'playback_label' => 'Play Example', 'sentence' => ['rows' => [['Beat', '1', '2', '3', '4', '5', '6', '7', '8'], ['Function', 'T', 'T', 'S', 'S', 'D', 'D', 'T', 'T'], ['Core', '3', '3', '6', '6', '5', '5', '3', '3']]]]), 'sort_order' => 4, 'file_url' => null, 'created_at' => now(), 'updated_at' => now()],
            ['learning_page_id' => $p1->id, 'type' => 'text',          'data' => json_encode(['text' => 'Harmony is not about what notes you play — it is about how those notes move.']), 'sort_order' => 5, 'file_url' => null, 'created_at' => now(), 'updated_at' => now()],
            ['learning_page_id' => $p1->id, 'type' => 'checklist',     'data' => json_encode(['items' => [['text' => 'I can read a sentence visual and identify each function.', 'checked' => false], ['text' => 'I understand why T resolves tension.', 'checked' => false], ['text' => 'I can predict the next function from any point in the pattern.', 'checked' => false]]]), 'sort_order' => 6, 'file_url' => null, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    // -------------------------------------------------------------------------
    // ADVANCED INSIGHTS
    // -------------------------------------------------------------------------

    private function seedAdvancedInsight(): void
    {
        $learning = Learning::create([
            'title'        => 'Sentence Skeletons',
            'subtitle'     => 'Visualizing functional flow across beats',
            'slug'         => Str::slug('Sentence Skeletons'),
            'category'     => 'advanced_insight',
            'status'       => 'active',
            'is_published' => true,
            'sort_order'   => 1,
            'read_time'    => '15 min read',
            'summary'      => 'A sentence skeleton maps functions across beats in a grid format|Each column is a beat, each row is a layer of information|Two-cycle views reveal how patterns lock into loops|Resolution points become visible through the skeleton structure',
        ]);

        $p1 = LearningPage::create([
            'learning_id' => $learning->id,
            'page_number' => 1,
            'title'       => 'Skeleton Anatomy',
        ]);
        LearningPageElement::insert([
            ['learning_page_id' => $p1->id, 'type' => 'title',          'data' => json_encode(['text' => 'Visualizing the Flow']), 'sort_order' => 1, 'file_url' => null, 'created_at' => now(), 'updated_at' => now()],
            ['learning_page_id' => $p1->id, 'type' => 'text',           'data' => json_encode(['text' => 'A sentence skeleton is a grid that maps functions across beats. Each column is a beat, each row is a layer of information (label, core note, function).']), 'sort_order' => 2, 'file_url' => null, 'created_at' => now(), 'updated_at' => now()],
            ['learning_page_id' => $p1->id, 'type' => 'sentence_visual', 'data' => json_encode(['title' => 'Two cycles — sequential playback', 'playback_label' => 'Play', 'sentence' => ['rows' => [['Label', '1', '2', '3', '4', '1', '2', '3', '4'], ['Core Flow', '3', '6', '2', '5', '3', '6', '2', '5'], ['Function', 'T', 'S', 'D', 'D', 'T', 'S', 'D', 'D']]]]), 'sort_order' => 3, 'file_url' => null, 'created_at' => now(), 'updated_at' => now()],
            ['learning_page_id' => $p1->id, 'type' => 'key_insight',    'data' => json_encode(['title' => 'Why Two Cycles?', 'text' => 'Most music patterns repeat. Showing two cycles helps you see how a pattern locks into a loop and where the resolution points are.']), 'sort_order' => 4, 'file_url' => null, 'created_at' => now(), 'updated_at' => now()],
            ['learning_page_id' => $p1->id, 'type' => 'checklist',     'data' => json_encode(['items' => [['text' => 'I understand the difference between T, S, and D.', 'checked' => false], ['text' => 'I can read a sentence skeleton.', 'checked' => false], ['text' => 'I know how to identify the core note of a chord.', 'checked' => false]]]), 'sort_order' => 5, 'file_url' => null, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    private function seedAdvancedInsight2(): void
    {
        $learning = Learning::create([
            'title'        => 'Functional Chord Extensions',
            'subtitle'     => 'Beyond the foundation triads',
            'slug'         => Str::slug('Functional Chord Extensions'),
            'category'     => 'advanced_insight',
            'status'       => 'active',
            'is_published' => true,
            'sort_order'   => 2,
            'read_time'    => '18 min read',
            'summary'      => 'Foundation chords are triads — extensions add notes from the same family|T extends from 1-3-5 to 1-3-5-7 to 1-3-5-7-2|Extensions enrich chord color without changing the fundamental function|Avoid notes from other function families to prevent unwanted tension',
        ]);

        $p1 = LearningPage::create([
            'learning_id' => $learning->id,
            'page_number' => 1,
            'title'       => 'Extensions Overview',
        ]);
        LearningPageElement::insert([
            ['learning_page_id' => $p1->id, 'type' => 'title',       'data' => json_encode(['text' => 'Extending the Triads']), 'sort_order' => 1, 'file_url' => null, 'created_at' => now(), 'updated_at' => now()],
            ['learning_page_id' => $p1->id, 'type' => 'text',        'data' => json_encode(['text' => 'Foundation chords are triads — three-note structures. But functional harmony allows extension by adding notes from the same family.']), 'sort_order' => 2, 'file_url' => null, 'created_at' => now(), 'updated_at' => now()],
            ['learning_page_id' => $p1->id, 'type' => 'table',       'data' => json_encode(['headers' => ['Function', 'Triad', '7th Extension', '9th Extension'], 'rows' => [['T', '1-3-5', '1-3-5-7', '1-3-5-7-2'], ['S', '4-6-1', '4-6-1-3', '4-6-1-3-5'], ['D', '5-7-2', '5-7-2-4', '5-7-2-4-6']]]), 'sort_order' => 3, 'file_url' => null, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    // -------------------------------------------------------------------------
    // ALL ELEMENTS DEMO — Test page with every element type
    // -------------------------------------------------------------------------

    private function seedAllElementsDemo(): void
    {
        $learning = Learning::create([
            'title'        => 'All Elements Showcase',
            'subtitle'     => 'A demo page with every element type for testing',
            'slug'         => Str::slug('All Elements Showcase'),
            'category'     => 'lesson',
            'status'       => 'active',
            'is_published' => true,
            'sort_order'   => 99,
            'read_time'    => '10 min read',
            'summary'      => 'This is a test page that contains every element type|Use it to verify all renderers work correctly|Each element has realistic sample data|Check styling, spacing, and interactions',
        ]);

        // ─── PAGE 1: Text & Info Elements ─────────────────────────────────
        $p1 = LearningPage::create([
            'learning_id' => $learning->id,
            'page_number' => 1,
            'title'       => 'Text & Info Elements',
        ]);

        $order = 1;
        LearningPageElement::insert([
            // 1. title
            [
                'learning_page_id' => $p1->id,
                'type'       => 'title',
                'data'       => json_encode(['text' => 'All Elements Showcase']),
                'sort_order' => $order++,
                'file_url'   => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            // 2. subtitle
            [
                'learning_page_id' => $p1->id,
                'type'       => 'subtitle',
                'data'       => json_encode(['text' => 'Testing Every Element Type']),
                'sort_order' => $order++,
                'file_url'   => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            // 3. section_label
            [
                'learning_page_id' => $p1->id,
                'type'       => 'section_label',
                'data'       => json_encode(['text' => 'TEXT ELEMENTS']),
                'sort_order' => $order++,
                'file_url'   => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            // 4. text
            [
                'learning_page_id' => $p1->id,
                'type'       => 'text',
                'data'       => json_encode([
                    'text'    => 'This is a standard text element. It supports plain text content with optional styling. This paragraph demonstrates how body text appears in the learning interface.',
                ]),
                'sort_order' => $order++,
                'file_url'   => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],

            // 7. divider
            [
                'learning_page_id' => $p1->id,
                'type'       => 'divider',
                'data'       => json_encode(['style' => 'line']),
                'sort_order' => $order++,
                'file_url'   => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            // 8. bullet_list
            [
                'learning_page_id' => $p1->id,
                'type'       => 'bullet_list',
                'data'       => json_encode([
                    'items'   => [
                        'Every chord belongs to one function family.',
                        'A chord can move between T → S → D → T.',
                        'The resolution always returns to T.',
                        'Extensions add color without changing function.',
                    ],
                ]),
                'sort_order' => $order++,
                'file_url'   => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            // 9. checklist
            [
                'learning_page_id' => $p1->id,
                'type'       => 'checklist',
                'data'       => json_encode([
                    'items' => [
                        ['text' => 'I understand what T, S, D mean.', 'checked' => true],
                        ['text' => 'I know the core notes for each function.', 'checked' => false],
                        ['text' => 'I can identify functions by ear.', 'checked' => false],
                    ],
                ]),
                'sort_order' => $order++,
                'file_url'   => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            // ══ TABLE VARIANT 1: "The Primary Cycle" ══════════════════════
            // Compact 2-row grid. No title needed? Actually has title per image.
            // Row 1: scale degrees 1-8,1
            // Row 2: functions T – S D – – – – T (blue)
            [
                'learning_page_id' => $p1->id,
                'type'       => 'table',
                'data'       => json_encode([
                    'title'   => 'The Primary Cycle',
                    'rounded' => true,
                    'rows'    => [
                        ['1', '2', '3', '4', '5', '6', '7', '8', '1'],
                        [
                            ['text' => 'T', 'bold' => true],
                            ['text' => '–', ],
                            ['text' => 'S', 'bold' => true],
                            ['text' => 'D', 'bold' => true],
                            ['text' => '–', ],
                            ['text' => '–', ],
                            ['text' => '–', ],
                            ['text' => '–', ],
                            ['text' => 'T', 'bold' => true],
                        ],
                    ],
                ]),
                'sort_order' => $order++,
                'file_url'   => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            // ══ TABLE VARIANT 2: "Key Map" ═══════════════════════════════
            // 5 rows × 4 cols. No title. Rounded. Row 2 highlighted blue.
            [
                'learning_page_id' => $p1->id,
                'type'       => 'table',
                'data'       => json_encode([
                    'rounded' => true,
                    'rows'    => [
                        ['1', '=', 't', 'tonic neighbour'],
                        [
                            ['text' => '3', 'bold' => true],
                            ['text' => '=', ],
                            ['text' => 'T', 'bold' => true, 'bg_color' => '#EBF0FF'],
                            ['text' => 'tonic CORE', 'bold' => true],
                        ],
                        ['4', '=', 's/d', 'motion tone'],
                        ['5', '=', 't', 'tonic neighbour'],
                        ['7', '=', 't', 'tonic neighbour'],
                    ],
                ]),
                'sort_order' => $order++,
                'file_url'   => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            // ══ TABLE VARIANT 3: "Functional View" ═══════════════════════
            // 3 rows × 3 cols. Title. Rounded. Visible borders. Colored.
            [
                'learning_page_id' => $p1->id,
                'type'       => 'table',
                'data'       => json_encode([
                    'title'   => 'Functional View',
                    'rounded' => true,
                    'rows'    => [
                        [
                            ['text' => 'T', 'bold' => true],
                            ['text' => '→', ],
                            ['text' => 'T#', 'bold' => true],
                        ],
                        [
                            ['text' => 'S', 'bold' => true],
                            ['text' => '→', ],
                            ['text' => 'S#', 'bold' => true],
                        ],
                        [
                            ['text' => 'D', ],
                            ['text' => '→', ],
                            ['text' => 'D#', ],
                        ],
                    ],
                ]),
                'sort_order' => $order++,
                'file_url'   => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            // ══ TABLE VARIANT 4: "NOTES REFRAMED" ════════════════════════
            // 3 rows × 3 cols. Title uppercase. Rounded. Compact.
            [
                'learning_page_id' => $p1->id,
                'type'       => 'table',
                'data'       => json_encode([
                    'title'   => 'NOTES REFRAMED',
                    'rounded' => true,
                    'rows'    => [
                        ['1', ['text' => '>', ], ['text' => '3', 'bold' => true]],
                        ['3#', ['text' => '>', ], ['text' => '5', 'bold' => true]],
                        ['5', ['text' => '>', ], ['text' => '7', 'bold' => true]],
                    ],
                ]),
                'sort_order' => $order++,
                'file_url'   => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            // ══ TABLE VARIANT 5: "Extended 12-beat example" ══════════════
            // 3 rows × 9+ cols. Title. Rounded. Horizontally scrollable.
            // Row 1: beat numbers
            // Row 2: functions (colored)
            // Row 3: FNH notes (colored)
            [
                'learning_page_id' => $p1->id,
                'type'       => 'table',
                'data'       => json_encode([
                    'title'   => 'Extended 12-beat example',
                    'rounded' => true,
                    'rows'    => [
                        ['1', '2', '3', '4', '5', '6', '7', '8', '9'],
                        [
                            ['text' => 'T', 'bold' => true],
                            ['text' => '–', ],
                            ['text' => 'S', 'bold' => true],
                            ['text' => '–', ],
                            ['text' => 'D', 'bold' => true],
                            ['text' => '–', ],
                            ['text' => 'T#', 'bold' => true],
                            ['text' => '–', ],
                            ['text' => 'S', 'bold' => true],
                        ],
                        [
                            ['text' => '135', ],
                            ['text' => '461', ],
                            ['text' => '572', ],
                            '',
                            ['text' => '3#51', ],
                            ['text' => '6#14', ],
                            '', '', '',
                        ],
                    ],
                ]),
                'sort_order' => $order++,
                'file_url'   => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            // ══ TABLE VARIANT 6: "Dense input example" ═══════════════════
            // 3 rows with row labels. Scrollable. Mixed colored text.
            // Row 1: Beats | 1 | 2 | 3 | 4 | 5 | 6
            // Row 2: Function | d#D | ~ | ~ | ~ | D# |
            // Row 3: FNH Notes | 57#2 | | | | 34#7 |
            [
                'learning_page_id' => $p1->id,
                'type'       => 'table',
                'data'       => json_encode([
                    'title'   => 'Dense input example',
                    'rounded' => true,
                    'rows'    => [
                        [
                            ['text' => 'Beats', 'bold' => true],
                            '1', '2', '3', '4', '5', '6',
                        ],
                        [
                            ['text' => 'Function', 'bold' => true],
                            ['text' => 'd#D', ],
                            ['text' => '~', ],
                            ['text' => '~', ],
                            ['text' => '~', ],
                            ['text' => 'D#', 'bold' => true],
                            '',
                        ],
                        [
                            ['text' => 'FNH Notes', 'bold' => true],
                            ['text' => '57#2', ],
                            '', '', '',
                            ['text' => '34#7', ],
                            '',
                        ],
                    ],
                ]),
                'sort_order' => $order++,
                'file_url'   => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            // 11. info_box
            [
                'learning_page_id' => $p1->id,
                'type'       => 'info_box',
                'data'       => json_encode([
                    'title'   => 'Did You Know?',
                    'text'    => 'Functions describe the role of a sound in harmony — not its absolute pitch. The same note can serve different functions depending on the key.',
                ]),
                'sort_order' => $order++,
                'file_url'   => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            // 12. key_insight
            [
                'learning_page_id' => $p1->id,
                'type'       => 'key_insight',
                'data'       => json_encode([
                    'title'   => 'Key Insight',
                    'text'    => 'The core note of T is always 3, S is always 6, and D is always 5, regardless of key.',
                ]),
                'sort_order' => $order++,
                'file_url'   => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],

        ]);

        // ─── PAGE 2: Media & Interactive Elements ─────────────────────────
        $p2 = LearningPage::create([
            'learning_id' => $learning->id,
            'page_number' => 2,
            'title'       => 'Media & Interactive Elements',
        ]);

        $order = 1;
        LearningPageElement::insert([
            // 14. image
            [
                'learning_page_id' => $p2->id,
                'type'       => 'image',
                'data'       => json_encode([
                    'alt'     => 'FNH Function Circle Diagram',
                    'caption' => 'The three functional families arranged in a cycle: T → S → D → T',
                ]),
                'sort_order' => $order++,
                'file_url'   => 'https://placehold.co/600x300/2457E6/ffffff?text=Function+Circle+Diagram',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            // 15. transparent_image
            [
                'learning_page_id' => $p2->id,
                'type'       => 'transparent_image',
                'data'       => json_encode([
                    'alt'     => 'Core Note Symbol',
                    'caption' => 'A transparent overlay showing the three core notes',
                ]),
                'sort_order' => $order++,
                'file_url'   => 'https://placehold.co/400x200/transparent/2457E6?text=Transparent+Image',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            // 16. audio
            [
                'learning_page_id' => $p2->id,
                'type'       => 'audio',
                'data'       => json_encode([
                    'title'    => 'T → S → D → T Cadence',
                    'duration' => '0:12',
                    'caption'  => 'Listen to the standard cadence pattern: rest → motion → tension → resolution.',
                ]),
                'sort_order' => $order++,
                'file_url'   => 'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-1.mp3',
                'created_at' => now(),
                'updated_at' => now(),
            ],

            // 19. divider
            [
                'learning_page_id' => $p2->id,
                'type'       => 'divider',
                'data'       => json_encode(['style' => 'dashed']),
                'sort_order' => $order++,
                'file_url'   => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],

            // 22. sentence_visual (with native chord pair)
            [
                'learning_page_id' => $p2->id,
                'type'       => 'sentence_visual',
                'data'       => json_encode([
                    'title'            => 'REFRAME ON BEAT 7 · LATE REFRAME',
                    'playback_label'   => '', // no text shown on button in image
                    'show_root_button' => true,
                    'beats'            => [
                        // Beat 1: single chord T
                        ['type' => 'chord', 'function' => 'T', 'notes' => ['1', '3', '5'], 'bottom_bar_color' => '#2457E6'],
                        // Beat 2: empty
                        ['type' => 'empty'],
                        // Beat 3: single chord S
                        ['type' => 'chord', 'function' => 'S', 'notes' => ['4', '6', '1'], 'bottom_bar_color' => '#16A34A'],
                        // Beat 4: empty
                        ['type' => 'empty'],
                        // Beat 5: single chord D
                        ['type' => 'chord', 'function' => 'D', 'notes' => ['7', '2', '4'], 'bottom_bar_color' => '#DC2626'],
                        // Beat 6: empty
                        ['type' => 'empty'],
                        // Beat 7: PAIR → T# > D (single grouped beat)
                        [
                            'type'  => 'pair',
                            'left'  => ['function' => 'T', 'superscript' => '#', 'notes' => ['1', '3#', '5'], 'bottom_bar_color' => '#2457E6', 'annotation' => 'OLD'],
                            'right' => ['function' => 'D', 'notes' => ['5', '7#', '2'], 'bottom_bar_color' => '#DC2626', 'annotation' => 'NEW'],
                        ],
                        // Beat 8: empty
                        ['type' => 'empty'],
                        // Beat 1 (of next cycle): single chord D
                        ['type' => 'chord', 'function' => 'D', 'notes' => ['5', '7', '2'], 'bottom_bar_color' => '#DC2626'],
                    ],
                ]),
                'sort_order' => $order++,
                'file_url'   => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],

            // 24. checklist (merged from progress_check)
            [
                'learning_page_id' => $p2->id,
                'type'       => 'checklist',
                'data'       => json_encode([
                    'items'  => [
                        ['text' => 'I can name all 12 notes of the numeric row.', 'checked' => false],
                        ['text' => 'I understand the three functional families.', 'checked' => false],
                        ['text' => 'I can identify core notes by ear.', 'checked' => false],
                        ['text' => 'I can read a sentence visual.', 'checked' => false],
                    ],
                ]),
                'sort_order' => $order++,
                'file_url'   => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        // ─── PAGE 3: FNH & Case Study Elements ────────────────────────────
        $p3 = LearningPage::create([
            'learning_id' => $learning->id,
            'page_number' => 3,
            'title'       => 'FNH & Case Study Elements',
        ]);

        $order = 1;
        LearningPageElement::insert([
            // 1. what_fnh_reveals
            [
                'learning_page_id' => $p3->id,
                'type'       => 'what_fnh_reveals',
                'data'       => json_encode([
                    'label'       => 'WHAT FNH REVEALS',
                    'text'        => 'FNH reveals the underlying skeleton of the track without relying on absolute pitch. Notice how the core notes define the harmonic gravity.',
                    'label_color' => '#7C3AED',
                ]),
                'sort_order' => $order++,
                'file_url'   => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            // 2. movement_quality_table
            [
                'learning_page_id' => $p3->id,
                'type'       => 'movement_quality_table',
                'data'       => json_encode([
                    'rows' => [
                        [['text' => 'Movement'], ['text' => 'Quality']],
                        [['text' => 'T → S'], ['text' => 'Opening up, leaving home']],
                        [['text' => 'S → D'], ['text' => 'Building tension, expectation']],
                        [['text' => 'D → T'], ['text' => 'Resolving, returning home']],
                    ]
                ]),
                'sort_order' => $order++,
                'file_url'   => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            // 3. centre_character_table
            [
                'learning_page_id' => $p3->id,
                'type'       => 'centre_character_table',
                'data'       => json_encode([
                    'rows' => [
                        [['text' => 'Centre'], ['text' => 'Character']],
                        [['text' => 'T (Tonic)'], ['text' => 'Stable, Grounded, Rest']],
                        [['text' => 'S (Subdominant)'], ['text' => 'Motion, Floating, Transitional']],
                        [['text' => 'D (Dominant)'], ['text' => 'Tense, Active, Unresolved']],
                    ]
                ]),
                'sort_order' => $order++,
                'file_url'   => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            // 4. exploring_section
            [
                'learning_page_id' => $p3->id,
                'type'       => 'exploring_section',
                'data'       => json_encode([
                    'title' => 'Exploring the Chorus',
                    'content' => 'The chorus provides the emotional peak of the song.',
                ]),
                'sort_order' => $order++,
                'file_url'   => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            // 5. exploring_element
            [
                'learning_page_id' => $p3->id,
                'type'       => 'exploring_element',
                'data'       => json_encode([
                    'text' => 'Notice the repetitive D → T motion that anchors the hook.',
                ]),
                'sort_order' => $order++,
                'file_url'   => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            // 6. case_study_header
            [
                'learning_page_id' => $p3->id,
                'type'       => 'case_study_header',
                'data'       => json_encode([
                    'text' => 'Bohemian Rhapsody — Queen',
                ]),
                'sort_order' => $order++,
                'file_url'   => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            // 7. quick_stats
            [
                'learning_page_id' => $p3->id,
                'type'       => 'quick_stats',
                'data'       => json_encode([
                    'text' => 'Tempo: 72 BPM | Year: 1975 | Key: B♭ Major',
                ]),
                'sort_order' => $order++,
                'file_url'   => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            // 8. track_structure
            [
                'learning_page_id' => $p3->id,
                'type'       => 'track_structure',
                'data'       => json_encode([
                    'text' => 'Intro (A Cappella) → Ballad → Guitar Solo → Opera → Hard Rock → Outro',
                ]),
                'sort_order' => $order++,
                'file_url'   => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            // 9. song_parts
            [
                'learning_page_id' => $p3->id,
                'type'       => 'song_parts',
                'data'       => json_encode([
                    'text' => 'Verse 1, Verse 2, Pre-Chorus, Chorus',
                ]),
                'sort_order' => $order++,
                'file_url'   => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            // 10. functional_analysis
            [
                'learning_page_id' => $p3->id,
                'type'       => 'functional_analysis',
                'data'       => json_encode([
                    'text' => 'The piece consistently defies expectation by avoiding direct T resolutions during the operatic section.',
                ]),
                'sort_order' => $order++,
                'file_url'   => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            // 11. takeaway_box
            [
                'learning_page_id' => $p3->id,
                'type'       => 'takeaway_box',
                'data'       => json_encode([
                    'text' => 'Through-composed structures can maintain unity by reusing core FNH motivic cells.',
                ]),
                'sort_order' => $order++,
                'file_url'   => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    // -------------------------------------------------------------------------
    // CASE STUDIES — 3 LearningGroups × 5 learnings each
    // -------------------------------------------------------------------------

    private function seedCaseStudies(): void
    {
        $groupDefs = [
            [
                'label'       => 'Foundation',
                'description' => 'Clear functional movement. Familiar songs.',
                'color'       => '#059669',
                'order'       => 1,
                'is_premium'  => false,
                'songs'       => [
                    ['Shape of You', 'Ed Sheeran'],
                    ['Superstition', 'Stevie Wonder'],
                    ['Bad Guy', 'Billie Eilish'],
                    ['Someone Like You', 'Adele'],
                    ['Prelude in C Major', 'J.S. Bach'],
                ],
            ],
            [
                'label'       => 'Intermediate',
                'description' => 'Richer movement, multiple sections.',
                'color'       => '#2457E6',
                'order'       => 2,
                'is_premium'  => false,
                'songs'       => [
                    ['Bohemian Rhapsody', 'Queen'],
                    ['Hotel California', 'Eagles'],
                    ['Stairway to Heaven', 'Led Zeppelin'],
                    ['Billie Jean', 'Michael Jackson'],
                    ['Yesterday', 'The Beatles'],
                ],
            ],
            [
                'label'       => 'Advanced',
                'description' => 'Complex harmonic works. Deep FNH analysis.',
                'color'       => '#DC2626',
                'order'       => 3,
                'is_premium'  => true,
                'songs'       => [
                    ['Giant Steps', 'John Coltrane'],
                    ['Watermelon Man', 'Herbie Hancock'],
                    ['Clair de Lune', 'Claude Debussy'],
                    ['Take Five', 'Dave Brubeck'],
                    ['Rhapsody in Blue', 'George Gershwin'],
                ],
            ],
        ];

        $sortOrder = 1;
        foreach ($groupDefs as $def) {
            // Create the LearningGroup first
            $group = LearningGroup::create([
                'category'    => 'case_study',
                'label'       => $def['label'],
                'color'       => $def['color'],
                'description' => $def['description'],
                'group_order' => $def['order'],
                'is_premium'  => $def['is_premium'],
            ]);

            foreach ($def['songs'] as $song) {
                $learning = $group->learnings()->create([
                    'title'             => $song[0],
                    'subtitle'          => $song[1],
                    'slug'              => Str::slug($song[0] . ' case study'),
                    'category'          => 'case_study',
                    'status'            => 'active',
                    'is_published'      => true,
                    'is_premium'        => false,
                    'sort_order'        => $sortOrder++,
                    'read_time'         => rand(8, 20) . ' min read',
                    'summary'           => 'FNH analysis of ' . $song[0] . ' by ' . $song[1],
                ]);

                // Add a simple page so total_pages > 0
                $page = LearningPage::create([
                    'learning_id' => $learning->id,
                    'page_number' => 1,
                    'title'       => 'Analysis',
                ]);
                LearningPageElement::create([
                    'learning_page_id' => $page->id,
                    'type'             => 'title',
                    'data'             => json_encode(['text' => $song[0] . ' — FNH Case Study']),
                    'sort_order'       => 1,
                ]);
                LearningPageElement::create([
                    'learning_page_id' => $page->id,
                    'type'             => 'text',
                    'data'             => json_encode(['text' => 'A functional numeric harmony analysis of "' . $song[0] . '" by ' . $song[1] . '.']),
                    'sort_order'       => 2,
                ]);
            }
        }
    }

    // -------------------------------------------------------------------------
    // FNH ARCHITECTURE — 5 LearningGroups × multiple learnings each
    // -------------------------------------------------------------------------

    private function seedFnhArchitecture(): void
    {
        $moduleDefs = [
            [
                'label'       => 'Section Types',
                'description' => 'What Song Parts Actually Do',
                'color'       => '#2457E6',
                'order'       => 1,
                'is_premium'  => true,
                'lessons'     => [
                    'What Makes a Section',
                    'T vs T#: Two Starting Points',
                    'Beyond T and T#: Six Centres',
                    'The Verse',
                    'The Chorus',
                    'The Pre-Chorus',
                    'The Bridge',
                    'Intro, Outro and Instrumental',
                ],
            ],
            [
                'label'       => 'Song Structure',
                'description' => 'How Sections Talk to Each Other',
                'color'       => '#059669',
                'order'       => 2,
                'is_premium'  => true,
                'lessons'     => [
                    'Structural Archetypes',
                    'Verse-Chorus vs Through-Composed',
                    'Transitions and Pivots',
                    'Dynamic Contrast Between Sections',
                    'Building the Arc of a Song',
                ],
            ],
            [
                'label'       => 'Repetition and Cycle of 4',
                'description' => 'Pattern and Variation',
                'color'       => '#F59E0B',
                'order'       => 3,
                'is_premium'  => true,
                'lessons'     => [
                    'The Cycle of 4 Explained',
                    'Repetition as a Compositional Tool',
                    'Variation Within Repetition',
                    'Modulation Through the Cycle',
                    'Breaking the Cycle',
                ],
            ],
            [
                'label'       => 'Emotional Mapping',
                'description' => 'How Movement Creates Feeling',
                'color'       => '#DC2626',
                'order'       => 4,
                'is_premium'  => true,
                'lessons'     => [
                    'Tension and Release Patterns',
                    'Mapping Emotion to Function',
                    'Colour Tones and Mood',
                    'Building Emotional Journeys',
                    'Case Studies in Emotional Design',
                ],
            ],
            [
                'label'       => 'Reframing in Songs',
                'description' => 'Centre Shifts and New Orientations',
                'color'       => '#7C3AED',
                'order'       => 5,
                'is_premium'  => true,
                'lessons'     => [
                    'What Is Reframing?',
                    'Centre Shifts Explained',
                    'Modal Reframing',
                    'Reframing in Popular Music',
                    'Advanced Reframing Techniques',
                ],
            ],
        ];

        $sortOrder = 1;
        foreach ($moduleDefs as $def) {
            // Create the LearningGroup first
            $group = LearningGroup::create([
                'category'    => 'fnh_architecture',
                'label'       => $def['label'],
                'color'       => $def['color'],
                'description' => $def['description'],
                'group_order' => $def['order'],
                'is_premium'  => $def['is_premium'],
            ]);

            $lessonNum = 1;
            foreach ($def['lessons'] as $lessonTitle) {
                $learning = $group->learnings()->create([
                    'title'             => $lessonTitle,
                    'subtitle'          => $def['label'] . ' · ' . $def['description'],
                    'slug'              => Str::slug($lessonTitle . ' fnh architecture'),
                    'category'          => 'fnh_architecture',
                    'status'            => 'active',
                    'is_published'      => true,
                    'is_premium'        => false,
                    'sort_order'        => $sortOrder++,
                    'read_time'         => rand(5, 15) . ' min read',
                    'summary'           => $lessonTitle . ' — Part of ' . $def['label'],
                ]);

                $page = LearningPage::create([
                    'learning_id' => $learning->id,
                    'page_number' => 1,
                    'title'       => $lessonTitle,
                ]);
                LearningPageElement::create([
                    'learning_page_id' => $page->id,
                    'type'             => 'title',
                    'data'             => json_encode(['text' => $def['order'] . '.' . $lessonNum . ' ' . $lessonTitle]),
                    'sort_order'       => 1,
                ]);
                LearningPageElement::create([
                    'learning_page_id' => $page->id,
                    'type'             => 'text',
                    'data'             => json_encode(['text' => 'Content for ' . $lessonTitle . ' in the ' . $def['label'] . ' module.']),
                    'sort_order'       => 2,
                ]);

                $lessonNum++;
            }
        }
    }
}
