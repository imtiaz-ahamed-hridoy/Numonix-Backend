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
            $table->string('completion_title')->nullable()->default('Level complete')->after('description');
            $table->text('completion_description')->nullable()->after('completion_title');
            $table->string('motivational_quote')->nullable()->after('completion_description');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ear_training_levels', function (Blueprint $table) {
            $table->dropColumn(['completion_title', 'completion_description', 'motivational_quote']);
        });
    }
};
