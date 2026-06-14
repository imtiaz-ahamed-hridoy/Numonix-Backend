<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'plan_name')) {
                $table->string('plan_name')->nullable()->default('Tier 1')->after('is_subscribed');
            }
            if (!Schema::hasColumn('users', 'next_billing_date')) {
                $table->date('next_billing_date')->nullable()->after('plan_name');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'plan_name')) {
                $table->dropColumn('plan_name');
            }
            if (Schema::hasColumn('users', 'next_billing_date')) {
                $table->dropColumn('next_billing_date');
            }
        });
    }
};
