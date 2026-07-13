<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Adds explicit indexes to foreign key columns that were originally
     * defined with manual foreign() calls but without ->index().
     */
    public function up(): void
    {
        Schema::table('learning_user_progress', function (Blueprint $table) {
            $table->index('guest_device_id', 'learning_user_progress_guest_device_id_index');
        });

        Schema::table('learning_checklist_progress', function (Blueprint $table) {
            $table->index('guest_device_id', 'learning_checklist_progress_guest_device_id_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('learning_user_progress', function (Blueprint $table) {
            $table->dropIndex('learning_user_progress_guest_device_id_index');
        });

        Schema::table('learning_checklist_progress', function (Blueprint $table) {
            $table->dropIndex('learning_checklist_progress_guest_device_id_index');
        });
    }
};
