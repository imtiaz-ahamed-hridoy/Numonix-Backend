<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Removes 'free' from the subscription_tier ENUM.
     * All existing 'free' records are migrated to 'tier_1'.
     * Only 3 tiers remain: tier_1, tier_2, tier_3.
     */
    public function up(): void
    {
        if (DB::connection()->getDriverName() === 'sqlite') {
            return;
        }

        // First, migrate all existing 'free' records to 'tier_1'
        DB::statement("UPDATE users SET subscription_tier = 'tier_1' WHERE subscription_tier = 'free' OR subscription_tier IS NULL OR subscription_tier = ''");

        // Now modify the ENUM to only allow tier_1, tier_2, tier_3 with default tier_1
        DB::statement("ALTER TABLE users MODIFY COLUMN subscription_tier ENUM('tier_1', 'tier_2', 'tier_3') DEFAULT 'tier_1' NOT NULL");
    }

    /**
     * Reverse the changes.
     */
    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'sqlite') {
            return;
        }

        // Restore the original 4-value enum (including 'free' for backward compat)
        DB::statement("ALTER TABLE users MODIFY COLUMN subscription_tier ENUM('free', 'tier_1', 'tier_2', 'tier_3') DEFAULT 'tier_1' NOT NULL");
    }
};
