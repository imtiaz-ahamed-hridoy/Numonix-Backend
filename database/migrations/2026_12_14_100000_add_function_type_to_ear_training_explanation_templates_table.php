<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Adds the `function` template type: one row per function token, giving the
 * answer-button name (title) and the explanation (body) for Which Function
 * questions. Existing rows and types are untouched.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ear_training_explanation_templates', function (Blueprint $table) {
            $table->enum('type', ['transition', 'pattern', 'contrast', 'hint', 'prompt', 'function'])->change();
        });
    }

    public function down(): void
    {
        // The narrower enum cannot hold these rows, so they go first. Any
        // function wording entered since the migration is lost.
        DB::table('ear_training_explanation_templates')->where('type', 'function')->delete();

        Schema::table('ear_training_explanation_templates', function (Blueprint $table) {
            $table->enum('type', ['transition', 'pattern', 'contrast', 'hint', 'prompt'])->change();
        });
    }
};
