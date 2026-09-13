<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Creates a database-backed configuration for RevenueCat product
     * entitlement → subscription tier mappings. Admins can add/edit
     * products via the dashboard without deploying code changes.
     *
     * Seeded defaults: tier_1_access, tier_2_access, tier_3_access.
     */
    public function up(): void
    {
        Schema::dropIfExists('revenuecat_products');
    }

    /**
     * Reverse the changes.
     */
    public function down(): void
    {
        // No down migration as the table is being removed
    }
};
