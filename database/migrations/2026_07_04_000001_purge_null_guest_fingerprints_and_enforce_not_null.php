<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Forward-only migration: purge orphaned guest device records that have
 * a NULL guest_fingerprint and enforce NOT NULL on the column.
 *
 * CONTEXT
 * ──────────────────────────────────────────────────────────────────────
 * The original migration (2026_01_19_100000_create_guest_devices_table)
 * created guest_fingerprint as nullable(). The fingerprint system was
 * introduced later. Any GuestDevice records created before the fingerprint
 * system was active (or during a bug window) may have guest_fingerprint = NULL.
 *
 * Such records can never pass ValidateGuestHeaders validation because the
 * middleware requires the stored fingerprint to match the server-computed
 * HMAC-SHA256 value. A NULL stored fingerprint causes a permanent 409
 * integrity failure — these devices must re-identify via POST /api/guest/identify.
 *
 * WHAT THIS MIGRATION DOES
 * ──────────────────────────────────────────────────────────────────────
 * 1. Deletes all GuestDevice rows where guest_fingerprint IS NULL.
 *    (Their related data — activity logs, attempts — is cleaned up via
 *     onDelete cascade / SET NULL constraints already in place.)
 *
 * 2. Makes guest_fingerprint NOT NULL at the schema level so the condition
 *    can never arise again.
 *
 * 3. Ensures the UNIQUE index on guest_fingerprint exists (idempotent check).
 *
 * ROLLBACK
 * ──────────────────────────────────────────────────────────────────────
 * Rolls back to nullable — deleted rows are NOT restored (they were
 * permanently invalid and cannot be reconstructed without the original
 * device_id + token pair being re-sent by the Flutter app).
 */
return new class extends Migration
{
    public function up(): void
    {
        // ── Step 1: Purge NULL-fingerprint records ───────────────────────
        // These records cannot be authenticated by ValidateGuestHeaders.
        // The Flutter device will receive a 401 "Invalid guest credentials"
        // on its next request and must call POST /api/guest/identify again,
        // which creates a fresh record with a valid fingerprint.
        $deleted = DB::table('guest_devices')
            ->whereNull('guest_fingerprint')
            ->delete();

        if ($deleted > 0) {
            \Illuminate\Support\Facades\Log::info(
                "GuestDevice backfill migration: purged {$deleted} record(s) with NULL guest_fingerprint."
            );
        }

        // ── Step 2: Enforce NOT NULL ─────────────────────────────────────
        $driver = DB::getDriverName();

        if ($driver === 'mysql') {
            DB::statement('ALTER TABLE guest_devices MODIFY guest_fingerprint VARCHAR(64) NOT NULL');
        } elseif ($driver === 'sqlite') {
            // SQLite does not support ALTER COLUMN NOT NULL directly.
            // Use Doctrine DBAL-free approach via Schema::table with change().
            Schema::table('guest_devices', function (Blueprint $table): void {
                $table->string('guest_fingerprint', 64)->nullable(false)->change();
            });
        } else {
            // PostgreSQL / SQL Server
            DB::statement('ALTER TABLE guest_devices ALTER COLUMN guest_fingerprint SET NOT NULL');
        }

        // ── Step 3: Ensure UNIQUE index exists (idempotent) ─────────────
        if (!Schema::hasIndex('guest_devices', 'guest_devices_guest_fingerprint_unique')) {
            Schema::table('guest_devices', function (Blueprint $table): void {
                $table->unique('guest_fingerprint', 'guest_devices_guest_fingerprint_unique');
            });
        }
    }

    public function down(): void
    {
        // Revert to nullable — deleted rows cannot be restored.
        $driver = DB::getDriverName();

        if ($driver === 'mysql') {
            DB::statement('ALTER TABLE guest_devices MODIFY guest_fingerprint VARCHAR(64) NULL');
        } elseif ($driver === 'sqlite') {
            Schema::table('guest_devices', function (Blueprint $table): void {
                $table->string('guest_fingerprint', 64)->nullable()->change();
            });
        } else {
            DB::statement('ALTER TABLE guest_devices ALTER COLUMN guest_fingerprint DROP NOT NULL');
        }
    }
};
