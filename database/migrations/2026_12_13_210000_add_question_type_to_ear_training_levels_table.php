<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ear Training question types. Every existing level becomes `which_flow`
 * (today's behaviour) with play_reference on, so nothing changes for them.
 *
 * question_type is a plain string, not an enum, so later types (did it come
 * home, which leads, where did it change) need no further migration.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ear_training_levels', function (Blueprint $table) {
            $table->string('question_type', 32)->default('which_flow')->after('exercise_type');
            // Which Function: the answer tokens offered, in dashboard order.
            $table->json('functions')->nullable()->after('question_type');
            // Which Function: play home (1 3 5) before the chord.
            $table->boolean('play_reference')->default(true)->after('functions');
        });
    }

    public function down(): void
    {
        Schema::table('ear_training_levels', function (Blueprint $table) {
            $table->dropColumn(['question_type', 'functions', 'play_reference']);
        });
    }
};
