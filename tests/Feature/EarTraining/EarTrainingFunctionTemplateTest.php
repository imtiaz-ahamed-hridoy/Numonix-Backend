<?php

namespace Tests\Feature\EarTraining;

use App\Models\EarTrainingExplanationTemplate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The `function` explanation-template type (step B4): one row per function
 * token, Title = answer button name, Body = explanation.
 */
class EarTrainingFunctionTemplateTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'Admin']);
    }

    private function functionFields(array $overrides = []): array
    {
        return array_merge([
            'type' => 'function',
            'from_function' => 'T',
            'title' => 'Home (T)',
            'body' => 'The tonic is home: settled and complete.',
        ], $overrides);
    }

    private function store(array $fields)
    {
        return $this->actingAs($this->admin)
            ->from(route('admin.ear-training.templates.create'))
            ->post(route('admin.ear-training.templates.store'), $fields);
    }

    private function update(EarTrainingExplanationTemplate $template, array $fields)
    {
        return $this->actingAs($this->admin)
            ->from(route('admin.ear-training.templates.edit', $template))
            ->post(route('admin.ear-training.templates.update', $template), $fields);
    }

    private function makeFunction(string $token = 'T'): EarTrainingExplanationTemplate
    {
        return EarTrainingExplanationTemplate::create($this->functionFields(['from_function' => $token]));
    }

    // -- Saving function templates ----------------------------------------------

    #[Test]
    public function a_function_template_saves_from_the_form()
    {
        $this->store($this->functionFields())
            ->assertRedirect(route('admin.ear-training.templates.index'));

        $row = EarTrainingExplanationTemplate::where('type', 'function')->firstOrFail();
        $this->assertSame('T', $row->from_function);
        $this->assertSame('Home (T)', $row->title);
        $this->assertSame('The tonic is home: settled and complete.', $row->body);
    }

    #[Test]
    public function every_function_token_is_accepted()
    {
        foreach (['T', 'T#', 'S', 'S#', 'D', 'D#', 'Db', 'd#', 'd#T', 'd#T#', 'd#S', 'd#S#', 'd#D', 'd#D#'] as $token) {
            $this->store($this->functionFields(['from_function' => $token, 'title' => "Name $token"]))
                ->assertSessionHasNoErrors();
        }
        $this->assertSame(14, EarTrainingExplanationTemplate::where('type', 'function')->count());
    }

    #[Test]
    public function a_function_template_updates_from_the_form()
    {
        $row = $this->makeFunction('S');

        $this->update($row, $this->functionFields([
            'from_function' => 'S',
            'title' => 'Away (S)',
            'body' => 'A step away from home.',
        ]))->assertRedirect(route('admin.ear-training.templates.index'));

        $row->refresh();
        $this->assertSame('Away (S)', $row->title);
        $this->assertSame('A step away from home.', $row->body);
    }

    public static function badFunctionFields(): array
    {
        return [
            'no token' => [['from_function' => ''], 'from_function'],
            'token not in list' => [['from_function' => 'C'], 'from_function'],
            'wrong case' => [['from_function' => 't'], 'from_function'],
            'legacy compound order' => [['from_function' => 'Td#'], 'from_function'],
            'no title' => [['title' => ''], 'title'],
            'no body' => [['body' => ''], 'body'],
        ];
    }

    #[Test]
    #[DataProvider('badFunctionFields')]
    public function a_function_template_is_rejected_when_invalid(array $overrides, string $errorField)
    {
        $this->store($this->functionFields($overrides))->assertSessionHasErrors($errorField);

        $this->assertSame(0, EarTrainingExplanationTemplate::count());
    }

    #[Test]
    public function a_second_function_template_for_the_same_token_is_rejected()
    {
        $this->makeFunction('T');

        $this->store($this->functionFields(['title' => 'Another']))
            ->assertSessionHasErrors('from_function');

        $this->assertSame(1, EarTrainingExplanationTemplate::where('type', 'function')->count());
    }

    #[Test]
    public function d_sharp_and_lowercase_d_sharp_can_both_be_saved_but_not_twice()
    {
        // The database collation treats D# and d# as equal; the check must not.
        $this->store($this->functionFields(['from_function' => 'D#', 'title' => 'Sharp dominant']))
            ->assertSessionHasNoErrors();
        $this->store($this->functionFields(['from_function' => 'd#', 'title' => 'Coreless sharp']))
            ->assertSessionHasNoErrors();

        $this->assertEqualsCanonicalizing(
            ['D#', 'd#'],
            EarTrainingExplanationTemplate::where('type', 'function')->pluck('from_function')->all()
        );

        $this->store($this->functionFields(['from_function' => 'D#', 'title' => 'Again']))
            ->assertSessionHasErrors('from_function');
        $this->store($this->functionFields(['from_function' => 'd#', 'title' => 'Again']))
            ->assertSessionHasErrors('from_function');

        $this->assertSame(2, EarTrainingExplanationTemplate::where('type', 'function')->count());
    }

    #[Test]
    public function editing_one_of_d_sharp_and_lowercase_d_sharp_does_not_clash_with_the_other()
    {
        $this->makeFunction('D#');
        $lower = $this->makeFunction('d#');

        $this->update($lower, $this->functionFields(['from_function' => 'd#', 'title' => 'Renamed']))
            ->assertSessionHasNoErrors();
        $this->assertSame('Renamed', $lower->fresh()->title);

        // But it still cannot be moved onto the other's exact token.
        $this->update($lower, $this->functionFields(['from_function' => 'D#']))
            ->assertSessionHasErrors('from_function');
    }

    #[Test]
    public function editing_a_function_template_does_not_clash_with_itself()
    {
        $row = $this->makeFunction('T');

        $this->update($row, $this->functionFields(['title' => 'Home']))
            ->assertSessionHasNoErrors();

        $this->assertSame('Home', $row->fresh()->title);
    }

    #[Test]
    public function a_function_template_cannot_be_moved_onto_another_tokens_row()
    {
        $this->makeFunction('T');
        $s = $this->makeFunction('S');

        $this->update($s, $this->functionFields(['from_function' => 'T']))
            ->assertSessionHasErrors('from_function');

        $this->assertSame('S', $s->fresh()->from_function);
    }

    #[Test]
    public function other_types_may_reuse_a_function_token_and_are_not_made_stricter()
    {
        $this->makeFunction('T');

        // A hint for T already exists today alongside any function row.
        $this->store([
            'type' => 'hint',
            'from_function' => 'T',
            'hint_text' => 'Hear the gravity',
            'display_value' => 'Home.',
        ])->assertSessionHasNoErrors();

        // Transitions repeat tokens, and need no title or body.
        $this->store(['type' => 'transition', 'from_function' => 'T', 'to_function' => 'S', 'phrase' => 'x'])
            ->assertSessionHasNoErrors();
        $this->store(['type' => 'transition', 'from_function' => 'T', 'to_function' => 'D', 'phrase' => 'y'])
            ->assertSessionHasNoErrors();

        $this->store(['type' => 'pattern', 'pattern' => 'T-S-T', 'title' => 'A', 'body' => 'B'])
            ->assertSessionHasNoErrors();
        $this->store(['type' => 'contrast', 'pattern' => 'T-S-T|T-D-T', 'title' => 'A', 'body' => 'B'])
            ->assertSessionHasNoErrors();
        $this->store(['type' => 'prompt', 'exercise_type' => 'identify_function', 'prompt_text' => 'Which?'])
            ->assertSessionHasNoErrors();

        $this->assertSame(7, EarTrainingExplanationTemplate::count());
    }

    #[Test]
    public function an_unknown_type_is_still_rejected()
    {
        $this->store($this->functionFields(['type' => 'banana']))->assertSessionHasErrors('type');
    }

    // -- Forms and index ----------------------------------------------------------

    #[Test]
    public function the_create_form_offers_function()
    {
        $this->actingAs($this->admin)
            ->get(route('admin.ear-training.templates.create'))
            ->assertOk()
            ->assertSee('<option value="function">Function</option>', false);
    }

    #[Test]
    public function the_edit_form_preselects_function_for_a_function_template()
    {
        $row = $this->makeFunction('D');

        $html = $this->actingAs($this->admin)
            ->get(route('admin.ear-training.templates.edit', $row))
            ->assertOk()
            ->getContent();

        $this->assertMatchesRegularExpression('/<option value="function"\s+selected\s*>/', $html);
        $this->assertDoesNotMatchRegularExpression('/<option value="hint"\s+selected\s*>/', $html);
    }

    #[Test]
    public function the_index_lists_a_function_template_with_its_token()
    {
        $this->makeFunction('Db');

        $this->actingAs($this->admin)
            ->get(route('admin.ear-training.templates.index'))
            ->assertOk()
            ->assertSee('Function')
            ->assertSee('<td>Db</td>', false)
            ->assertSee('Home (T)');
    }

    #[Test]
    public function a_function_template_can_be_deleted()
    {
        $row = $this->makeFunction('T');

        $this->actingAs($this->admin)
            ->delete(route('admin.ear-training.templates.destroy', $row))
            ->assertRedirect(route('admin.ear-training.templates.index'));

        $this->assertSame(0, EarTrainingExplanationTemplate::count());
    }

    // -- API ----------------------------------------------------------------------

    #[Test]
    public function the_api_returns_function_rows_and_leaves_other_rows_unchanged()
    {
        $hint = EarTrainingExplanationTemplate::create([
            'type' => 'hint', 'from_function' => 'T', 'hint_text' => 'Hear the gravity', 'display_value' => 'Home.',
        ]);
        $transition = EarTrainingExplanationTemplate::create([
            'type' => 'transition', 'from_function' => 'T', 'to_function' => 'S', 'phrase' => 'Gentle departure.',
        ]);
        $function = $this->makeFunction('T');

        Sanctum::actingAs($this->admin);
        $rows = collect($this->getJson('/api/ear-training/explanation-templates')
            ->assertOk()
            ->json('data'))->keyBy('id');

        $this->assertCount(3, $rows);
        $this->assertSame('function', $rows[$function->id]['type']);
        $this->assertSame('T', $rows[$function->id]['from_function']);
        $this->assertSame('Home (T)', $rows[$function->id]['title']);
        $this->assertSame('The tonic is home: settled and complete.', $rows[$function->id]['body']);

        // The pre-B4 rows keep exactly the shape and values they had.
        $this->assertSame('hint', $rows[$hint->id]['type']);
        $this->assertSame('Hear the gravity', $rows[$hint->id]['hint_text']);
        $this->assertNull($rows[$hint->id]['title']);
        $this->assertSame('transition', $rows[$transition->id]['type']);
        $this->assertSame('S', $rows[$transition->id]['to_function']);
        $this->assertSame('Gentle departure.', $rows[$transition->id]['phrase']);
        $this->assertSame(
            array_keys($rows[$hint->id]),
            array_keys($rows[$function->id]),
            'Function rows use the same field set as every other type.'
        );
    }

    // -- Migration ----------------------------------------------------------------

    #[Test]
    public function the_migration_keeps_existing_rows_and_down_removes_function_rows()
    {
        $hint = EarTrainingExplanationTemplate::create([
            'type' => 'hint', 'from_function' => 'S', 'hint_text' => 'Hear the departure', 'display_value' => 'x',
        ]);
        $this->makeFunction('T');

        $path = 'database/migrations/2026_12_14_100000_add_function_type_to_ear_training_explanation_templates_table.php';

        Artisan::call('migrate:rollback', ['--path' => $path, '--force' => true]);

        $this->assertSame(0, DB::table('ear_training_explanation_templates')->where('type', 'function')->count());
        $this->assertSame('Hear the departure', $hint->fresh()->hint_text);
        // The old enum no longer allows the type.
        $this->assertFalse($this->canInsertFunctionRow());

        Artisan::call('migrate', ['--path' => $path, '--force' => true]);

        $this->assertSame('Hear the departure', $hint->fresh()->hint_text);
        $this->assertTrue($this->canInsertFunctionRow());
    }

    private function canInsertFunctionRow(): bool
    {
        try {
            DB::table('ear_training_explanation_templates')->insert([
                'type' => 'function', 'from_function' => 'D', 'title' => 'x', 'body' => 'y',
                'created_at' => now(), 'updated_at' => now(),
            ]);
            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }
}
