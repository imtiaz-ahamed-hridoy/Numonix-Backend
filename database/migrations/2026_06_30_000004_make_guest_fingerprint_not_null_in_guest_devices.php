<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Make guest_fingerprint NOT NULL and ensure it has a proper unique index.
     *
     * With the HMAC-based fingerprint approach, guest_fingerprint is always
     * deterministically generated server-side from device_id + token + APP_KEY.
     * It is never null. The original migration allowed nulls, which is no
     * longer valid for the new security model.
     *
     * Uses raw SQL for ALTER COLUMN to avoid requiring doctrine/dbal.
     */
    public function up(): void
    {
        // Make guest_fingerprint NOT NULL using raw SQL (avoids doctrine/dbal dependency)
        $driver = DB::getDriverName();

        if ($driver === 'mysql') {
            DB::statement('ALTER TABLE guest_devices MODIFY guest_fingerprint VARCHAR(64) NOT NULL');
        } elseif ($driver === 'sqlite') {
            DB::statement('CREATE TABLE guest_devices_new AS SELECT * FROM guest_devices');
            // SQLite approach for NOT NULL
            DB::statement('ALTER TABLE guest_devices RENAME TO guest_devices_old');
            // Re-create with NOT NULL constraint — but simpler: just use pragma
            Schema::table('guest_devices', function (Blueprint $table) {
                $table->string('guest_fingerprint', 64)->nullable(false)->change();
            });
        } else {
            // PostgreSQL, SQL Server — use standard SQL
            DB::statement('ALTER TABLE guest_devices ALTER COLUMN guest_fingerprint SET NOT NULL');
        }

        // Ensure unique index exists
        if (!Schema::hasIndex('guest_devices', 'guest_devices_guest_fingerprint_unique')) {
            Schema::table('guest_devices', function (Blueprint $table): void {
                $table->unique('guest_fingerprint', 'guest_devices_guest_fingerprint_unique');
            });
        }
    }

    /**
     * Reverse the migration — revert to nullable.
     */
    public function down(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'mysql') {
            DB::statement('ALTER TABLE guest_devices MODIFY guest_fingerprint VARCHAR(64) NULL');
        } elseif ($driver === 'sqlite') {
            Schema::table('guest_devices', function (Blueprint $table) {
                $table->string('guest_fingerprint', 64)->nullable()->change();
            });
        } else {
            DB::statement('ALTER TABLE guest_devices ALTER COLUMN guest_fingerprint DROP NOT NULL');
        }

        // Drop unique index if it exists
        if (Schema::hasIndex('guest_devices', 'guest_devices_guest_fingerprint_unique')) {
            Schema::table('guest_devices', function (Blueprint $table): void {
                $table->dropUnique('guest_devices_guest_fingerprint_unique');
            });
        }
    }
};
