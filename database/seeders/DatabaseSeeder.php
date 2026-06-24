<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Truncates all tables in FK-safe order (children first, parents last)
     * before re-seeding. This ensures idempotent re-seeding without
     * "Cannot truncate a table referenced in a foreign key constraint" errors.
     */
    /**
     * Disable foreign key checks (works in both MySQL and SQLite).
     */
    private function disableForeignKeyChecks(): void
    {
        $driver = DB::connection()->getDriverName();
        if ($driver === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = OFF');
        } else {
            DB::statement('SET FOREIGN_KEY_CHECKS=0');
        }
    }

    /**
     * Re-enable foreign key checks.
     */
    private function enableForeignKeyChecks(): void
    {
        $driver = DB::connection()->getDriverName();
        if ($driver === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = ON');
        } else {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }
    }

    public function run(): void
    {
        $this->disableForeignKeyChecks();

        // ─── Learning system (deepest children first) ────────────
        DB::table('learning_checklist_progress')->truncate();
        DB::table('learning_page_elements')->truncate();
        DB::table('learning_pages')->truncate();
        DB::table('learning_user_progress')->truncate();

        // ─── Quiz system (children first) ────────────────────────
        DB::table('quiz_attempts')->truncate();
        DB::table('quiz_questions')->truncate();
        DB::table('quizzes')->truncate();

        // ─── Ear training system (children first) ────────────────
        DB::table('ear_training_quiz_attempts')->truncate();
        DB::table('ear_training_questions')->truncate();
        DB::table('ear_training_quizzes')->truncate();
        DB::table('ear_training_levels')->truncate();

        // ─── Learning hierarchy (children before parents) ────────
        DB::table('learnings')->truncate();
        DB::table('learning_groups')->truncate();

        // ─── Users and auth ──────────────────────────────────────
        DB::table('personal_access_tokens')->truncate();
        DB::table('firebase_tokens')->truncate();
        DB::table('device_tokens')->truncate();
        DB::table('user_notification_settings')->truncate();
        DB::table('user_cookie_settings')->truncate();
        DB::table('user_preferences')->truncate();
        DB::table('users')->truncate();

        // ─── Other core tables ───────────────────────────────────
        DB::table('home_modules')->truncate();
        DB::table('guest_access_settings')->truncate();
        DB::table('guest_activity_logs')->truncate();
        DB::table('system_settings')->truncate();
        DB::table('mail_settings')->truncate();
        DB::table('faqs')->truncate();
        DB::table('reviews')->truncate();
        DB::table('email_logs')->truncate();
        DB::table('email_templates')->truncate();
        DB::table('contact_supports')->truncate();
        DB::table('bug_reports')->truncate();
        DB::table('feature_suggestions')->truncate();
        DB::table('chunk_upload_sessions')->truncate();
        DB::table('notifications')->truncate();

        // ─── CMS tables ──────────────────────────────────────────
        DB::table('cms_complete_glossary_items')->truncate();
        DB::table('cms_complete_glossary_sections')->truncate();
        DB::table('cms_complete_glossaries')->truncate();
        DB::table('cms_glossary_terms')->truncate();
        DB::table('cms_glossaries')->truncate();
        DB::table('cms_user_guide_items')->truncate();
        DB::table('cms_user_guide_sections')->truncate();
        DB::table('cms_user_guides')->truncate();
        DB::table('cms_terms_conditions_sections')->truncate();
        DB::table('cms_terms_conditions')->truncate();
        DB::table('cms_privacy_policy_sections')->truncate();
        DB::table('cms_privacy_policies')->truncate();
        DB::table('cms_about_numonix_items')->truncate();
        DB::table('cms_about_numonix_sections')->truncate();
        DB::table('cms_about_numonix')->truncate();

        $this->enableForeignKeyChecks();

        // Call all seeders in dependency-safe order
        $this->call([
            UserSeeder::class,
            SystemSettingSeeder::class,
            MailSettingSeeder::class,
            FaqSeeder::class,
            LearningSeeder::class,
            QuizSeeder::class,
            EarTrainingSeeder::class,
            GuestAccessSettingSeeder::class,
            CmsSeeder::class,
            HomeModuleSeeder::class,
        ]);
    }
}
