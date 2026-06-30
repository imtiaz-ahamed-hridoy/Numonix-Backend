<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Add the guest_fingerprint column to learning_user_progress so
     * that guests identified solely by IP+User-Agent fingerprint
     * (no device headers) can have their progress tracked/queried
     * without throwing a QueryException.
     *
     * All other guest-tracked tables (ear_training_quiz_attempts,
     * quiz_attempts, guest_devices, user_cookie_settings) already
     * have this column — learning_user_progress was overlooked.
     */
    public function up(): void
    {
        Schema::table('learning_user_progress', function (Blueprint $table) {
            $table->string('guest_fingerprint', 64)
                ->nullable()
                ->index()
                ->after('guest_device_id')
                ->comment('SHA-256 hash of IP+UserAgent for guest identification');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('learning_user_progress', function (Blueprint $table) {
            $table->dropColumn('guest_fingerprint');
        });
    }
};
