<?php

namespace Tests\Feature\Learning;

use App\Models\Learning;
use App\Models\LearningGroup;
use App\Models\LearningPage;
use App\Models\LearningPageElement;
use App\Models\LearningUserProgress;
use App\Models\Quiz;
use App\Models\User;
use App\Notifications\AppNotification;
use App\Services\LearningImport\ImportCommitter;
use App\Services\LearningImport\ImportException;
use App\Services\LearningImport\ImportPlan;
use App\Services\LearningImport\ImportStager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;
use ZipArchive;

class LessonImportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $ordinaryUser;

    /** @var array<int, string> */
    private array $tempPaths = [];

    /** @var array<int, string> Staging folders that already existed when this test started */
    private array $stagingBefore = [];

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $this->admin = User::factory()->create(['role' => 'Admin', 'status' => 'active']);
        $this->ordinaryUser = User::factory()->create(['role' => 'User', 'status' => 'active']);

        $this->stagingBefore = $this->stagingFolders();
    }

    protected function tearDown(): void
    {
        $this->sweepStagingArea();

        foreach ($this->tempPaths as $path) {
            if (is_file($path)) {
                @unlink($path);
            }
        }

        parent::tearDown();
    }

    // =====================================================================
    // Happy path
    // =====================================================================
    #[\PHPUnit\Framework\Attributes\Test]
    public function it_creates_a_lesson_with_its_pages_blocks_and_image(): void
    {
        $zip = $this->makeZip([
            'lesson.txt' => $this->sampleLesson(),
            'images/diagram.png' => $this->pngBytes(),
        ]);

        $learning = $this->import($zip);

        $this->assertSame('Two Page Sample', $learning->title);
        $this->assertSame('lesson', $learning->category);
        $this->assertSame('two-page-sample', $learning->slug);
        $this->assertSame('4 min', $learning->read_time);
        $this->assertSame('A short sample.', $learning->summary);
        $this->assertSame('active', $learning->status);
        $this->assertFalse((bool) $learning->is_published, 'An imported lesson must start unpublished.');

        $pages = $learning->pages()->orderBy('page_number')->get();
        $this->assertCount(2, $pages);
        $this->assertSame([1, 2], $pages->pluck('page_number')->all());
        $this->assertSame('First Page', $pages[0]->title);
        $this->assertSame('Core Pattern', $pages[0]->section_title);
        $this->assertSame('Second Page', $pages[1]->title);

        // Page 1: the block types, in order.
        $this->assertSame(
            ['title', 'subtitle', 'section_label', 'text', 'bullet_list', 'image', 'info_box', 'key_insight'],
            $pages[0]->elements()->orderBy('position')->pluck('type')->all()
        );
        $this->assertSame([1, 2, 3, 4, 5, 6, 7, 8], $pages[0]->elements()->orderBy('position')->pluck('position')->all());

        // Page 2.
        $this->assertSame(
            ['checklist', 'table'],
            $pages[1]->elements()->orderBy('position')->pluck('type')->all()
        );
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function it_stores_block_data_in_the_same_shape_the_dashboard_produces(): void
    {
        $zip = $this->makeZip([
            'lesson.txt' => $this->sampleLesson(),
            'images/diagram.png' => $this->pngBytes(),
        ]);

        $learning = $this->import($zip);
        $elements = LearningPageElement::query()->get()->keyBy('type');

        // Plain text blocks hold a single 'text' key.
        $this->assertSame(['text' => 'First Page Heading'], $elements['title']->data);
        $this->assertEquals(['text' => 'Start here'], $elements['section_label']->data);

        // A wrapped paragraph becomes one block, joined with spaces.
        $this->assertSame(
            ['text' => 'This paragraph is written over two lines and should join into one.'],
            $elements['text']->data
        );

        // Bullet lists become a plain 'items' array.
        $this->assertEquals(['items' => ['First bullet', 'Second bullet']], $elements['bullet_list']->data);

        // Checklists become 'items' of text/checked pairs, all unchecked.
        $this->assertEquals([
            'items' => [
                ['text' => 'I understand the first thing', 'checked' => false],
                ['text' => 'I understand the second thing', 'checked' => false],
            ],
        ], $elements['checklist']->data);

        // Callout boxes hold title plus text.
        $this->assertEquals(['title' => 'Remember', 'text' => 'Harmony is motion.'], $elements['info_box']->data);
        $this->assertEquals(['title' => 'Takeaway', 'text' => 'Function beats name.'], $elements['key_insight']->data);

        // Tables are stored as the decoded structure, not as a JSON string.
        $table = $elements['table']->data;
        $this->assertSame('The primary cycle', $table['title']);
        $this->assertSame([['Beat', '1', '2'], ['Function', 'T', 'S']], $table['rows']);
        $this->assertArrayNotHasKey('table_json', $table);

        // Image blocks carry caption/alt in data and the file on disk.
        $image = $elements['image'];
        $this->assertEquals(['caption' => 'A caption', 'alt' => 'Alt text'], $image->data);
        $this->assertNotNull($image->getRawOriginal('file_url'));
        $this->assertStringContainsString('learnings/elements/images/', (string) $image->getRawOriginal('file_url'));

        $stored = Str::after((string) $image->getRawOriginal('file_url'), '/storage/');
        Storage::disk('public')->assertExists($stored);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function it_accepts_a_sentence_visual_through_the_json_escape_hatch(): void
    {
        $zip = $this->makeZip([
            'lesson.txt' => $this->headerFor('JSON Sample', 'json-sample')
                ."== PAGE: Beats\n\nJSON sentence_visual:\n"
                .$this->validSentenceVisualJson()
                ."\nEND\n",
        ]);

        $learning = $this->import($zip);
        $element = LearningPageElement::where('type', 'sentence_visual')->firstOrFail();

        $this->assertSame('sentence_visual', $element->data['type']);
        $this->assertCount(4, $element->data['beats']);
        $this->assertCount(1, $element->data['rows']);
        $this->assertSame('T', $element->data['rows'][0]['cells'][0]['functions'][0]['world']);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function it_creates_a_group_only_when_that_is_explicitly_chosen(): void
    {
        $contents = "title: Grouped Lesson\ncategory: lesson\ngroup: Module 9: Brand New\n\n"
            ."== PAGE: One\n\n# Hello\n";
        $zip = $this->makeZip(['lesson.txt' => $contents]);

        // Without a choice, an unknown group is an error and nothing is created.
        $plan = $this->check($zip);
        $this->assertTrue($plan->hasErrors());
        $this->assertStringContainsString('no group called "Module 9: Brand New"', $this->allMessages($plan));
        $this->assertSame(0, LearningGroup::count());

        // Asking for it explicitly creates it.
        $plan = $this->check($zip, ImportPlan::MODE_CREATE, null, 'create');
        $this->assertFalse($plan->hasErrors(), $this->allMessages($plan));

        $learning = app(ImportCommitter::class)->commit($plan);

        $this->assertSame(1, LearningGroup::count());
        $this->assertSame('Module 9: Brand New', $learning->group->label);
        $this->assertSame('lesson', $learning->group->category);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function importing_sends_no_push_notification_even_though_the_dashboard_would(): void
    {
        Notification::fake();

        $zip = $this->makeZip([
            'lesson.txt' => $this->sampleLesson(),
            'images/diagram.png' => $this->pngBytes(),
        ]);

        $this->import($zip);

        Notification::assertNothingSent();
        Notification::assertNotSentTo([$this->ordinaryUser], AppNotification::class);
    }

    // =====================================================================
    // Try to break it
    // =====================================================================

    #[\PHPUnit\Framework\Attributes\Test]
    public function it_reports_an_image_named_in_the_lesson_but_missing_from_the_zip(): void
    {
        $zip = $this->makeZip(['lesson.txt' => $this->sampleLesson()]); // no images/diagram.png

        $plan = $this->check($zip);

        $this->assertTrue($plan->hasErrors());
        $this->assertStringContainsString('asks for "images/diagram.png" but there is no such file', $this->allMessages($plan));
        $this->assertSame(0, Learning::count());
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function it_only_warns_about_a_file_in_the_zip_that_nothing_uses(): void
    {
        $zip = $this->makeZip([
            'lesson.txt' => $this->sampleLesson(),
            'images/diagram.png' => $this->pngBytes(),
            'images/left-over.png' => $this->pngBytes(),
        ]);

        $plan = $this->check($zip);

        $this->assertFalse($plan->hasErrors(), $this->allMessages($plan));
        $this->assertStringContainsString('"images/left-over.png" is in the zip but no block uses it', $this->allMessages($plan));
        $this->assertContains('images/left-over.png', $plan->unusedFiles);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function it_reports_a_near_miss_on_capital_letters_in_a_file_name(): void
    {
        $zip = $this->makeZip([
            'lesson.txt' => $this->sampleLesson(),
            'images/Diagram.PNG' => $this->pngBytes(),
        ]);

        $plan = $this->check($zip);

        $this->assertTrue($plan->hasErrors());
        $this->assertStringContainsString('the capital letters do not match', $this->allMessages($plan));
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function it_refuses_a_block_type_the_lesson_category_does_not_allow(): void
    {
        // what_fnh_reveals is only for case_study / fnh_architecture. The dashboard
        // would silently throw it away; the importer must say so instead.
        $contents = $this->headerFor('Wrong Block', 'wrong-block')
            ."== PAGE: One\n\nJSON what_fnh_reveals:\n"
            .'{"label":"WHAT FNH REVEALS","text":"Something","label_color":"#7C3AED"}'
            ."\nEND\n";

        $plan = $this->check($this->makeZip(['lesson.txt' => $contents]));

        $this->assertTrue($plan->hasErrors());
        $this->assertStringContainsString('is not allowed in a "lesson" lesson', $this->allMessages($plan));
        $this->assertTrue($plan->isSkipped(0, 0));
        $this->assertSame(0, Learning::count());
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function it_allows_an_fnh_block_in_a_case_study(): void
    {
        $group = LearningGroup::create(['category' => 'case_study', 'label' => 'Case Studies']);

        $contents = "title: A Case Study\ncategory: case_study\ngroup: Case Studies\n\n"
            ."== PAGE: One\n\nJSON what_fnh_reveals:\n"
            .'{"label":"WHAT FNH REVEALS","text":"Something","label_color":"#7C3AED"}'
            ."\nEND\n";

        $plan = $this->check($this->makeZip(['lesson.txt' => $contents]));

        $this->assertFalse($plan->hasErrors(), $this->allMessages($plan));

        $learning = app(ImportCommitter::class)->commit($plan);

        $this->assertSame($group->id, $learning->group_id);
        $this->assertSame('what_fnh_reveals', LearningPageElement::firstOrFail()->type);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function it_reports_json_that_cannot_be_read(): void
    {
        $contents = $this->headerFor('Bad JSON', 'bad-json')
            ."== PAGE: One\n\nJSON table:\n{\"rows\": [[\"a\", \"b\"],,]}\nEND\n";

        $plan = $this->check($this->makeZip(['lesson.txt' => $contents]));

        $this->assertTrue($plan->hasErrors());
        $this->assertStringContainsString('could not be read', $this->allMessages($plan));
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function it_reports_a_json_block_that_is_never_closed(): void
    {
        $contents = $this->headerFor('Unclosed', 'unclosed')
            ."== PAGE: One\n\nJSON table:\n{\"rows\": [[\"a\"]]}\n";

        $plan = $this->check($this->makeZip(['lesson.txt' => $contents]));

        $this->assertTrue($plan->hasErrors());
        $this->assertStringContainsString('never closed', $this->allMessages($plan));
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function it_reports_an_unknown_block_type_in_a_json_block(): void
    {
        $contents = $this->headerFor('Unknown Type', 'unknown-type')
            ."== PAGE: One\n\nJSON wibble_box:\n{\"text\":\"hi\"}\nEND\n";

        $plan = $this->check($this->makeZip(['lesson.txt' => $contents]));

        $this->assertTrue($plan->hasErrors());
        $this->assertStringContainsString('"wibble_box" is not a block type this app has', $this->allMessages($plan));
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function it_reports_a_sentence_visual_the_app_would_reject(): void
    {
        // Beat 9 does not exist: there are only four beats.
        $broken = '{"type":"sentence_visual","beats":[{"label":"1"},{"label":"2"},{"label":"3"},{"label":"4"}],'
            .'"rows":[{"mode":"cells","cells":[{"type":"normal","beat":9,"functions":[{"world":"T","notes":[]}]}]}]}';

        $contents = $this->headerFor('Broken Visual', 'broken-visual')
            ."== PAGE: One\n\nJSON sentence_visual:\n".$broken."\nEND\n";

        $plan = $this->check($this->makeZip(['lesson.txt' => $contents]));

        $this->assertTrue($plan->hasErrors());
        $this->assertStringContainsString('does not pass the app', $this->allMessages($plan));
        $this->assertStringContainsString('invalid beat', $this->allMessages($plan));
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function it_refuses_a_zip_that_tries_to_write_outside_its_folder(): void
    {
        $zip = $this->makeZip([
            'lesson.txt' => $this->sampleLesson(),
            '../../escaped.txt' => 'gotcha',
        ]);

        $this->expectException(ImportException::class);
        $this->expectExceptionMessageMatches('/climb out of its folder/');

        $this->check($zip);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function it_refuses_a_zip_entry_with_an_absolute_path(): void
    {
        $zip = $this->makeZip([
            'lesson.txt' => $this->sampleLesson(),
            '/etc/numonix-escaped.txt' => 'gotcha',
        ]);

        $this->expectException(ImportException::class);
        $this->expectExceptionMessageMatches('/absolute path/');

        $this->check($zip);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function it_refuses_a_zip_with_too_many_files(): void
    {
        $files = ['lesson.txt' => $this->sampleLesson()];

        for ($i = 0; $i < 310; $i++) {
            $files['images/pad-'.$i.'.png'] = $this->pngBytes();
        }

        $this->expectException(ImportException::class);
        $this->expectExceptionMessageMatches('/more than 300 files/');

        $this->check($this->makeZip($files));
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function it_refuses_a_kind_of_file_it_does_not_accept(): void
    {
        $zip = $this->makeZip([
            'lesson.txt' => $this->sampleLesson(),
            'images/diagram.png' => $this->pngBytes(),
            'nasty.php' => '<?php echo "hello"; ?>',
        ]);

        $plan = $this->check($zip);

        $this->assertTrue($plan->hasErrors());
        $this->assertStringContainsString('which is a kind of file this tool will not accept', $this->allMessages($plan));
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function it_rejects_svg_files_in_import_archives(): void
    {
        $zip = $this->makeZip([
            'lesson.txt' => $this->sampleLesson(),
            'images/diagram.svg' => '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>',
        ]);

        $plan = $this->check($zip);

        $this->assertTrue($plan->hasErrors());
        $this->assertStringContainsString('images/diagram.svg', $this->allMessages($plan));
        $this->assertStringContainsString('will not accept', $this->allMessages($plan));
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function a_problem_found_while_unpacking_is_reported_again_on_every_re_check(): void
    {
        $zip = $this->makeZip([
            'lesson.txt' => $this->sampleLesson(),
            'images/diagram.png' => $this->pngBytes(),
            'nasty.php' => '<?php echo "hello"; ?>',
        ]);

        $plan = $this->check($zip);
        $this->assertTrue($plan->hasErrors());

        // Pressing Re-check, or posting straight to confirm, must not make the
        // unpacking error quietly disappear.
        $again = app(ImportStager::class)->check($plan->token);
        $this->assertTrue($again->hasErrors(), 'The unpacking error vanished on re-check.');
        $this->assertStringContainsString('will not accept', $this->allMessages($again));

        $this->actingAs($this->admin)->post(route('learning.import.commit'), [
            'token' => $plan->token,
            'mode' => 'create',
        ])->assertOk()->assertSee('Import preview');

        $this->assertSame(0, Learning::count());
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function it_refuses_a_file_whose_contents_do_not_match_its_name(): void
    {
        $zip = $this->makeZip([
            'lesson.txt' => $this->sampleLesson(),
            'images/diagram.png' => 'This is plain text pretending to be a picture.',
        ]);

        $plan = $this->check($zip);

        $this->assertTrue($plan->hasErrors());
        $this->assertStringContainsString('but its contents are actually', $this->allMessages($plan));
        $this->assertSame(0, Learning::count());
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function it_refuses_a_zip_with_no_lesson_file(): void
    {
        $this->expectException(ImportException::class);
        $this->expectExceptionMessageMatches('/does not contain a lesson file/');

        $this->check($this->makeZip(['images/diagram.png' => $this->pngBytes()]));
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function it_refuses_to_overwrite_a_lesson_that_already_has_that_web_address(): void
    {
        $existing = Learning::create([
            'category' => 'lesson',
            'title' => 'Two Page Sample',
            'slug' => 'two-page-sample',
            'status' => 'active',
            'is_published' => true,
        ]);

        $zip = $this->makeZip([
            'lesson.txt' => $this->sampleLesson(),
            'images/diagram.png' => $this->pngBytes(),
        ]);

        $plan = $this->check($zip);

        $this->assertTrue($plan->hasErrors());
        $this->assertStringContainsString('already exists', $this->allMessages($plan));
        $this->assertStringContainsString('never overwrite', $this->allMessages($plan));

        // The existing lesson is untouched and no second lesson appeared.
        $this->assertSame(1, Learning::count());
        $this->assertTrue((bool) $existing->fresh()->is_published);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function the_committer_refuses_to_write_a_plan_that_still_has_errors(): void
    {
        $plan = $this->check($this->makeZip(['lesson.txt' => $this->sampleLesson()])); // missing image

        $this->assertTrue($plan->hasErrors());

        $this->expectException(ImportException::class);
        $this->expectExceptionMessageMatches('/problems that must be fixed/');

        app(ImportCommitter::class)->commit($plan);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function a_failed_write_leaves_no_half_built_lesson_behind(): void
    {
        $zip = $this->makeZip([
            'lesson.txt' => $this->sampleLesson(),
            'images/diagram.png' => $this->pngBytes(),
        ]);

        $plan = $this->check($zip);
        $this->assertFalse($plan->hasErrors(), $this->allMessages($plan));

        // Pull the image out from under the committer after the check has passed.
        @unlink($plan->absolutePathFor('images/diagram.png'));

        try {
            app(ImportCommitter::class)->commit($plan);
            $this->fail('The commit should have failed.');
        } catch (ImportException $e) {
            $this->assertStringContainsString('went missing', $e->getMessage());
        }

        $this->assertSame(0, Learning::count(), 'The transaction must have rolled the lesson back.');
        $this->assertSame(0, LearningPage::count());
        $this->assertSame(0, LearningPageElement::count());
    }

    // =====================================================================
    // Replace
    // =====================================================================

    #[\PHPUnit\Framework\Attributes\Test]
    public function replacing_keeps_the_lesson_row_its_address_its_quiz_and_peoples_progress(): void
    {
        $group = LearningGroup::create(['category' => 'lesson', 'label' => 'Module 1']);

        $existing = Learning::create([
            'category' => 'lesson',
            'title' => 'The Old Title',
            'slug' => 'the-old-address',
            'status' => 'coming_soon',
            'is_published' => true,
            'is_premium' => true,
            'group_id' => $group->id,
        ]);

        $oldPage = LearningPage::create(['learning_id' => $existing->id, 'page_number' => 1, 'title' => 'Old page']);
        LearningPageElement::create([
            'learning_page_id' => $oldPage->id, 'position' => 1, 'type' => 'text', 'data' => ['text' => 'old'],
        ]);

        $quiz = Quiz::create(['learning_id' => $existing->id, 'status' => 'published']);
        $progress = LearningUserProgress::create([
            'user_id' => $this->ordinaryUser->id,
            'learning_id' => $existing->id,
            'is_completed' => true,
            'last_viewed_page' => 1,
        ]);

        $zip = $this->makeZip([
            'lesson.txt' => $this->sampleLesson(),
            'images/diagram.png' => $this->pngBytes(),
        ]);

        $plan = $this->check($zip, ImportPlan::MODE_REPLACE, $existing->id);
        $this->assertFalse($plan->hasErrors(), $this->allMessages($plan));

        $learning = app(ImportCommitter::class)->commit($plan);

        // Same row.
        $this->assertSame($existing->id, $learning->id);
        $this->assertSame(1, Learning::count());

        // Kept: web address, group, published state, premium flag, status.
        $this->assertSame('the-old-address', $learning->slug);
        $this->assertSame($group->id, $learning->group_id);
        $this->assertTrue((bool) $learning->is_published);
        $this->assertTrue((bool) $learning->is_premium);
        $this->assertSame('coming_soon', $learning->status);

        // Refreshed: the written content.
        $this->assertSame('Two Page Sample', $learning->title);
        $this->assertSame(2, $learning->pages()->count());
        $this->assertDatabaseMissing('learning_pages', ['id' => $oldPage->id]);

        // Survived: the quiz and the progress record.
        $this->assertDatabaseHas('quizzes', ['id' => $quiz->id, 'learning_id' => $existing->id]);
        $this->assertDatabaseHas('learning_user_progress', ['id' => $progress->id, 'is_completed' => true]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function replacing_across_categories_is_refused(): void
    {
        $existing = Learning::create([
            'category' => 'case_study',
            'title' => 'A Case Study',
            'slug' => 'a-case-study',
            'status' => 'active',
        ]);

        $zip = $this->makeZip([
            'lesson.txt' => $this->sampleLesson(),
            'images/diagram.png' => $this->pngBytes(),
        ]);

        $plan = $this->check($zip, ImportPlan::MODE_REPLACE, $existing->id);

        $this->assertTrue($plan->hasErrors());
        $this->assertStringContainsString('across categories is not allowed', $this->allMessages($plan));
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function replacing_leaves_the_old_image_files_on_disk(): void
    {
        $existing = Learning::create([
            'category' => 'lesson',
            'title' => 'Has An Image',
            'slug' => 'has-an-image',
            'status' => 'active',
        ]);
        $page = LearningPage::create(['learning_id' => $existing->id, 'page_number' => 1, 'title' => 'p']);
        Storage::disk('public')->put('learnings/elements/images/old-file.png', $this->pngBytes());
        LearningPageElement::create([
            'learning_page_id' => $page->id,
            'position' => 1,
            'type' => 'image',
            'data' => [],
            'file_url' => '/storage/learnings/elements/images/old-file.png',
        ]);

        $zip = $this->makeZip([
            'lesson.txt' => $this->sampleLesson(),
            'images/diagram.png' => $this->pngBytes(),
        ]);

        $plan = $this->check($zip, ImportPlan::MODE_REPLACE, $existing->id);
        app(ImportCommitter::class)->commit($plan);

        Storage::disk('public')->assertExists('learnings/elements/images/old-file.png');
    }

    // =====================================================================
    // The admin screens
    // =====================================================================

    #[\PHPUnit\Framework\Attributes\Test]
    public function the_import_screens_are_for_admins_only(): void
    {
        $this->get(route('learning.import.form'))->assertRedirect(route('login'));

        $this->actingAs($this->ordinaryUser)
            ->get(route('learning.import.form'))
            ->assertRedirect(route('login'));

        $this->actingAs($this->admin)
            ->get(route('learning.import.form'))
            ->assertOk()
            ->assertSee('Import a Lesson from a Zip');
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function uploading_a_zip_shows_a_preview_and_writes_nothing(): void
    {
        $zip = $this->makeZip([
            'lesson.txt' => $this->sampleLesson(),
            'images/diagram.png' => $this->pngBytes(),
        ]);

        $response = $this->actingAs($this->admin)->post(route('learning.import.check'), [
            'lesson_zip' => new UploadedFile($zip, 'lesson.zip', 'application/zip', null, true),
        ]);

        $response->assertOk()
            ->assertSee('Import preview')
            ->assertSee('nothing has been saved yet')
            ->assertSee('Two Page Sample')
            ->assertSee('imports always start unpublished');

        $this->assertSame(0, Learning::count());
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function confirming_the_preview_creates_the_lesson(): void
    {
        $zip = $this->makeZip([
            'lesson.txt' => $this->sampleLesson(),
            'images/diagram.png' => $this->pngBytes(),
        ]);

        $plan = $this->check($zip);

        $response = $this->actingAs($this->admin)->post(route('learning.import.commit'), [
            'token' => $plan->token,
            'mode' => 'create',
        ]);

        $learning = Learning::firstOrFail();
        $response->assertRedirect(route('learning.edit', $learning->id));
        $this->assertSame('Two Page Sample', $learning->title);
        $this->assertFalse((bool) $learning->is_published);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function a_replace_needs_the_confirmation_box_ticked(): void
    {
        $existing = Learning::create([
            'category' => 'lesson', 'title' => 'Existing', 'slug' => 'existing', 'status' => 'active',
        ]);

        $zip = $this->makeZip([
            'lesson.txt' => $this->sampleLesson(),
            'images/diagram.png' => $this->pngBytes(),
        ]);

        $plan = $this->check($zip, ImportPlan::MODE_REPLACE, $existing->id);

        // No confirm_replace: nothing happens.
        $this->actingAs($this->admin)->post(route('learning.import.commit'), [
            'token' => $plan->token,
            'mode' => 'replace',
            'target_learning_id' => $existing->id,
        ])->assertOk()->assertSee('Import preview');

        $this->assertSame('Existing', $existing->fresh()->title);
        $this->assertSame(0, LearningPage::count());

        // With it ticked, the replace goes ahead.
        $this->actingAs($this->admin)->post(route('learning.import.commit'), [
            'token' => $plan->token,
            'mode' => 'replace',
            'target_learning_id' => $existing->id,
            'confirm_replace' => '1',
        ])->assertRedirect(route('learning.edit', $existing->id));

        $this->assertSame('Two Page Sample', $existing->fresh()->title);
        $this->assertSame(2, LearningPage::count());
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function cancelling_deletes_the_staged_files(): void
    {
        $zip = $this->makeZip(['lesson.txt' => $this->sampleLesson(), 'images/diagram.png' => $this->pngBytes()]);
        $plan = $this->check($zip);

        $this->assertDirectoryExists($plan->stagingDir);

        $this->actingAs($this->admin)
            ->post(route('learning.import.cancel'), ['token' => $plan->token])
            ->assertRedirect(route('learning.import.form'));

        $this->assertDirectoryDoesNotExist($plan->stagingDir);
        $this->assertSame(0, Learning::count());
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function the_staged_file_route_refuses_paths_outside_the_import(): void
    {
        $zip = $this->makeZip(['lesson.txt' => $this->sampleLesson(), 'images/diagram.png' => $this->pngBytes()]);
        $plan = $this->check($zip);

        $this->actingAs($this->admin)
            ->get(route('learning.import.file', ['token' => $plan->token, 'path' => 'images/diagram.png']))
            ->assertOk();

        $this->actingAs($this->admin)
            ->get(route('learning.import.file', ['token' => $plan->token, 'path' => '../../../../../etc/passwd']))
            ->assertNotFound();

        // The lesson text is not a picture, so it is not served either.
        $this->actingAs($this->admin)
            ->get(route('learning.import.file', ['token' => $plan->token, 'path' => 'lesson.txt']))
            ->assertNotFound();

        $this->actingAs($this->ordinaryUser)
            ->get(route('learning.import.file', ['token' => $plan->token, 'path' => 'images/diagram.png']))
            ->assertRedirect(route('login'));
    }

    // =====================================================================
    // The command line
    // =====================================================================

    #[\PHPUnit\Framework\Attributes\Test]
    public function the_dry_run_writes_absolutely_nothing(): void
    {
        $zip = $this->makeZip([
            'lesson.txt' => $this->sampleLesson(),
            'images/diagram.png' => $this->pngBytes(),
        ]);

        $this->artisan('lesson:import', ['zip' => $zip, '--dry-run' => true])
            ->assertExitCode(0);

        $this->assertSame(0, Learning::count());
        $this->assertSame(0, LearningPage::count());
        $this->assertSame(0, LearningPageElement::count());
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function the_command_imports_for_real_without_dry_run(): void
    {
        $zip = $this->makeZip([
            'lesson.txt' => $this->sampleLesson(),
            'images/diagram.png' => $this->pngBytes(),
        ]);

        $this->artisan('lesson:import', ['zip' => $zip])->assertExitCode(0);

        $this->assertSame(1, Learning::count());
        $this->assertFalse((bool) Learning::firstOrFail()->is_published);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function the_command_fails_and_writes_nothing_when_the_zip_is_wrong(): void
    {
        $zip = $this->makeZip(['lesson.txt' => $this->sampleLesson()]); // missing image

        $this->artisan('lesson:import', ['zip' => $zip])->assertExitCode(1);

        $this->assertSame(0, Learning::count());
    }

    // =====================================================================
    // Helpers
    // =====================================================================

    private function import(string $zipPath): Learning
    {
        $plan = $this->check($zipPath);

        $this->assertFalse($plan->hasErrors(), 'Expected a clean import but got: '.$this->allMessages($plan));

        return app(ImportCommitter::class)->commit($plan);
    }

    private function check(
        string $zipPath,
        string $mode = ImportPlan::MODE_CREATE,
        ?int $target = null,
        ?string $groupChoice = null
    ): ImportPlan {
        $plan = app(ImportStager::class)->stageAndCheck($zipPath, 'lesson.zip', $mode, $target, $groupChoice);
        return $plan;
    }

    /**
     * Delete every staging folder this test created, whoever created it - the
     * stager writes to the real filesystem, not to a faked disk.
     */
    private function sweepStagingArea(): void
    {
        $stager = app(ImportStager::class);

        foreach (array_diff($this->stagingFolders(), $this->stagingBefore) as $token) {
            try {
                $stager->discard($token);
            } catch (\Throwable) {
                // already gone
            }
        }
    }

    /**
     * @return array<int, string>
     */
    private function stagingFolders(): array
    {
        $root = app(ImportStager::class)->root();

        if (! is_dir($root)) {
            return [];
        }

        return array_values(array_map('basename', (array) glob($root.DIRECTORY_SEPARATOR.'*', GLOB_ONLYDIR)));
    }

    private function allMessages(ImportPlan $plan): string
    {
        return implode(' || ', array_map(fn ($i) => $i->describe(), $plan->issues));
    }

    /**
     * @param  array<string, string>  $files  path inside the zip => contents
     */
    private function makeZip(array $files): string
    {
        $path = tempnam(sys_get_temp_dir(), 'numonix-import-').'.zip';
        $this->tempPaths[] = $path;

        $zip = new ZipArchive();
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        foreach ($files as $name => $contents) {
            $zip->addFromString($name, $contents);
        }

        $zip->close();

        return $path;
    }

    private function headerFor(string $title, string $slug): string
    {
        return "title: {$title}\nslug: {$slug}\ncategory: lesson\n\n";
    }

    private function sampleLesson(): string
    {
        return <<<'TXT'
title: Two Page Sample
category: lesson
read_time: 4 min
summary: A short sample.
status: active
premium: no

== PAGE: First Page
section: Core Pattern

# First Page Heading
## A smaller heading
LABEL: Start here
This paragraph is written over two lines
and should join into one.

- First bullet
- Second bullet

IMAGE: images/diagram.png | A caption | Alt text

INFO: Remember | Harmony is motion.
KEY: Takeaway | Function beats name.

== PAGE: Second Page

[ ] I understand the first thing
[ ] I understand the second thing

TABLE: The primary cycle
Beat | 1 | 2
Function | T | S
TXT;
    }

    private function validSentenceVisualJson(): string
    {
        return '{"type":"sentence_visual","label":"CYCLE","beats":[{"label":"1"},{"label":"2"},{"label":"3"},{"label":"4"}],'
            .'"rows":[{"mode":"cells","cells":['
            .'{"type":"normal","beat":1,"functions":[{"world":"T","notes":[]}]},'
            .'{"type":"normal","beat":2,"functions":[{"world":"S","notes":[]}]},'
            .'{"type":"normal","beat":3,"functions":[{"world":"D","notes":[]}]},'
            .'{"type":"normal","beat":4,"functions":[{"world":"T","notes":[]}]}'
            .']}]}';
    }

    private function pngBytes(): string
    {
        $image = imagecreatetruecolor(40, 20);
        imagefilledrectangle($image, 0, 0, 40, 20, imagecolorallocate($image, 20, 80, 160));

        ob_start();
        imagepng($image);
        $bytes = (string) ob_get_clean();
        imagedestroy($image);

        return $bytes;
    }
}
