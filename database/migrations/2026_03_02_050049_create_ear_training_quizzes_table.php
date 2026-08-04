<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Creates the ear_training_quizzes table.
 *
 * In the automated model these rows are referred to as "Levels"
 * (e.g. Level 1 — T and S only). Each Level belongs to one Stage
 * (ear_training_levels) and holds the full generation engine contract
 * so exercises can be generated at runtime without manual questions.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ear_training_quizzes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ear_training_level_id')->constrained()->cascadeOnDelete();

            // ── Core display ──────────────────────────────────────────────
            $table->string('title')->nullable();
            $table->text('description')->nullable();
            $table->unsignedTinyInteger('order')->default(0)->comment('Display order within a stage');

            // ── Access ────────────────────────────────────────────────────
            $table->boolean('is_premium')->default(false);
            $table->enum('status', ['draft', 'published'])->default('published');

            // ── Generation Engine Contract ────────────────────────────────
            // exercise_type  : what the learner identifies in each exercise
            // function_patterns: JSON array of FNH function strings, e.g. ["T","S","T","D"]
            // tempo_bpm      : playback speed in beats per minute
            // midi_program   : General MIDI program number for the instrument voice
            // chord_voicing  : block = all notes together; arpeggiated = rolled
            // chord_size     : number of notes per chord (3 = triad, 4, or 5)
            // chord_purity   : pure = diatonic only; mixed = some chromatic; any = no restriction
            // answer_display : how the correct answer label is formatted
            // chord_regularity: whether chord rhythms are regular, irregular, or any
            // bar_length     : number of beats per bar
            // closes_on_following_one: whether the final chord resolves to the following tonic
            // repetitions    : how many times each pattern is played per exercise
            // exercise_count : how many exercises are generated for this level
            $table->enum('exercise_type', ['identify_function', 'identify_progression'])
                ->default('identify_function');
            $table->json('function_patterns')->nullable()
                ->comment('JSON array of function labels, e.g. ["T","S","T","D"]');
            $table->unsignedSmallInteger('tempo_bpm')->default(80);
            $table->unsignedTinyInteger('midi_program')->default(0)
                ->comment('General MIDI program number (0–127)');
            $table->enum('chord_voicing', ['block', 'arpeggiated'])->default('block');
            $table->enum('chord_size', ['3', '4', '5'])->default('3');
            $table->enum('chord_purity', ['pure', 'mixed', 'any'])->default('pure');
            $table->enum('answer_display', ['leadership_only', 'with_influences'])
                ->default('leadership_only');
            $table->enum('chord_regularity', ['regular', 'irregular', 'any'])->default('regular');
            $table->unsignedTinyInteger('bar_length')->default(4);
            $table->boolean('closes_on_following_one')->default(false);
            $table->unsignedTinyInteger('repetitions')->default(1);
            $table->unsignedSmallInteger('exercise_count')->default(10)
                ->comment('Number of exercises generated for this level');

            // ── Question prompt override ───────────────────────────────────
            // Overrides the default auto-generated question text for this level
            $table->string('question_text_override')->nullable();

            // ── Level Complete Screen ─────────────────────────────────────
            $table->string('completion_heading', 255)->nullable();
            $table->text('completion_body')->nullable();
            $table->string('completion_footer', 255)->nullable();

            $table->timestamps();

            $table->index(['ear_training_level_id', 'status'], 'et_quizzes_level_status_index');
            $table->index(['order'], 'et_quizzes_order_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ear_training_quizzes');
    }
};
