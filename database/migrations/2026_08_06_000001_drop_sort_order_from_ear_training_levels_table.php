<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Remove the `sort_order` column from `ear_training_levels`.
 *
 * Stage ordering is implicit — exactly 3 stages exist in fixed order
 * (beginner → intermediate → advance), driven by `id`. The column was already
 * removed from the create-table migration for fresh installs; this migration
 * cleans up existing deployments that still carry the column (and its index).
 */
return new class extends Migration
{
    public function up(): void
    {
        // Fresh installs never created the column — nothing to do.
        if (! Schema::hasColumn('ear_training_levels', 'sort_order')) {
            return;
        }

        Schema::table('ear_training_levels', function (Blueprint $table) {
            if (Schema::hasIndex('ear_training_levels', 'ear_training_levels_sort_order_index')) {
                $table->dropIndex('ear_training_levels_sort_order_index');
            }

            $table->dropColumn('sort_order');
        });
    }

    public function down(): void
    {
        // Column already present — nothing to restore.
        // Note: on a fresh install up() was a no-op, so rolling back here would
        // re-add the column the create migration no longer defines. That only
        // happens if someone rollbacks a single migration on a fresh DB
        // (normal fresh installs use migrate:fresh), so it is accepted.
        if (Schema::hasColumn('ear_training_levels', 'sort_order')) {
            return;
        }

        Schema::table('ear_training_levels', function (Blueprint $table) {
            $table->unsignedTinyInteger('sort_order')->default(0)->comment('Display order of stages');
            $table->index(['sort_order'], 'ear_training_levels_sort_order_index');
        });
    }
};
