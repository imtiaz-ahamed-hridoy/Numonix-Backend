<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ear_training_levels', function (Blueprint $table) {
            $table->string('icon', 100)->nullable()->after('short_description');
        });
    }

    public function down(): void
    {
        Schema::table('ear_training_levels', function (Blueprint $table) {
            $table->dropColumn('icon');
        });
    }
};
