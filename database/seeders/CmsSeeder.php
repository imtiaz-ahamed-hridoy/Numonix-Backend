<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Page;
use App\Models\PageSection;
use Illuminate\Support\Facades\DB;

class CmsSeeder extends Seeder
{
    public function run(): void
    {
        // ---------------------------------------------------------------
        // ABOUT PAGE
        // ---------------------------------------------------------------
        $about = Page::updateOrCreate(
            ['slug' => 'about'],
            [
                'title'     => 'About NumoniX',
                'subtitle'  => 'Functional Numeric Harmony (FNH)',
                'published' => true,
                'order'     => 1,
            ]
        );
        $about->sections()->delete();

        // Title element
        $about->sections()->create([
            'type'     => 'title',
            'order'    => 1,
            'content'  => ['text' => 'Welcome to NumoniX'],
            'settings' => [],
        ]);

        // Subtitle
        $about->sections()->create([
            'type'     => 'subtitle',
            'order'    => 2,
            'content'  => ['text' => 'Functional Numeric Harmony (FNH)'],
            'settings' => [],
        ]);

        // Main intro paragraph
        $about->sections()->create([
            'type'  => 'text',
            'order' => 3,
            'content' => [
                'text' => "Functional Numeric Harmony (FNH) is a revolutionary approach to understanding music — one that replaces years of complex traditional study with a clear, intuitive system based on function and flow.\n\nWhere traditional theory focuses on memorising scales, chord names, rules and exceptions, FNH teaches you to feel and see harmony as movement — how each sound functions within a progression.",
            ],
            'settings' => [],
        ]);

        // Key insight box
        $about->sections()->create([
            'type'  => 'key_insight',
            'order' => 4,
            'content' => [
                'title'   => 'Our Mission',
                'text'    => 'To make musical understanding accessible, intuitive, and universal — removing the gatekeeping of traditional music theory.',
                'variant' => 'accent',
                'accent'  => '#2457E6',
            ],
            'settings' => [],
        ]);

        // Section label — "The Future of NumoniX"
        $about->sections()->create([
            'type'     => 'section_label',
            'order'    => 5,
            'content'  => ['text' => 'The Future of NumoniX'],
            'settings' => [],
        ]);

        // Bullet list for future features
        $about->sections()->create([
            'type'  => 'bullet_list',
            'order' => 6,
            'content' => [
                'items' => [
                    'Compose and improvise with confidence and clarity.',
                    'Understand harmony visually and intuitively.',
                    'Analyse songs and create smooth, expressive transitions.',
                    'Songwriting Lab — a creative space for FNH-based composition.',
                    'AI Flow Analyser — real-time harmonic analysis powered by AI.',
                ],
            ],
            'settings' => [],
        ]);

        // Card list of core concepts
        $about->sections()->create([
            'type'  => 'card_list',
            'order' => 7,
            'content' => [
                'items' => [
                    ['title' => 'Tonic (T)', 'body' => 'The resolution point. Core: 3. Foundation Chords: 1-3-5, 3-5-7.'],
                    ['title' => 'Subdominant (S)', 'body' => 'The bridge. Core: 6. Foundation Chords: 4-6-1, 6-1-3.'],
                    ['title' => 'Dominant (D)', 'body' => 'The tension. Core: 5. Foundation Chords: 5-7-2, 7-2-4.'],
                ],
                'variant' => 'soft',
            ],
            'settings' => [],
        ]);

        // ---------------------------------------------------------------
        // COMPLETE GLOSSARY PAGE
        // ---------------------------------------------------------------
        $cg = Page::updateOrCreate(
            ['slug' => 'complete-glossary'],
            ['title' => 'Complete Glossary', 'published' => true, 'order' => 2]
        );
        $cg->sections()->delete();

        // Section I — Fixed Numeric System
        $cg->sections()->create([
            'type'  => 'glossary_list',
            'order' => 1,
            'content' => [
                'items' => [
                    ['title' => '1, 2b, 2, 3, 3#, 4, 4#, 5, 6, 6#, 7, 7#', 'body' => 'The 12-note numeric framework of FNH. Each position has a single fixed name — no enharmonics.'],
                    ['title' => 'Enharmonics', 'body' => 'No enharmonics exist in FNH. Every pitch has exactly one numeric name.'],
                    ['title' => 'Tonic Root (1)', 'body' => 'The anchor note from which all other positions are measured.'],
                ],
            ],
            'settings' => ['title' => 'I. Fixed Numeric System'],
        ]);

        // Section II — Core Functional Families
        $cg->sections()->create([
            'type'  => 'glossary_list',
            'order' => 2,
            'content' => [
                'items' => [
                    ['title' => 'T (Tonic)', 'body' => 'Core: 3. Foundation Chords: 1-3-5, 3-5-7. Resolution point or resting centre.'],
                    ['title' => 'S (Subdominant)', 'body' => 'Core: 6. Foundation Chords: 4-6-1, 6-1-3. Bridges T and D.'],
                    ['title' => 'D (Dominant)', 'body' => 'Core: 5. Foundation Chords: 5-7-2, 7-2-4. High tension driving to T.'],
                ],
            ],
            'settings' => ['title' => 'II. Core Functional Families'],
        ]);

        // Section III — Sentence Structure
        $cg->sections()->create([
            'type'  => 'glossary_list',
            'order' => 3,
            'content' => [
                'items' => [
                    ['title' => 'Sentence Skeleton', 'body' => 'A beat-by-beat grid showing the functional flow (T, S, D) across a musical phrase.'],
                    ['title' => 'Functional Flow', 'body' => 'The movement of harmony through the three families across time.'],
                    ['title' => 'Cadence', 'body' => 'A functional resolution, typically D → T, that marks the end of a phrase.'],
                    ['title' => 'Loop', 'body' => 'A repeating sentence pattern, common in popular music and jazz.'],
                ],
            ],
            'settings' => ['title' => 'III. Sentence Structure'],
        ]);

        // Section IV — Chord Extensions
        $cg->sections()->create([
            'type'  => 'glossary_list',
            'order' => 4,
            'content' => [
                'items' => [
                    ['title' => 'Foundation Chord', 'body' => 'A three-note chord built from the core notes of one functional family.'],
                    ['title' => 'Extension', 'body' => 'A note added above a triad from the same functional family to enrich the chord.'],
                    ['title' => 'Color Tone', 'body' => 'An expressive extension that adds texture without changing function.'],
                    ['title' => 'Avoid Note', 'body' => 'A note from a different function that creates dissonance within a chord.'],
                ],
            ],
            'settings' => ['title' => 'IV. Chord Extensions'],
        ]);

        // ---------------------------------------------------------------
        // USER GUIDE PAGE — uses tab_group element type as tab dividers
        // ---------------------------------------------------------------
        $guide = Page::updateOrCreate(
            ['slug' => 'user-guide'],
            ['title' => 'User Guide', 'published' => true, 'order' => 3]
        );
        $guide->sections()->delete();

        // ── TAB DIVIDER: Welcome ──────────────────────────────────────────
        $guide->sections()->create([
            'type'     => 'tab_group',
            'order'    => 1,
            'content'  => ['tab_name' => 'Welcome', 'heading' => 'Welcome to NumoniX'],
            'settings' => [],
        ]);

        // Intro text paragraph (matches UI image)
        $guide->sections()->create([
            'type'  => 'text',
            'order' => 2,
            'content' => [
                'text' => 'FNH teaches you to see the relationships between sounds -- the gravitational pull of each function within music.',
            ],
            'settings' => [],
        ]);

        // Section label (matches UI image)
        $guide->sections()->create([
            'type'     => 'section_label',
            'order'    => 3,
            'content'  => ['text' => 'How to Approach Learning FNH'],
            'settings' => [],
        ]);

        $guide->sections()->create([
            'type'  => 'card_list',
            'order' => 4,
            'content' => [
                'items' => [
                    ['title' => '1. Start with the free foundational lessons.', 'body' => 'These will show you the fixed numeric system and the concept of functions: Tonic, Subdominant, and Dominant.'],
                    ['title' => '2. Follow the lessons in order.', 'body' => 'FNH is cumulative — each lesson builds on the last. Develop understanding progressively.'],
                    ['title' => '3. Listen actively.', 'body' => 'Each example has an audio demonstration. Notice how each function feels: stable, moving, or resolving.'],
                    ['title' => '4. Visualise the flow.', 'body' => 'Pay attention to the Sentence Skeleton diagrams — they show how functions move across beats.'],
                ],
            ],
            'settings' => [],
        ]);

        // ── TAB DIVIDER: Tier 2 Builder ───────────────────────────────────
        $guide->sections()->create([
            'type'     => 'tab_group',
            'order'    => 5,
            'content'  => ['tab_name' => 'Tier 2 Builder', 'heading' => 'Tier 2 Builder Guide'],
            'settings' => [],
        ]);

        $guide->sections()->create([
            'type'  => 'card_list',
            'order' => 6,
            'content' => [
                'items' => [
                    ['title' => '1. Select a builder tool.', 'body' => 'Choose from our range of tier 2 functional builders to craft your next progression.'],
                    ['title' => '2. Apply functional flows.', 'body' => 'Use the drag and drop interface to map out T, S, and D flows across your composition.'],
                    ['title' => '3. Export or share.', 'body' => 'Once satisfied, export your progression as a chart or share it directly within the app.'],
                ],
            ],
            'settings' => [],
        ]);

        // ── TAB DIVIDER: Tips & Tricks ────────────────────────────────────
        $guide->sections()->create([
            'type'     => 'tab_group',
            'order'    => 7,
            'content'  => ['tab_name' => 'Tips & Tricks', 'heading' => 'Pro Tips for Learning FNH'],
            'settings' => [],
        ]);

        $guide->sections()->create([
            'type'  => 'bullet_list',
            'order' => 8,
            'content' => [
                'items' => [
                    'Use the progress check at the end of each lesson to self-assess before moving on.',
                    'Return to the glossary whenever a new term is introduced.',
                    'Practice identifying T, S, and D in songs you already know.',
                    'Use the ear training section to sharpen your ability to hear functions.',
                ],
            ],
            'settings' => [],
        ]);

        // ---------------------------------------------------------------
        // GLOSSARY PAGE (Simple reference glossary)
        // ---------------------------------------------------------------
        $glossary = Page::updateOrCreate(
            ['slug' => 'glossary'],
            ['title' => 'Glossary', 'published' => true, 'order' => 4]
        );
        $glossary->sections()->delete();

        $glossary->sections()->create([
            'type'  => 'title',
            'order' => 1,
            'content' => ['text' => 'FNH Glossary'],
            'settings' => [],
        ]);

        $glossary->sections()->create([
            'type'  => 'glossary_list',
            'order' => 2,
            'content' => [
                'items' => [
                    ['title' => 'Fixed Numeric Row', 'body' => '1, 2b, 2, 3, 3#, 4, 4#, 5, 6, 6#, 7, 7# — no enharmonics.'],
                    ['title' => 'T (Tonic)', 'body' => 'Core: 3. Foundation Chords: 1-3-5, 3-5-7. Resolution point or resting centre.'],
                    ['title' => 'S (Subdominant)', 'body' => 'Core: 6. Foundation Chords: 4-6-1, 6-1-3. Bridges T and D.'],
                    ['title' => 'D (Dominant)', 'body' => 'Core: 5. Foundation Chords: 5-7-2, 7-2-4. High tension driving to T.'],
                    ['title' => 'Sentence Skeleton', 'body' => 'A beat-by-beat functional map of a harmonic phrase.'],
                    ['title' => 'Foundation Chord', 'body' => 'A triad built from the core notes of a functional family.'],
                ],
            ],
            'settings' => [],
        ]);
    }
}
