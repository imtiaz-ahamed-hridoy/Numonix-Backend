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
        Schema::create('revenuecat_products', function (Blueprint $table) {
            $table->id();
            $table->string('entitlement_id', 100)->unique()
                  ->comment('RevenueCat entitlement identifier (e.g. tier_1_access)');
            $table->string('tier', 50)->unique()
                  ->comment('Internal subscription tier (e.g. tier_1, tier_2, tier_3)');
            $table->tinyInteger('rank')->unsigned()->default(0)
                  ->comment('Hierarchy rank: 0=free, 1=tier_1, 2=tier_2, 3=tier_3');
            $table->string('display_name', 100)->nullable()
                  ->comment('Human-readable name for the admin panel');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Seed default products
        $now = now();
        DB::table('revenuecat_products')->insert([
            [
                'entitlement_id' => 'tier_1_access',
                'tier'           => 'tier_1',
                'rank'           => 1,
                'display_name'   => 'Tier 1',
                'is_active'      => true,
                'created_at'     => $now,
                'updated_at'     => $now,
            ],
            [
                'entitlement_id' => 'tier_2_access',
                'tier'           => 'tier_2',
                'rank'           => 2,
                'display_name'   => 'Tier 2',
                'is_active'      => true,
                'created_at'     => $now,
                'updated_at'     => $now,
            ],
            [
                'entitlement_id' => 'tier_3_access',
                'tier'           => 'tier_3',
                'rank'           => 3,
                'display_name'   => 'Tier 3',
                'is_active'      => true,
                'created_at'     => $now,
                'updated_at'     => $now,
            ],
        ]);
    }

    /**
     * Reverse the changes.
     */
    public function down(): void
    {
        Schema::dropIfExists('revenuecat_products');
    }
};
