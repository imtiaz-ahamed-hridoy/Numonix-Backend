<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Minimal seeder for tests that need seed data.
 *
 * Unlike DatabaseSeeder, this does NOT truncate any tables — cleanup is
 * handled by RefreshDatabase or DatabaseTransactions. It only calls the
 * seeders that provide the data tests depend on.
 */
class TestDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            // Content access defaults (limits, toggles, hidden categories)
            GuestAccessSettingSeeder::class,

            // Learning content with pages and elements
            LearningSeeder::class,

            // Quizzes tied to lessons
            QuizSeeder::class,

            // Ear training levels, quizzes, and questions
            EarTrainingSeeder::class,

            // Home page modules
            HomeModuleSeeder::class,

            // System settings (used by /api/system-setting)
            SystemSettingSeeder::class,

            // FAQs
            FaqSeeder::class,
        ]);
    }
}
