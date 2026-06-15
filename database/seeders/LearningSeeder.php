<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Learning;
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
        Learning::truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        $this->seedLesson();
        $this->seedLesson2();
        $this->seedCoreTheory();
        $this->seedCoreTheory2();
        $this->seedAdvancedInsight();
        $this->seedAdvancedInsight2();
        $this->seedAllElementsDemo();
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
            ['learning_page_id' => $p1->id, 'type' => 'table',       'data' => json_encode(['headers' => ['Family', 'Core Note', 'Feel'], 'rows' => [['Tonic (T)', '3', 'Stable, at rest'], ['Subdominant (S)', '6', 'Moving away or towards'], ['Dominant (D)', '5', 'Tension, needing resolution']]]), 'sort_order' => 3, 'file_url' => null, 'created_at' => now(), 'updated_at' => now()],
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
            ['learning_page_id' => $p2->id, 'type' => 'exercise',      'data' => json_encode(['text' => 'Identify the function of the following chords based on their core notes.', 'cards' => [['title' => 'a)', 'body' => 'Core: 3 → Function: T'], ['title' => 'b)', 'body' => 'Core: 5 → Function: D'], ['title' => 'c)', 'body' => 'Core: 6 → Function: S']]]), 'sort_order' => 4, 'file_url' => null, 'created_at' => now(), 'updated_at' => now()],
            ['learning_page_id' => $p2->id, 'type' => 'button',        'data' => json_encode(['text' => 'Take the Quiz', 'action' => 'quiz']), 'sort_order' => 5, 'file_url' => null, 'created_at' => now(), 'updated_at' => now()],
            ['learning_page_id' => $p2->id, 'type' => 'navigation',    'data' => json_encode(['previous_label' => 'The Three Families', 'next_label' => 'Core Rules']), 'sort_order' => 6, 'file_url' => null, 'created_at' => now(), 'updated_at' => now()],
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
            ['learning_page_id' => $p1->id, 'type' => 'highlight_text', 'data' => json_encode(['text' => '1 · 2b · 2 · 3 · 3# · 4 · 4# · 5 · 6 · 6# · 7 · 7#']), 'sort_order' => 2, 'file_url' => null, 'created_at' => now(), 'updated_at' => now()],
            ['learning_page_id' => $p1->id, 'type' => 'text',          'data' => json_encode(['text' => 'FNH uses a fixed, unambiguous numeric row from 1 to 7#. Unlike traditional note names, every pitch has exactly one name — no enharmonics.']), 'sort_order' => 3, 'file_url' => null, 'created_at' => now(), 'updated_at' => now()],
            ['learning_page_id' => $p1->id, 'type' => 'bullet_list',   'data' => json_encode(['items' => ['12 fixed positions — each unique.', 'No enharmonic equivalents (no B# = C).', 'Works the same in every key.']]), 'sort_order' => 4, 'file_url' => null, 'created_at' => now(), 'updated_at' => now()],
            ['learning_page_id' => $p1->id, 'type' => 'glossary_list', 'data' => json_encode(['items' => [['title' => '1 (One)', 'body' => 'The tonic root. The anchor of all harmony.'], ['title' => '3 (Three)', 'body' => 'Core note of the Tonic (T) function.'], ['title' => '5 (Five)', 'body' => 'Core note of the Dominant (D) function.'], ['title' => '6 (Six)', 'body' => 'Core note of the Subdominant (S) function.']]]), 'sort_order' => 5, 'file_url' => null, 'created_at' => now(), 'updated_at' => now()],
            ['learning_page_id' => $p1->id, 'type' => 'progress_check', 'data' => json_encode(['items' => ['I can name all 12 positions in order.', 'I understand why there are no enharmonics.', 'I know which numbers are the core notes of T, S, D.'], 'footer' => 'Check all to continue']), 'sort_order' => 6, 'file_url' => null, 'created_at' => now(), 'updated_at' => now()],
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
            ['learning_page_id' => $p1->id, 'type' => 'card_list',    'data' => json_encode(['items' => [['title' => 'Foundation Chord 1', 'body' => '1 – 3 – 5'], ['title' => 'Foundation Chord 2', 'body' => '3 – 5 – 7'], ['title' => 'Extended Chord', 'body' => '1 – 3 – 5 – 7']]]), 'sort_order' => 3, 'file_url' => null, 'created_at' => now(), 'updated_at' => now()],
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
            ['learning_page_id' => $p2->id, 'type' => 'navigation',   'data' => json_encode(['previous_label' => 'Tonic (T)', 'next_label' => 'Subdominant & Dominant']), 'sort_order' => 6, 'file_url' => null, 'created_at' => now(), 'updated_at' => now()],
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
            ['learning_page_id' => $p1->id, 'type' => 'quote',          'data' => json_encode(['text' => 'Harmony is not about what notes you play — it is about how those notes move.', 'attribution' => 'FNH Core Principle']), 'sort_order' => 5, 'file_url' => null, 'created_at' => now(), 'updated_at' => now()],
            ['learning_page_id' => $p1->id, 'type' => 'progress_check', 'data' => json_encode(['items' => ['I can read a sentence visual and identify each function.', 'I understand why T resolves tension.', 'I can predict the next function from any point in the pattern.'], 'footer' => 'Confirm you understand before proceeding']), 'sort_order' => 6, 'file_url' => null, 'created_at' => now(), 'updated_at' => now()],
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
            ['learning_page_id' => $p1->id, 'type' => 'progress_check', 'data' => json_encode(['items' => ['I understand the difference between T, S, and D.', 'I can read a sentence skeleton.', 'I know how to identify the core note of a chord.'], 'footer' => 'Check all to continue']), 'sort_order' => 5, 'file_url' => null, 'created_at' => now(), 'updated_at' => now()],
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
            ['learning_page_id' => $p1->id, 'type' => 'glossary_list', 'data' => json_encode(['items' => [['title' => 'Triad', 'body' => 'A three-note chord built from the foundation notes of a functional family.'], ['title' => 'Extension', 'body' => 'Adding higher-register notes from the same function to enrich the chord color.'], ['title' => 'Color Tone', 'body' => 'A note added for texture that does not change the fundamental function.'], ['title' => 'Avoid Note', 'body' => 'A note from a different function that creates unwanted tension within a chord.']]]), 'sort_order' => 4, 'file_url' => null, 'created_at' => now(), 'updated_at' => now()],
            ['learning_page_id' => $p1->id, 'type' => 'card_list',   'data' => json_encode(['items' => [['title' => 'Step 1', 'body' => 'Start with the foundation triad of your chosen function.'], ['title' => 'Step 2', 'body' => 'Identify additional notes from the same function family.'], ['title' => 'Step 3', 'body' => 'Layer those notes above the triad to build the extension.'], ['title' => 'Step 4', 'body' => 'Listen — does the chord still feel like T, S, or D?']]]), 'sort_order' => 5, 'file_url' => null, 'created_at' => now(), 'updated_at' => now()],
            ['learning_page_id' => $p1->id, 'type' => 'button',      'data' => json_encode(['text' => 'Continue to Practice', 'action' => 'next']), 'sort_order' => 6, 'file_url' => null, 'created_at' => now(), 'updated_at' => now()],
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
            // 5. rich_text
            [
                'learning_page_id' => $p1->id,
                'type'       => 'rich_text',
                'data'       => json_encode([
                    'html' => '<p>This is a <strong>rich text</strong> element with <em>italic</em>, <strong>bold</strong>, and <u>underlined</u> text.</p><p>It supports <span style="color:#2457E6">colored text</span> and multiple paragraphs.</p><ul><li>Rich text list item one</li><li>Rich text list item two</li></ul>',
                ]),
                'sort_order' => $order++,
                'file_url'   => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            // 6. highlight_text
            [
                'learning_page_id' => $p1->id,
                'type'       => 'highlight_text',
                'data'       => json_encode([
                    'text'    => '1 · 2b · 2 · 3 · 3# · 4 · 4# · 5 · 6 · 6# · 7 · 7#',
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
            // 10. table
            [
                'learning_page_id' => $p1->id,
                'type'       => 'table',
                'data'       => json_encode([
                    'headers' => ['Function', 'Core Note', 'Foundation Chords', 'Feel'],
                    'rows'    => [
                        ['Tonic (T)', '3', '1-3-5 · 3-5-7', 'Stable, at rest'],
                        ['Subdominant (S)', '6', '4-6-1 · 6-1-3', 'Moving, away'],
                        ['Dominant (D)', '5', '5-7-2 · 7-2-4', 'Tension, pull'],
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
            // 13. quote
            [
                'learning_page_id' => $p1->id,
                'type'       => 'quote',
                'data'       => json_encode([
                    'text'        => 'Harmony is not about what notes you play — it is about how those notes move.',
                    'attribution' => 'FNH Core Principle',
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
            // 17. cycle_player
            [
                'learning_page_id' => $p2->id,
                'type'       => 'cycle_player',
                'data'       => json_encode([
                    'title'       => 'Functional Cycle Player',
                    'description' => 'Tap play to hear the functional cycle in action.',
                    'steps'       => [
                        ['label' => 'T', 'note' => '3', 'color' => '#2457E6'],
                        ['label' => 'S', 'note' => '6', 'color' => '#0877B8'],
                        ['label' => 'D', 'note' => '5', 'color' => '#C40E46'],
                        ['label' => 'T', 'note' => '3', 'color' => '#2457E6'],
                    ],
                ]),
                'sort_order' => $order++,
                'file_url'   => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            // 18. tabs
            [
                'learning_page_id' => $p2->id,
                'type'       => 'tabs',
                'data'       => json_encode([
                    'tabs' => [
                        [
                            'label' => 'Tonic',
                            'content' => [
                                ['type' => 'text', 'data' => ['text' => 'The Tonic (T) family represents stability and rest. Its core note is 3.']],
                                ['type' => 'highlight_text', 'data' => ['text' => 'Foundation Chords: 1-3-5 and 3-5-7']],
                            ],
                        ],
                        [
                            'label' => 'Subdominant',
                            'content' => [
                                ['type' => 'text', 'data' => ['text' => 'The Subdominant (S) family bridges T and D. Its core note is 6.']],
                                ['type' => 'highlight_text', 'data' => ['text' => 'Foundation Chords: 4-6-1 and 6-1-3']],
                            ],
                        ],
                        [
                            'label' => 'Dominant',
                            'content' => [
                                ['type' => 'text', 'data' => ['text' => 'The Dominant (D) family creates tension. Its core note is 5.']],
                                ['type' => 'highlight_text', 'data' => ['text' => 'Foundation Chords: 5-7-2 and 7-2-4']],
                            ],
                        ],
                    ],
                ]),
                'sort_order' => $order++,
                'file_url'   => null,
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
            // 20. card_list
            [
                'learning_page_id' => $p2->id,
                'type'       => 'card_list',
                'data'       => json_encode([
                    'items' => [
                        ['title' => 'Step 1: Listen', 'body' => 'Play the chord and listen to its overall feel. Does it feel stable, moving, or tense?'],
                        ['title' => 'Step 2: Identify', 'body' => 'Find the core note. Is it 3 (T), 6 (S), or 5 (D)?'],
                        ['title' => 'Step 3: Classify', 'body' => 'Assign the chord to its functional family based on the core note.'],
                        ['title' => 'Step 4: Verify', 'body' => 'Check the other notes — do they belong to the same family?'],
                    ],
                ]),
                'sort_order' => $order++,
                'file_url'   => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            // 21. glossary_list
            [
                'learning_page_id' => $p2->id,
                'type'       => 'glossary_list',
                'data'       => json_encode([
                    'items' => [
                        ['title' => 'Tonic (T)', 'body' => 'The function that represents stability and rest. Core note: 3.'],
                        ['title' => 'Subdominant (S)', 'body' => 'The function that bridges T and D, representing motion. Core note: 6.'],
                        ['title' => 'Dominant (D)', 'body' => 'The function that creates tension and drives resolution. Core note: 5.'],
                        ['title' => 'Core Note', 'body' => 'The defining note of a functional family (3 for T, 6 for S, 5 for D).'],
                        ['title' => 'Cadence', 'body' => 'A chord progression that moves through T → S → D → T.'],
                    ],
                ]),
                'sort_order' => $order++,
                'file_url'   => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            // 22. sentence_visual
            [
                'learning_page_id' => $p2->id,
                'type'       => 'sentence_visual',
                'data'       => json_encode([
                    'title'          => 'Standard Cadence Pattern',
                    'playback_label' => 'Play Example',
                    'sentence'       => [
                        'rows' => [
                            ['Beat', '1', '2', '3', '4'],
                            ['Function', 'T', 'S', 'D', 'T'],
                            ['Core Note', '3', '6', '5', '3'],
                        ],
                    ],
                ]),
                'sort_order' => $order++,
                'file_url'   => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            // 23. exercise
            [
                'learning_page_id' => $p2->id,
                'type'       => 'exercise',
                'data'       => json_encode([
                    'text'  => 'Identify the function of each chord based on its core note:',
                    'cards' => [
                        ['title' => 'Question 1', 'body' => 'Core Note: 3 → Function: ?'],
                        ['title' => 'Question 2', 'body' => 'Core Note: 5 → Function: ?'],
                        ['title' => 'Question 3', 'body' => 'Core Note: 6 → Function: ?'],
                    ],
                ]),
                'sort_order' => $order++,
                'file_url'   => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            // 24. progress_check
            [
                'learning_page_id' => $p2->id,
                'type'       => 'progress_check',
                'data'       => json_encode([
                    'items'  => [
                        'I can name all 12 notes of the numeric row.',
                        'I understand the three functional families.',
                        'I can identify core notes by ear.',
                        'I can read a sentence visual.',
                    ],
                    'footer' => 'Check all items to continue',
                ]),
                'sort_order' => $order++,
                'file_url'   => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            // 25. button
            [
                'learning_page_id' => $p2->id,
                'type'       => 'button',
                'data'       => json_encode([
                    'text'    => 'Take the Quiz',
                    'action'  => 'quiz',
                ]),
                'sort_order' => $order++,
                'file_url'   => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            // 26. navigation
            [
                'learning_page_id' => $p2->id,
                'type'       => 'navigation',
                'data'       => json_encode([
                    'previous_label' => 'Text & Info Elements',
                    'next_label'     => 'Lesson Summary',
                ]),
                'sort_order' => $order++,
                'file_url'   => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}
