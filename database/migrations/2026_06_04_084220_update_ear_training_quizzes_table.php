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
        Schema::table('ear_training_quizzes', function (Blueprint $table) {
            $table->string('title')->nullable()->after('ear_training_level_id');
            $table->text('description')->nullable()->after('title');
            $table->integer('order')->default(0)->after('description');
            $table->boolean('is_premium')->default(false)->after('order');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ear_training_quizzes', function (Blueprint $table) {
            $table->dropColumn(['title', 'description', 'order', 'is_premium']);
        });
    }
};
