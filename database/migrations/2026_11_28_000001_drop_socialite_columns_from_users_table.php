<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Drop socialite_* columns from users table.
 *
 * Social login (Google + Apple) was removed from the Flutter frontend
 * in Nov 2025. These columns are now dead weight.
 *
 * IMPORTANT: Run only AFTER taking a SiteGround backup.
 * Confirm with Lee before deploying to production.
 *
 * Uses hasColumn() guards on every column so this migration is safely
 * idempotent if run multiple times or on a DB that never had socialite.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $cols = [
                'socialite_id',
                'socialite_provider',
                'socialite_token',
                'socialite_refresh_token',
                'socialite_expires_at',
            ];

            $existing = array_filter($cols, fn ($col) => Schema::hasColumn('users', $col));

            if (! empty($existing)) {
                $table->dropColumn(array_values($existing));
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'socialite_id')) {
                $table->string('socialite_id')->nullable()->after('password');
            }
            if (! Schema::hasColumn('users', 'socialite_provider')) {
                $table->string('socialite_provider')->nullable()->after('socialite_id');
            }
            if (! Schema::hasColumn('users', 'socialite_token')) {
                $table->text('socialite_token')->nullable()->after('socialite_provider');
            }
            if (! Schema::hasColumn('users', 'socialite_refresh_token')) {
                $table->text('socialite_refresh_token')->nullable()->after('socialite_token');
            }
            if (! Schema::hasColumn('users', 'socialite_expires_at')) {
                $table->timestamp('socialite_expires_at')->nullable()->after('socialite_refresh_token');
            }
        });
    }
};
