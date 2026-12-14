<?php

namespace Tests\Feature\EarTraining;

use App\Models\EarTrainingLevel;
use App\Models\EarTrainingStage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Question Type (which_flow | which_function), Functions and Play Reference on
 * Ear Training levels (step B2).
 */
class EarTrainingQuestionTypeTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private EarTrainingStage $stage;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'Admin']);
        $this->stage = EarTrainingStage::create([
            'title' => 'Beginner',
            'subtitle' => 'Core chord movements',
            'description' => 'Recognise core movements',
            'accent_colour' => '#3B82F6',
            'patterns_label' => 'T-S-T',
            'is_premium' => false,
            'is_locked_by_default' => false,
            'is_active' => true,
            'sort_order' => 1,
        ]);
    }

    /** The fields every level form sends today (no question type). */
    private function baseFields(array $overrides = []): array
    {
        return array_merge([
            'level_number' => 1,
            'title' => 'Level',
            'exercise_type' => 'identify_function',
            'tempo_bpm' => 80,
            'midi_program' => 0,
            'chord_voicing' => 'block',
            'chord_size' => '3',
            'chord_purity' => 'pure',
            'answer_display' => 'leadership_only',
            'chord_regularity' => 'regular',
            'bar_length' => 4,
            'repetitions' => 1,
            'exercise_count' => 10,
        ], $overrides);
    }

    private function patterns(): array
    {
        return [
            ['T', null, 'S', null],
            ['T', null, 'D', null],
            ['S', null, 'D', null],
            ['D', null, 'S', null],
        ];
    }

    private function store(array $fields)
    {
        return $this->actingAs($this->admin)
            ->from(route('admin.ear-training.levels.create', $this->stage))
            ->post(route('admin.ear-training.levels.store', $this->stage), $fields);
    }

    private function update(EarTrainingLevel $level, array $fields)
    {
        return $this->actingAs($this->admin)
            ->from(route('admin.ear-training.levels.edit', $level))
            ->post(route('admin.ear-training.levels.update', $level), $fields);
    }

    private function levelTitled(string $title): EarTrainingLevel
    {
        return EarTrainingLevel::where('title', $title)->firstOrFail();
    }

    // -- Defaults for existing levels ------------------------------------------

    #[Test]
    public function existing_levels_default_to_which_flow_with_reference_on()
    {
        // A level saved without the new fields, as every level is today.
        $level = $this->stage->levels()->create([
            'level_number' => 1,
            'title' => 'Old level',
            'function_patterns' => $this->patterns(),
        ])->fresh();

        $this->assertSame('which_flow', $level->question_type);
        $this->assertTrue($level->play_reference);
        $this->assertNull($level->functions);
    }

    #[Test]
    public function the_current_form_without_a_question_type_saves_which_flow()
    {
        $this->store($this->baseFields([
            'title' => 'Flow via old form',
            'function_patterns' => $this->patterns(),
        ]))->assertRedirect(route('admin.ear-training.levels.index', $this->stage));

        $level = $this->levelTitled('Flow via old form');
        $this->assertSame('which_flow', $level->question_type);
        $this->assertTrue($level->play_reference);
    }

    // -- Which Function --------------------------------------------------------

    #[Test]
    public function which_function_saves_without_patterns()
    {
        $this->store($this->baseFields([
            'title' => 'Function level',
            'question_type' => 'which_function',
            'functions' => ['T', 'S', 'D'],
            'play_reference' => '1',
        ]))->assertRedirect(route('admin.ear-training.levels.index', $this->stage));

        $level = $this->levelTitled('Function level');
        $this->assertSame('which_function', $level->question_type);
        $this->assertSame(['T', 'S', 'D'], $level->functions);
        $this->assertTrue($level->play_reference);
        $this->assertNull($level->function_patterns);
    }

    #[Test]
    public function which_function_accepts_sharp_and_compound_tokens_in_order()
    {
        $this->store($this->baseFields([
            'title' => 'Sharps',
            'question_type' => 'which_function',
            'functions' => ['T', 'T#', 'S', 'S#', 'D', 'D#', 'd#T'],
        ]))->assertSessionHasNoErrors();

        $this->assertSame(
            ['T', 'T#', 'S', 'S#', 'D', 'D#', 'd#T'],
            $this->levelTitled('Sharps')->functions
        );
    }

    #[Test]
    public function which_function_requires_a_functions_list()
    {
        $this->store($this->baseFields([
            'title' => 'No functions',
            'question_type' => 'which_function',
        ]))->assertSessionHasErrors(['functions']);

        $this->assertDatabaseMissing('ear_training_levels', ['title' => 'No functions']);
    }

    #[Test]
    public function which_function_needs_at_least_two_functions()
    {
        $this->store($this->baseFields([
            'title' => 'One function',
            'question_type' => 'which_function',
            'functions' => ['T'],
        ]))->assertSessionHasErrors(['functions']);

        $this->assertDatabaseMissing('ear_training_levels', ['title' => 'One function']);
    }

    #[Test]
    public function which_function_rejects_invalid_tokens()
    {
        // Note names and wrong case are not FNH tokens.
        $this->store($this->baseFields([
            'title' => 'Bad tokens',
            'question_type' => 'which_function',
            'functions' => ['T', 'C', 's'],
        ]))->assertSessionHasErrors(['functions.1', 'functions.2']);

        $this->assertDatabaseMissing('ear_training_levels', ['title' => 'Bad tokens']);
    }

    #[Test]
    public function which_function_rejects_a_repeated_token()
    {
        $this->store($this->baseFields([
            'title' => 'Duplicate',
            'question_type' => 'which_function',
            'functions' => ['T', 'S', 'T'],
        ]))->assertSessionHasErrors(['functions.0', 'functions.2']);
    }

    #[Test]
    public function which_function_accepts_d_sharp_and_lowercase_d_sharp_together()
    {
        // Tokens are case-sensitive: D# (sharp dominant) and d# (coreless) differ.
        $this->store($this->baseFields([
            'title' => 'Both sharps',
            'question_type' => 'which_function',
            'functions' => ['D#', 'd#'],
        ]))->assertSessionHasNoErrors();

        $this->assertSame(['D#', 'd#'], $this->levelTitled('Both sharps')->functions);
    }

    #[Test]
    public function an_unknown_question_type_is_rejected()
    {
        $this->store($this->baseFields([
            'title' => 'Unknown type',
            'question_type' => 'which_leads',
            'function_patterns' => $this->patterns(),
        ]))->assertSessionHasErrors(['question_type']);
    }

    // -- Which Flow keeps its rules -------------------------------------------

    #[Test]
    public function which_flow_still_requires_its_fields()
    {
        $this->store([
            'level_number' => 1,
            'title' => 'Bare flow',
            'question_type' => 'which_flow',
            'function_patterns' => $this->patterns(),
        ])->assertSessionHasErrors([
            'exercise_type', 'tempo_bpm', 'midi_program', 'chord_voicing',
            'chord_size', 'chord_purity', 'answer_display', 'chord_regularity',
            'bar_length', 'repetitions', 'exercise_count',
        ]);

        $this->assertDatabaseMissing('ear_training_levels', ['title' => 'Bare flow']);
    }

    #[Test]
    public function which_flow_still_needs_four_patterns_when_patterns_are_given()
    {
        $this->store($this->baseFields([
            'title' => 'Short flow',
            'question_type' => 'which_flow',
            'function_patterns' => [['T', 'S', 'D', 'T']],
        ]))->assertSessionHasErrors(['function_patterns']);
    }

    #[Test]
    public function which_flow_does_not_need_functions()
    {
        $this->store($this->baseFields([
            'title' => 'Flow',
            'question_type' => 'which_flow',
            'function_patterns' => $this->patterns(),
        ]))->assertSessionHasNoErrors();

        $this->assertSame('which_flow', $this->levelTitled('Flow')->question_type);
    }

    // -- Play Reference -------------------------------------------------------

    #[Test]
    public function play_reference_unticked_saves_false()
    {
        $this->store($this->baseFields([
            'title' => 'No reference',
            'question_type' => 'which_function',
            'functions' => ['T', 'S', 'D'],
            // play_reference absent: an unticked checkbox sends nothing
        ]))->assertSessionHasNoErrors();

        $this->assertFalse($this->levelTitled('No reference')->play_reference);
    }

    #[Test]
    public function play_reference_can_be_ticked_back_on()
    {
        $level = $this->stage->levels()->create([
            'level_number' => 1,
            'title' => 'Toggle',
            'question_type' => 'which_function',
            'functions' => ['T', 'S'],
            'play_reference' => false,
        ]);

        $this->update($level, $this->baseFields([
            'title' => 'Toggle',
            'question_type' => 'which_function',
            'functions' => ['T', 'S'],
            'play_reference' => '1',
        ]))->assertSessionHasNoErrors();

        $this->assertTrue($level->fresh()->play_reference);
    }

    #[Test]
    public function saving_with_the_current_form_keeps_the_question_type_and_reference()
    {
        // The pre-B3 edit form sends neither question_type nor play_reference.
        // Saving a Which Function level with it must not turn it into Which Flow
        // or switch its reference off.
        $level = $this->stage->levels()->create([
            'level_number' => 1,
            'title' => 'Keep me',
            'question_type' => 'which_function',
            'functions' => ['T', 'S', 'D'],
            'play_reference' => true,
        ]);

        $this->update($level, $this->baseFields(['title' => 'Keep me']))
            ->assertSessionHasNoErrors();

        $level->refresh();
        $this->assertSame('which_function', $level->question_type);
        $this->assertSame(['T', 'S', 'D'], $level->functions);
        $this->assertTrue($level->play_reference);
    }

    // -- API ------------------------------------------------------------------

    #[Test]
    public function the_levels_api_returns_the_three_fields()
    {
        $this->stage->levels()->create([
            'level_number' => 1,
            'title' => 'Flow level',
            'function_patterns' => $this->patterns(),
        ]);
        $this->stage->levels()->create([
            'level_number' => 2,
            'title' => 'Function level',
            'question_type' => 'which_function',
            'functions' => ['T', 'S', 'D'],
            'play_reference' => false,
        ]);

        Sanctum::actingAs(User::factory()->create());
        $response = $this->getJson("/api/ear-training/stages/{$this->stage->id}/levels");

        $response->assertOk()
            ->assertJsonPath('data.0.title', 'Flow level')
            ->assertJsonPath('data.0.question_type', 'which_flow')
            ->assertJsonPath('data.0.functions', null)
            ->assertJsonPath('data.0.play_reference', true)
            ->assertJsonPath('data.1.title', 'Function level')
            ->assertJsonPath('data.1.question_type', 'which_function')
            ->assertJsonPath('data.1.functions', ['T', 'S', 'D'])
            ->assertJsonPath('data.1.play_reference', false);
    }
}
