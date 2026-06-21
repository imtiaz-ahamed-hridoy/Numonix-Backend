<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Adds a guest_fingerprint column (SHA-256 hash of IP + User-Agent)
     * to quiz_attempts so that each guest device can securely access
     * only its own attempts.
     */
    public function up(): void
    {
        Schema::table('quiz_attempts', function (Blueprint $table) {
            $table->string('guest_fingerprint', 64)
                ->nullable()
                ->after('user_id')
                ->comment('SHA-256 hash of IP+UserAgent for guest identification');

            // Index for fast lookups by fingerprint (not unique — one device may have multiple attempts)
            $table->index('guest_fingerprint');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('quiz_attempts', function (Blueprint $table) {
            $table->dropIndex(['guest_fingerprint']);
            $table->dropColumn('guest_fingerprint');
        });
    }
};
