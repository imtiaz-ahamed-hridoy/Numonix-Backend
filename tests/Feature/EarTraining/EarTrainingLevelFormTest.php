<?php

namespace Tests\Feature\EarTraining;

use App\Models\EarTrainingLevel;
use App\Models\EarTrainingStage;
use App\Models\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The level create and edit forms carry Question Type, Functions and Play
 * Reference (step B3). The show/hide script cannot run here, so these tests
 * check what the server sends and what a browser would post back.
 */
class EarTrainingLevelFormTest extends TestCase
{
    use RefreshDatabase;

    private const LADDER = [
        'T', 'T#', 'S', 'S#', 'D', 'D#', 'Db', 'd#',
        'd#T', 'd#T#', 'd#S', 'd#S#', 'd#D', 'd#D#',
    ];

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

    private function patterns(): array
    {
        return [
            ['T', null, 'S', null],
            ['T', null, 'D', null],
            ['S', null, 'D', null],
            ['D', null, 'S', null],
        ];
    }

    /** A Which Flow level with every setting away from its default. */
    private function busyFlowLevel(): EarTrainingLevel
    {
        return $this->stage->levels()->create([
            'level_number' => 3,
            'title' => 'Busy flow',
            'description' => 'A description',
            'is_active' => true,
            'is_premium' => true,
            'guest_access_override' => 'Use Level Rule',
            'exercise_type' => 'identify_progression',
            'question_type' => 'which_flow',
            'play_reference' => false,
            'function_patterns' => $this->patterns(),
            'tempo_bpm' => 100,
            'midi_program' => 5,
            'chord_voicing' => 'arpeggiated',
            'chord_size' => '4',
            'chord_purity' => 'mixed',
            'chord_regularity' => 'any',
            'answer_display' => 'with_influences',
            'bar_length' => 6,
            'closes_on_following_one' => true,
            'repetitions' => 2,
            'exercise_count' => 7,
            'question_text_override' => 'Which way did it go?',
            'completion_heading' => 'Well done',
            'completion_body' => "One\nTwo",
            'completion_footer' => 'Keep going',
        ]);
    }

    private function functionLevel(): EarTrainingLevel
    {
        return $this->stage->levels()->create([
            'level_number' => 4,
            'title' => 'Function level',
            'exercise_type' => 'identify_function',
            'question_type' => 'which_function',
            'functions' => ['T', 'S', 'D#'],
            'play_reference' => false,
            'tempo_bpm' => 90,
            'midi_program' => 0,
            'chord_voicing' => 'block',
            'chord_size' => '3',
            'chord_purity' => 'pure',
            'chord_regularity' => 'regular',
            'answer_display' => 'leadership_only',
            'bar_length' => 4,
            'repetitions' => 1,
            'exercise_count' => 10,
        ]);
    }

    private function createPage(): string
    {
        $response = $this->actingAs($this->admin)
            ->get(route('admin.ear-training.levels.create', $this->stage));
        $response->assertOk();
        return $response->getContent();
    }

    private function editPage(EarTrainingLevel $level): string
    {
        $response = $this->actingAs($this->admin)
            ->get(route('admin.ear-training.levels.edit', $level));
        $response->assertOk();
        return $response->getContent();
    }

    private function xpath(string $html): DOMXPath
    {
        $dom = new DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">' . $html);
        libxml_clear_errors();
        return new DOMXPath($dom);
    }

    /** Values of the Functions tick boxes in page order, with whether each is ticked. */
    private function functionBoxes(string $html): array
    {
        $boxes = [];
        foreach ($this->xpath($html)->query('//input[@type="checkbox"][@name="functions[]"]') as $input) {
            $boxes[$input->getAttribute('value')] = $input->hasAttribute('checked');
        }
        return $boxes;
    }

    private function ticked(string $html): array
    {
        return array_keys(array_filter($this->functionBoxes($html)));
    }

    private function selectedQuestionType(string $html): ?string
    {
        $nodes = $this->xpath($html)->query('//select[@name="question_type"]/option[@selected]');
        return $nodes->length === 1 ? $nodes->item(0)->getAttribute('value') : null;
    }

    private function playReferenceTicked(string $html): bool
    {
        $nodes = $this->xpath($html)->query('//input[@name="play_reference"]');
        $this->assertSame(1, $nodes->length);
        return $nodes->item(0)->hasAttribute('checked');
    }

    /**
     * What a browser would post for the level form: every enabled control,
     * checkboxes only when ticked, a select's chosen (else first) option.
     * Pattern rows are built by script, so the caller adds them.
     */
    private function formFields(string $html): array
    {
        $xp = $this->xpath($html);
        $form = $xp->query('//form[contains(@action, "/levels/")]')->item(0);
        $this->assertNotNull($form, 'Level form not found.');

        $pairs = [];
        foreach ($xp->query('.//input|.//select|.//textarea', $form) as $el) {
            $name = $el->getAttribute('name');
            if ($name === '' || $name === '_token' || $el->hasAttribute('disabled')) {
                continue;
            }
            if ($el->nodeName === 'input') {
                $type = $el->getAttribute('type');
                if (in_array($type, ['checkbox', 'radio'], true)) {
                    if (! $el->hasAttribute('checked')) {
                        continue;
                    }
                    $pairs[] = [$name, $el->hasAttribute('value') ? $el->getAttribute('value') : 'on'];
                } else {
                    $pairs[] = [$name, $el->getAttribute('value')];
                }
            } elseif ($el->nodeName === 'select') {
                $options = $xp->query('.//option', $el);
                $chosen = $xp->query('.//option[@selected]', $el)->item(0) ?? $options->item(0);
                $pairs[] = [$name, $chosen->getAttribute('value')];
            } else {
                $pairs[] = [$name, $el->textContent];
            }
        }

        parse_str(implode('&', array_map(
            fn ($p) => urlencode($p[0]) . '=' . urlencode($p[1]),
            $pairs
        )), $fields);

        return $fields;
    }

    private function comparable(EarTrainingLevel $level): array
    {
        $attrs = $level->fresh()->toArray();
        unset($attrs['updated_at']);
        return $attrs;
    }

    // -- Create form -----------------------------------------------------------

    #[Test]
    public function the_create_form_defaults_to_which_flow_with_reference_ticked()
    {
        $html = $this->createPage();

        $this->assertSame('which_flow', $this->selectedQuestionType($html));
        $this->assertTrue($this->playReferenceTicked($html));
        $this->assertStringContainsString('Play reference (Home · 1 = A)', $html);
        $this->assertStringContainsString('>Which Flow</option>', $html);
        $this->assertStringContainsString('>Which Function</option>', $html);
    }

    #[Test]
    public function the_functions_boxes_are_in_ladder_order_and_unticked_on_create()
    {
        $boxes = $this->functionBoxes($this->createPage());

        $this->assertSame(self::LADDER, array_keys($boxes));
        $this->assertSame([], array_keys(array_filter($boxes)));
    }

    // -- Fail safe: nothing is switched off in the HTML the server sends --------

    #[Test]
    public function the_patterns_inputs_are_not_disabled_in_the_html_for_a_which_flow_level()
    {
        $level = $this->busyFlowLevel();

        foreach ([$this->createPage(), $this->editPage($level)] as $html) {
            $this->assertMatchesRegularExpression('/<fieldset[^>]*id="patterns-fieldset"[^>]*>/', $html);
            $this->assertSame(
                0,
                preg_match('/<fieldset[^>]*id="patterns-fieldset"[^>]*\bdisabled\b/', $html),
                'The patterns fieldset must not be disabled in the served HTML.'
            );
            $block = $this->xpath($html)->query('//fieldset[@id="patterns-fieldset"]//*[@disabled]');
            $this->assertSame(0, $block->length, 'Nothing inside Patterns may be disabled.');
            $this->assertSame(0, $this->xpath($html)->query('//*[@disabled]')->length);
        }
    }

    #[Test]
    public function nothing_is_hidden_or_disabled_in_the_html_even_for_a_which_function_level()
    {
        // The script does the hiding; without it the whole form stays usable.
        $html = $this->editPage($this->functionLevel());

        $this->assertSame(0, $this->xpath($html)->query('//*[@disabled]')->length);
        $this->assertSame(0, $this->xpath($html)->query('//*[@hidden]')->length);
        $this->assertSame(0, preg_match('/display:\s*none/', $this->visiblePartOfForm($html)));
    }

    private function visiblePartOfForm(string $html): string
    {
        // Strip scripts: the show/hide script mentions display = 'none'.
        return preg_replace('#<script\b.*?</script>#s', '', $html);
    }

    // -- Edit form shows saved values ------------------------------------------

    #[Test]
    public function the_edit_form_shows_a_which_flow_level_as_saved()
    {
        $html = $this->editPage($this->busyFlowLevel());

        $this->assertSame('which_flow', $this->selectedQuestionType($html));
        $this->assertFalse($this->playReferenceTicked($html));
        $this->assertSame([], $this->ticked($html));
        // B1: the saved Chord Size is still the selected option.
        $this->assertMatchesRegularExpression('/<option value="4"\s+selected\s*>/', $html);
        $this->assertDoesNotMatchRegularExpression('/<option value="3"\s+selected\s*>/', $html);
    }

    #[Test]
    public function the_edit_form_shows_a_which_function_level_as_saved()
    {
        $html = $this->editPage($this->functionLevel());

        $this->assertSame('which_function', $this->selectedQuestionType($html));
        $this->assertSame(['T', 'S', 'D#'], $this->ticked($html));
        $this->assertSame(self::LADDER, array_keys($this->functionBoxes($html)));
        $this->assertFalse($this->playReferenceTicked($html));
    }

    #[Test]
    public function a_saved_reference_of_true_is_ticked_on_edit()
    {
        $level = $this->functionLevel();
        $level->update(['play_reference' => true]);

        $this->assertTrue($this->playReferenceTicked($this->editPage($level)));
    }

    // -- Saving from the forms -------------------------------------------------

    #[Test]
    public function a_which_flow_level_edited_with_the_new_form_keeps_all_its_settings()
    {
        $level = $this->busyFlowLevel();
        $before = $this->comparable($level);

        $fields = $this->formFields($this->editPage($level));
        $fields['function_patterns'] = $this->patterns(); // rows the script would build
        $this->assertSame('which_flow', $fields['question_type']);

        $this->actingAs($this->admin)
            ->from(route('admin.ear-training.levels.edit', $level))
            ->post(route('admin.ear-training.levels.update', $level), $fields)
            ->assertRedirect(route('admin.ear-training.levels.index', $this->stage->id));

        $this->assertSame($before, $this->comparable($level));
    }

    #[Test]
    public function a_which_function_level_edited_with_the_new_form_keeps_all_its_settings()
    {
        $level = $this->functionLevel();
        $before = $this->comparable($level);

        // The script switches Patterns off for Which Function, so none is sent.
        $fields = $this->formFields($this->editPage($level));
        $this->assertArrayNotHasKey('function_patterns', $fields);

        $this->actingAs($this->admin)
            ->from(route('admin.ear-training.levels.edit', $level))
            ->post(route('admin.ear-training.levels.update', $level), $fields)
            ->assertRedirect(route('admin.ear-training.levels.index', $this->stage->id));

        $this->assertSame($before, $this->comparable($level));
    }

    #[Test]
    public function a_which_function_level_saves_from_the_create_form()
    {
        $fields = $this->formFields($this->createPage());
        unset($fields['function_patterns']); // switched off for Which Function
        $fields['title'] = 'Which function from form';
        $fields['level_number'] = 2;
        $fields['question_type'] = 'which_function';
        $fields['functions'] = ['T', 'S', 'D', 'd#T'];
        // Reference left ticked, as the form defaults it.
        $this->assertArrayHasKey('play_reference', $fields);

        $this->actingAs($this->admin)
            ->from(route('admin.ear-training.levels.create', $this->stage))
            ->post(route('admin.ear-training.levels.store', $this->stage), $fields)
            ->assertRedirect(route('admin.ear-training.levels.index', $this->stage->id));

        $level = EarTrainingLevel::where('title', 'Which function from form')->firstOrFail();
        $this->assertSame('which_function', $level->question_type);
        $this->assertSame(['T', 'S', 'D', 'd#T'], $level->functions);
        $this->assertTrue($level->play_reference);
        $this->assertNull($level->function_patterns);
    }

    #[Test]
    public function a_failed_which_function_save_shows_the_error_and_keeps_the_choices()
    {
        $fields = $this->formFields($this->createPage());
        unset($fields['function_patterns']);
        $fields['title'] = 'Too few';
        $fields['level_number'] = 2;
        $fields['question_type'] = 'which_function';
        $fields['functions'] = ['S'];
        unset($fields['play_reference']); // unticked

        $response = $this->followingRedirects()
            ->actingAs($this->admin)
            ->from(route('admin.ear-training.levels.create', $this->stage))
            ->post(route('admin.ear-training.levels.store', $this->stage), $fields);

        $html = $response->getContent();
        $this->assertStringContainsString('Which Function levels need at least 2 functions.', $html);
        $this->assertSame('which_function', $this->selectedQuestionType($html));
        $this->assertSame(['S'], $this->ticked($html));
        $this->assertFalse($this->playReferenceTicked($html));
        $this->assertSame(0, EarTrainingLevel::where('title', 'Too few')->count());
    }

    // -- Did it come home? -----------------------------------------------------

    private function askCloseTicked(string $html): bool
    {
        $nodes = $this->xpath($html)->query('//input[@name="ask_close_detail"]');
        $this->assertSame(1, $nodes->length);
        return $nodes->item(0)->hasAttribute('checked');
    }

    private function arcLevel(): EarTrainingLevel
    {
        return $this->stage->levels()->create([
            'level_number' => 5,
            'title' => 'Arc level',
            'exercise_type' => 'identify_function',
            'question_type' => 'arc_close',
            'ask_close_detail' => true,
            'function_patterns' => [
                ['T', null, 'S', 'D', 'T'],
                ['S', null, 'D', null, 'S'],
            ],
            'pattern_closes' => ['soft', null],
            'tempo_bpm' => 90,
            'midi_program' => 0,
            'chord_voicing' => 'block',
            'chord_size' => '3',
            'chord_purity' => 'pure',
            'chord_regularity' => 'regular',
            'answer_display' => 'leadership_only',
            'bar_length' => 4,
            'repetitions' => 1,
            'exercise_count' => 10,
        ]);
    }

    #[Test]
    public function the_question_type_select_offers_did_it_come_home()
    {
        foreach ([$this->createPage(), $this->editPage($this->busyFlowLevel())] as $html) {
            $this->assertStringContainsString('value="arc_close"', $html);
            $this->assertStringContainsString('>Did it come home?</option>', $html);
        }
    }

    #[Test]
    public function the_create_form_has_the_ask_box_unticked_and_the_return_note()
    {
        $html = $this->createPage();

        $this->assertFalse($this->askCloseTicked($html));
        $this->assertStringContainsString('Ask how it closed', $html);
        $this->assertStringContainsString('Arc patterns have one extra box at the end: the return on (1).', $html);
        // The Patterns fieldset stays enabled for this type.
        $this->assertSame(0, $this->xpath($html)->query('//fieldset[@id="patterns-fieldset"][@disabled]')->length);
    }

    #[Test]
    public function the_edit_form_shows_an_arc_level_as_saved()
    {
        $level = $this->arcLevel();
        $html = $this->editPage($level);

        $this->assertSame('arc_close', $this->selectedQuestionType($html));
        $this->assertTrue($this->askCloseTicked($html));
        // The row script gets the saved closes alongside the patterns.
        $this->assertStringContainsString('["soft",null]', $html);
        $this->assertStringContainsString('pattern_closes[', $html);
    }

    #[Test]
    public function an_arc_level_edited_with_the_form_keeps_all_its_settings()
    {
        $level = $this->arcLevel();
        $before = $this->comparable($level);

        // Rows are built by script: five boxes and a Close choice each.
        $fields = $this->formFields($this->editPage($level));
        $fields['function_patterns'] = $level->function_patterns;
        $fields['pattern_closes'] = ['soft', ''];
        $this->assertSame('arc_close', $fields['question_type']);

        $this->actingAs($this->admin)
            ->from(route('admin.ear-training.levels.edit', $level))
            ->post(route('admin.ear-training.levels.update', $level), $fields)
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.ear-training.levels.index', $this->stage->id));

        $this->assertSame($before, $this->comparable($level));
    }

    #[Test]
    public function an_arc_level_saves_from_the_create_form()
    {
        $fields = $this->formFields($this->createPage());
        $fields['title'] = 'Arc from form';
        $fields['level_number'] = 2;
        $fields['question_type'] = 'arc_close';
        $fields['ask_close_detail'] = '1';
        $fields['function_patterns'] = [['T', null, 'S', 'D', 'T']];
        $fields['pattern_closes'] = ['suspended'];

        $this->actingAs($this->admin)
            ->from(route('admin.ear-training.levels.create', $this->stage))
            ->post(route('admin.ear-training.levels.store', $this->stage), $fields)
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.ear-training.levels.index', $this->stage->id));

        $level = EarTrainingLevel::where('title', 'Arc from form')->firstOrFail();
        $this->assertSame('arc_close', $level->question_type);
        $this->assertTrue($level->ask_close_detail);
        $this->assertSame(['suspended'], $level->pattern_closes);
    }

    #[Test]
    public function a_failed_arc_save_shows_the_error_and_keeps_the_choices()
    {
        $fields = $this->formFields($this->createPage());
        $fields['title'] = 'Arc missing return';
        $fields['level_number'] = 2;
        $fields['question_type'] = 'arc_close';
        $fields['ask_close_detail'] = '1';
        $fields['function_patterns'] = [['T', null, 'S', 'D']]; // no return box
        $fields['pattern_closes'] = ['hard'];

        $html = $this->followingRedirects()
            ->actingAs($this->admin)
            ->from(route('admin.ear-training.levels.create', $this->stage))
            ->post(route('admin.ear-training.levels.store', $this->stage), $fields)
            ->getContent();

        $this->assertSame('arc_close', $this->selectedQuestionType($html));
        $this->assertTrue($this->askCloseTicked($html));
        $this->assertStringContainsString('["hard"]', $html);
        $this->assertSame(0, EarTrainingLevel::where('title', 'Arc missing return')->count());
    }
}
