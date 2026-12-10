<?php

namespace App\Console\Commands;

use App\Services\LearningImport\ImportCommitter;
use App\Services\LearningImport\ImportException;
use App\Services\LearningImport\ImportIssue;
use App\Services\LearningImport\ImportPlan;
use App\Services\LearningImport\ImportStager;
use Illuminate\Console\Command;

/**
 * Command-line twin of the admin import screens.
 *
 * Useful for checking a zip without a browser, and for testing on a local
 * machine. Exactly the same checker and the same writer are used, so a zip that
 * passes here passes in the dashboard too.
 *
 *   php artisan lesson:import path/to/lesson.zip --dry-run
 *   php artisan lesson:import path/to/lesson.zip
 *   php artisan lesson:import path/to/lesson.zip --replace=12
 *   php artisan lesson:import path/to/lesson.zip --group=3
 *   php artisan lesson:import path/to/lesson.zip --create-group
 */
class LessonImportCommand extends Command
{
    protected $signature = 'lesson:import
        {zip : Path to the lesson zip file}
        {--dry-run : Check the zip and report, but write absolutely nothing}
        {--replace= : Replace the content of this existing lesson id instead of creating a new lesson}
        {--group= : Put the new lesson in this existing group id}
        {--create-group : Create the group named in the lesson file if it does not exist yet}
        {--keep-staging : Leave the unpacked files in place afterwards, for inspection}';

    protected $description = 'Import one lesson from a zip (lesson file plus its images). Use --dry-run to check without writing.';

    public function handle(ImportStager $stager, ImportCommitter $committer): int
    {
        $zip = (string) $this->argument('zip');
        $dryRun = (bool) $this->option('dry-run');

        if (! is_file($zip)) {
            $this->components->error('No file found at: '.$zip);

            return self::FAILURE;
        }

        $groupChoice = null;

        if ($this->option('create-group')) {
            $groupChoice = 'create';
        } elseif ($this->option('group') !== null) {
            $groupChoice = (string) $this->option('group');
        }

        $replace = $this->option('replace');
        $mode = $replace !== null ? ImportPlan::MODE_REPLACE : ImportPlan::MODE_CREATE;

        $this->newLine();
        $this->components->info($dryRun ? 'DRY RUN — nothing will be written' : 'Importing lesson');

        try {
            $plan = $stager->stageAndCheck(
                $zip,
                basename($zip),
                $mode,
                $replace === null ? null : (int) $replace,
                $groupChoice
            );
        } catch (ImportException $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        $this->report($plan);

        if ($plan->hasErrors()) {
            $this->newLine();
            $this->components->error(
                count($plan->errors()).' problem(s) must be fixed before this can be imported. Nothing was written.'
            );

            if (! $this->option('keep-staging')) {
                $stager->discard($plan->token);
            }

            return self::FAILURE;
        }

        if ($dryRun) {
            $this->newLine();
            $this->components->info('Dry run finished. This zip would import cleanly. Nothing was written.');

            if (! $this->option('keep-staging')) {
                $stager->discard($plan->token);
            }

            return self::SUCCESS;
        }

        try {
            $learning = $committer->commit($plan);
        } catch (ImportException $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        if (! $this->option('keep-staging')) {
            $stager->discard($plan->token);
        }

        $this->newLine();
        $this->components->info(
            ($plan->isReplace() ? 'Replaced the content of' : 'Created').' lesson #'.$learning->id.' "'.$learning->title.'"'
        );
        $this->components->twoColumnDetail('Pages written', (string) $learning->pages()->count());
        $this->components->twoColumnDetail('Blocks written', (string) $plan->savableElementCount());
        $this->components->twoColumnDetail('Published', $learning->is_published ? 'yes' : 'no (publish it from the dashboard when ready)');
        $this->components->twoColumnDetail('Edit it at', url('/admin/learning/edit/'.$learning->id));
        $this->newLine();

        return self::SUCCESS;
    }

    private function report(ImportPlan $plan): void
    {
        $lesson = $plan->lesson;

        $this->newLine();
        $this->line('<options=bold>What this would do</>');
        $this->line('  '.$plan->headline());
        $this->newLine();

        $this->components->twoColumnDetail('Title', (string) ($lesson->title() ?? '(missing)'));
        $this->components->twoColumnDetail('Category', (string) ($lesson->category() ?? '(missing)'));
        $this->components->twoColumnDetail('Web address (slug)', (string) ($plan->slug ?? '(none)'));
        $this->components->twoColumnDetail('Status', $lesson->status());
        $this->components->twoColumnDetail('Group', $this->describeGroup($plan));
        $this->components->twoColumnDetail('Cover image', (string) ($lesson->thumbnail() ?? '(none)'));
        $this->components->twoColumnDetail('Pages', (string) count($lesson->pages));
        $this->components->twoColumnDetail('Blocks to save', (string) $plan->savableElementCount());

        $this->newLine();
        $this->line('<options=bold>Page by page</>');

        foreach ($lesson->pages as $pageIndex => $page) {
            $this->line(sprintf(
                '  <fg=cyan>Page %d</> %s%s',
                $pageIndex + 1,
                $page->title ?? '(no title)',
                $page->sectionTitle !== null ? ' · '.$page->sectionTitle : ''
            ));

            if ($page->elements === []) {
                $this->line('      (no blocks)');
            }

            foreach ($page->elements as $elementIndex => $element) {
                $skipped = $plan->isSkipped($pageIndex, $elementIndex);
                $detail = $element->isFileType() ? (string) $element->file : $element->summary();

                $this->line(sprintf(
                    '      %s%-26s %s',
                    $skipped ? '<fg=red>SKIP</> ' : '     ',
                    $element->type,
                    mb_strimwidth(trim(preg_replace('/\s+/', ' ', $detail) ?? ''), 0, 90, '…')
                ));
            }
        }

        $this->printIssues('Problems (these block the import)', $plan->errors(), 'red');
        $this->printIssues('Things to check (these do not block it)', $plan->warnings(), 'yellow');

        if ($plan->errors() === [] && $plan->warnings() === []) {
            $this->newLine();
            $this->line('<fg=green>No problems and nothing to query.</>');
        }
    }

    /**
     * @param  array<int, ImportIssue>  $issues
     */
    private function printIssues(string $heading, array $issues, string $colour): void
    {
        if ($issues === []) {
            return;
        }

        $this->newLine();
        $this->line('<options=bold>'.$heading.'</>');

        foreach ($issues as $issue) {
            $this->line('  <fg='.$colour.'>•</> '.$issue->describe());
        }
    }

    private function describeGroup(ImportPlan $plan): string
    {
        return match ($plan->groupAction) {
            'create' => 'create a new group called "'.$plan->groupLabelToCreate.'"',
            'existing' => '#'.($plan->group?->id ?? '?').' '.($plan->group?->label ?? ''),
            default => $plan->isReplace()
                ? ($plan->group?->label ?? 'none').' (unchanged)'
                : 'none',
        };
    }
}
