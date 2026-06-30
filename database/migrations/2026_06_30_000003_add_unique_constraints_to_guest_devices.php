<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add unique constraints to guest_devices for data integrity.
     *
     * Prevents duplicate device_id, token, and guest_fingerprint values
     * which would cause race conditions and data mismatch for guest tracking.
     */
    public function up(): void
    {
        // Add unique constraints conditionally to handle partial runs
        if (!Schema::hasIndex('guest_devices', 'guest_devices_device_id_unique')) {
            Schema::table('guest_devices', function (Blueprint $table): void {
                $table->unique('device_id', 'guest_devices_device_id_unique');
            });
        }

        if (!Schema::hasIndex('guest_devices', 'guest_devices_token_unique')) {
            Schema::table('guest_devices', function (Blueprint $table): void {
                $table->unique('token', 'guest_devices_token_unique');
            });
        }

        if (!Schema::hasIndex('guest_devices', 'guest_devices_guest_fingerprint_unique')) {
            Schema::table('guest_devices', function (Blueprint $table): void {
                $table->unique('guest_fingerprint', 'guest_devices_guest_fingerprint_unique');
            });
        }
    }

    /**
     * Reverse the migration.
     */
    public function down(): void
    {
        Schema::table('guest_devices', function (Blueprint $table): void {
            $table->dropUnique('guest_devices_device_id_unique');
            $table->dropUnique('guest_devices_token_unique');
            $table->dropUnique('guest_devices_guest_fingerprint_unique');
        });
    }
};
