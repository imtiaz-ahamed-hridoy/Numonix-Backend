<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'subscription_tier')) {
                $table->enum('subscription_tier', ['free', 'tier_1', 'tier_2'])
                      ->default('free')
                      ->after('is_subscribed');
            }
            if (!Schema::hasColumn('users', 'rc_customer_id')) {
                $table->string('rc_customer_id')->nullable()->after('subscription_tier');
            }
            if (!Schema::hasColumn('users', 'rc_entitlement')) {
                $table->string('rc_entitlement')->nullable()->after('rc_customer_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $columns = ['subscription_tier', 'rc_customer_id', 'rc_entitlement'];
            foreach ($columns as $col) {
                if (Schema::hasColumn('users', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
