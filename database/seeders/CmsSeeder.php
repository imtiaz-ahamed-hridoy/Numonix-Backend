<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Page;

class CmsSeeder extends Seeder
{
    public function run()
    {
        // About page (idempotent)
        $about = Page::updateOrCreate(
            ['slug' => 'about'],
            [
                'title' => 'About NumoniX',
                'subtitle' => 'Functional Numeric Harmony (FNH)',
                'published' => true,
                'order' => 1,
                'settings' => ['hero_style' => 'centered']
            ]
        );

        // replace sections to ensure idempotency
        $about->sections()->delete();
        $about->sections()->create([
            'type' => 'intro',
            'order' => 1,
            'content' => [
                'paragraphs' => [
                    'Functional Numeric Harmony (FNH) is a revolutionary approach to understanding music -- one that replaces years of complex traditional study with a clear, intuitive system based on function and flow.',
                    'Where traditional theory focuses on memorising scales, chord names, rules and exceptions, FNH teaches you to feel and see harmony as movement -- how each sound functions within a progression.'
                ],
                'bullets' => [
                    'Compose and improvise with confidence and clarity.',
                    'Understand harmony visually and intuitively.',
                    'Analyse songs and create smooth, expressive transitions.'
                ]
            ]
        ]);

        // Glossary page
        $glossary = Page::updateOrCreate(
            ['slug' => 'glossary'],
            ['title' => 'Glossary', 'published' => true, 'order' => 2]
        );
        $glossary->sections()->delete();
        $glossary->sections()->create([
            'type' => 'glossary_list',
            'order' => 1,
            'content' => [
                ['term' => 'Fixed Numeric Row', 'definition' => '1, 2b, 2, 3, 3#, 4, 4#, 5, 6, 6#, 7, 7# -- no enharmonics.'],
                ['term' => 'T (Tonic)', 'definition' => 'Core: 3. Foundation Chords: 1-3-5, 3-5-7. Resolution point or resting centre.'],
                ['term' => 'S (Subdominant)', 'definition' => 'Core: 6. Foundation Chords: 4-6-1, 6-1-3. Bridges T and D.'],
            ]
        ]);

        // User Guide page
        $guide = Page::updateOrCreate(
            ['slug' => 'user-guide'],
            ['title' => 'User Guide', 'published' => true, 'order' => 3]
        );
        $guide->sections()->delete();
        $guide->sections()->create([
            'type' => 'steps',
            'order' => 1,
            'content' => [
                'steps' => [
                    ['title' => 'Start with the free foundational lessons.', 'body' => 'These will show you the fixed numeric system and the concept of functions: Tonic, Subdominant, and Dominant.'],
                    ['title' => 'Follow the lessons in order.', 'body' => 'FNH is cumulative -- each lesson builds on the last. Develop understanding progressively.'],
                    ['title' => 'Listen actively.', 'body' => 'Each example has an audio demonstration. Notice how each function feels: stable, moving, or resolving.'],
                    ['title' => 'Visualise the flow.', 'body' => 'Pay attention to the Sentence Skeleton diagrams - they show how functions move across beats.']
                ]
            ]
        ]);

        // Complete Glossary page
        $cg = Page::updateOrCreate(
            ['slug' => 'complete-glossary'],
            ['title' => 'Complete Glossary', 'published' => true, 'order' => 4]
        );
        $cg->sections()->delete();
        $cg->sections()->create([
            'type' => 'complete_glossary',
            'order' => 1,
            'content' => [
                'items' => [
                    ['title' => 'I. Fixed Numeric System', 'body' => '1, 2b, 2, 3, 3#, 4, 4#, 5, 6, 6#, 7, 7# -- The 12-note numeric framework of FNH.'],
                    ['title' => 'II. Core Functional Families', 'body' => 'T (Tonic) Core: 3. Foundation Chords: 1-3-5, 3-5-7. Resolution point or resting centre.'],
                ]
            ]
        ]);
    }
}
