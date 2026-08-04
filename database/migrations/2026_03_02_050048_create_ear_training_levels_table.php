<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Creates the ear_training_levels table.
 *
 * In the automated model these rows are referred to as "Stages"
 * (Beginner / Intermediate / Advanced). Each Stage groups one or
 * more exercise Levels (ear_training_quizzes rows).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ear_training_levels', function (Blueprint $table) {
            $table->id();

            // ── Core identity ─────────────────────────────────────────────
            $table->enum('level', ['beginner', 'intermediate', 'advance']);
            $table->string('short_description', 255)->nullable();
            $table->text('description')->nullable();

            // ── Stage display (automated model) ───────────────────────────
            // accent_colour : HEX tint used for the stage card on mobile, e.g. #3B82F6
            // patterns_label: short string shown below the stage name, e.g. "T-S-T, T-D-T"
            // next_stage_teaser: one-line preview shown when the stage is locked
            $table->string('accent_colour', 20)->nullable()->comment('HEX tint colour for stage card');
            $table->string('patterns_label', 255)->nullable()->comment('Short label below stage name, e.g. T-S-T, T-D-T');
            $table->string('next_stage_teaser', 255)->nullable()->comment('Preview line shown on locked stage card');

            // ── Ordering & unlock chain ───────────────────────────────────
            $table->unsignedTinyInteger('sort_order')->default(0)->comment('Display order of stages');
            $table->foreignId('unlock_after_level_id')
                ->nullable()
                ->constrained('ear_training_levels')
                ->nullOnDelete()
                ->comment('Stage locked until this stage has been passed');

            // ── Level Complete Screen (legacy — kept for backwards compat) ─
            $table->string('completion_title', 255)->nullable();
            $table->text('completion_description')->nullable();
            $table->string('motivational_quote')->nullable();

            // ── Access control & status ───────────────────────────────────
            $table->integer('exercises')->default(10);
            $table->string('icon', 100)->nullable();
            $table->string('status', 50)->default('published');
            $table->boolean('is_premium')->nullable()->default(null);
            $table->boolean('is_guest_accessible')->nullable()->default(null);
            $table->timestamps();

            $table->index(['level'],      'ear_training_levels_level_index');
            $table->index(['sort_order'], 'ear_training_levels_sort_order_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ear_training_levels');
    }
};
