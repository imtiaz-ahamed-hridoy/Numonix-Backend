<?php

namespace Tests\Feature\EarTraining;

use App\Models\EarTrainingLevel;
use App\Models\EarTrainingStage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The level edit form must pre-select the saved Chord Size. The model casts
 * chord_size to an integer, so a string comparison selected nothing, the
 * browser fell back to the first option (3), and saving reset 4/5 to 3.
 */
class EarTrainingLevelEditFormTest extends TestCase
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

    public static function chordSizes(): array
    {
        return [
            '3 (Triad)' => [3],
            '4 (Tetrad)' => [4],
            '5 (Pentad)' => [5],
        ];
    }

    #[Test]
    #[DataProvider('chordSizes')]
    public function the_edit_form_selects_the_saved_chord_size(int $size)
    {
        $level = $this->stage->levels()->create([
            'level_number' => 1,
            'title' => "Size $size",
            'exercise_type' => 'identify_function',
            'function_patterns' => [
                ['T', null, 'S', null],
                ['T', null, 'D', null],
                ['S', null, 'D', null],
                ['D', null, 'S', null],
            ],
            'chord_size' => (string) $size,
        ]);
        $this->assertSame($size, $level->fresh()->chord_size);

        $response = $this->actingAs($this->admin)
            ->get(route('admin.ear-training.levels.edit', $level));

        $response->assertOk();
        $html = $response->getContent();

        $this->assertMatchesRegularExpression(
            '/<option value="' . $size . '"\s+selected\s*>/',
            $html,
            "Chord Size $size should be the selected option."
        );
        foreach (array_diff([3, 4, 5], [$size]) as $other) {
            $this->assertDoesNotMatchRegularExpression(
                '/<option value="' . $other . '"\s+selected\s*>/',
                $html,
                "Chord Size $other must not be selected when $size is saved."
            );
        }
    }
}
