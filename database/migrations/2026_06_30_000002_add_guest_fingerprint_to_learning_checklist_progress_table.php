<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Add the guest_fingerprint column to learning_checklist_progress so
     * that guests identified solely by IP+User-Agent fingerprint (or
     * the X-Guest-Fingerprint header) can have their checklist progress
     * tracked/queried without throwing a QueryException.
     *
     * The learning_user_progress table received this column in an earlier
     * migration — this fills the same gap for checklist progress.
     */
    public function up(): void
    {
        Schema::table('learning_checklist_progress', function (Blueprint $table) {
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
        Schema::table('learning_checklist_progress', function (Blueprint $table) {
            $table->dropColumn('guest_fingerprint');
        });
    }
};
