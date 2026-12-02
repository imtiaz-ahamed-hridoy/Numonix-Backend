<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * PRODUCTION SAFETY: This seeder is blocked in production.
     * To seed in production (with a SiteGround backup taken first),
     * run: php artisan db:seed --env=local   (never use --force in prod)
     */
    public function run(): void
    {
        // ── Production safety guard ───────────────────────────────────────────
        // Prevents accidental db:seed on the live server.
        // This was the likely cause of the Oct 5 database rebuild.
        if (app()->environment('production')) {
            throw new \RuntimeException(
                "\n\n  🚫  Database seeding is BLOCKED in production.\n" .
                "  Take a SiteGround backup first, then contact the lead developer.\n" .
                "  Migrations run via deploy.sh only.\n"
            );
        }

        $this->call([
            UserSeeder::class,
            SystemSettingSeeder::class,
            MailSettingSeeder::class,
            FaqSeeder::class,
            LearningSeeder::class,
            QuizSeeder::class,
            EarTrainingSeeder::class,
            CmsSeeder::class,
            HomeModuleSeeder::class,
            GuestAccessSettingSeeder::class,
            FounderSeeder::class,
        ]);
    }
}
