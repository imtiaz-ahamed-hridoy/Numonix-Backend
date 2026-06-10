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
        Schema::table('ear_training_levels', function (Blueprint $table) {
            if (!Schema::hasColumn('ear_training_levels', 'is_premium')) {
                $table->boolean('is_premium')->default(false)->after('short_description');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ear_training_levels', function (Blueprint $table) {
            if (Schema::hasColumn('ear_training_levels', 'is_premium')) {
                $table->dropColumn('is_premium');
            }
        });
    }
};
