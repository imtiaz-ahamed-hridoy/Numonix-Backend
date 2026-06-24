<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Add 'tier_3' to the subscription_tier enum so admins can assign
     * a third paid tier from the /admin/user dashboard.
     */
    public function up(): void
    {
        // SQLite doesn't support altering enums — skip on test environments
        if (DB::connection()->getDriverName() === 'sqlite') {
            return;
        }

        DB::statement("ALTER TABLE users MODIFY COLUMN subscription_tier ENUM('free', 'tier_1', 'tier_2', 'tier_3') DEFAULT 'free' NOT NULL");
    }

    /**
     * Reverse the changes.
     */
    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'sqlite') {
            return;
        }

        // Restore the original 3-value enum
        DB::statement("ALTER TABLE users MODIFY COLUMN subscription_tier ENUM('free', 'tier_1', 'tier_2') DEFAULT 'free' NOT NULL");
    }
};
