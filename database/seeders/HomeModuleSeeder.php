<?php

namespace Database\Seeders;

use App\Models\HomeModule;
use Illuminate\Database\Seeder;

class HomeModuleSeeder extends Seeder
{
    public function run(): void
    {
        HomeModule::truncate();

        $modules = [
            [
                'title'       => 'Learn Lesson',
                'description' => 'Structured lessons in Functional Numeric Harmony — from the fixed chromatic map to advanced harmonic motion.',
                'icon'        => 'uploads/home-modules/icon_lesson.svg',
                'badge_text'  => 'Lesson',
                'badge_color' => '#2457E6',
                'cta_text'    => 'Start',
                'accent_color'=> '#2457E6',
                'module_type' => 'learning_category',
                'module_key'  => 'lesson',
                'is_premium'  => false,
                'is_active'   => true,
                'sort_order'  => 1,
            ],
            [
                'title'       => 'Case Study Analysis',
                'description' => 'See FNH applied to real compositions. Analyse how harmonic flow shapes great music.',
                'icon'        => 'uploads/home-modules/icon_case_study.svg',
                'badge_text'  => 'Analysis',
                'badge_color' => '#8B5CF6',
                'cta_text'    => 'Explore',
                'accent_color'=> '#8B5CF6',
                'module_type' => 'learning_category',
                'module_key'  => 'case_study',
                'is_premium'  => false,
                'is_active'   => true,
                'sort_order'  => 2,
            ],
            [
                'title'       => 'Core Theory',
                'description' => 'Read the foundational framework behind Functional Numeric Harmony in depth.',
                'icon'        => 'uploads/home-modules/icon_core_theory.svg',
                'badge_text'  => 'Reference',
                'badge_color' => '#0877B8',
                'cta_text'    => 'Read',
                'accent_color'=> '#0877B8',
                'module_type' => 'learning_category',
                'module_key'  => 'core_theory',
                'is_premium'  => false,
                'is_active'   => true,
                'sort_order'  => 3,
            ],
            [
                'title'       => 'Harmonic Builder',
                'description' => 'Build harmonic progressions sentence by sentence using the FNH framework.',
                'icon'        => 'uploads/home-modules/icon_harmonic_builder.svg',
                'badge_text'  => 'Studio',
                'badge_color' => '#6B7280',
                'cta_text'    => 'Open',
                'accent_color'=> '#6B7280',
                'module_type' => 'external',
                'module_key'  => 'harmonic_builder',
                'is_premium'  => true,
                'is_active'   => true,
                'sort_order'  => 4,
            ],
            [
                'title'       => 'FNH Architecture',
                'description' => 'Guided templates and creative tools for songwriters, composers and producers to design song structure through FNH.',
                'icon'        => 'uploads/home-modules/icon_fnh_architecture.svg',
                'badge_text'  => 'Creative',
                'badge_color' => '#F59E0B',
                'cta_text'    => 'Begin',
                'accent_color'=> '#F59E0B',
                'module_type' => 'learning_category',
                'module_key'  => 'fnh_architecture',
                'is_premium'  => true,
                'is_active'   => true,
                'sort_order'  => 5,
            ],
            [
                'title'       => 'Functional Ear Training',
                'description' => 'Train your ear to recognise T, S, D and their variations by sound alone.',
                'icon'        => 'uploads/home-modules/icon_ear_training.svg',
                'badge_text'  => 'Ear Training',
                'badge_color' => '#059669',
                'cta_text'    => 'Start',
                'accent_color'=> '#059669',
                'module_type' => 'ear_training',
                'module_key'  => 'ear_training',
                'is_premium'  => false,
                'is_active'   => true,
                'sort_order'  => 6,
            ],
            [
                'title'       => 'Advanced Insights',
                'description' => 'Deeper discoveries behind Functional Numeric Harmony. Uncover what traditional theory left out.',
                'icon'        => 'uploads/home-modules/icon_advanced_insights.svg',
                'badge_text'  => 'Advanced',
                'badge_color' => '#C40E46',
                'cta_text'    => 'Discover',
                'accent_color'=> '#C40E46',
                'module_type' => 'learning_category',
                'module_key'  => 'advanced_insight',
                'is_premium'  => true,
                'is_active'   => true,
                'sort_order'  => 7,
            ],
        ];

        foreach ($modules as $module) {
            HomeModule::create($module);
        }
    }
}
