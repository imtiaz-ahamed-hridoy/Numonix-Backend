<?php

namespace App\Services\LearningImport;

use App\Models\Learning;
use App\Models\LearningGroup;
use App\Models\LearningPageElement;
use App\Services\SentenceVisual\SentenceVisualService;
use Throwable;

/**
 * Checks a staged import from top to bottom and records everything wrong with
 * it. Writes nothing and changes nothing.
 */
class ImportValidator
{
    /** Block types listed in the model but with no editor or display logic. */
    private const UNUSABLE_TYPES = ['developer_note'];

    private const EXPECTED_MIMES = [
        'png' => ['image/png'],
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'webp' => ['image/webp'],
        'gif' => ['image/gif'],
        'mp3' => ['audio/mpeg', 'audio/mp3'],
        'm4a' => ['audio/mp4', 'video/mp4', 'audio/x-m4a'],
        'wav' => ['audio/x-wav', 'audio/wav', 'audio/vnd.wave', 'audio/wave'],
        'ogg' => ['audio/ogg', 'application/ogg', 'video/ogg'],
    ];

    public function __construct(private readonly SentenceVisualService $sentenceVisual) {}

    /**
     * @param  array<int, string>  $files  Relative paths present in the staging folder
     * @param  array<int, ImportIssue>  $priorIssues  Issues raised while unpacking
     * @param  string|null  $groupChoice  null, 'none', 'create', or an existing group id
     */
    public function validate(
        ParsedLesson $lesson,
        string $token,
        string $stagingDir,
        string $lessonFile,
        array $files,
        array $priorIssues = [],
        string $mode = ImportPlan::MODE_CREATE,
        ?int $targetLearningId = null,
        ?string $groupChoice = null,
    ): ImportPlan {
        $target = null;

        if ($mode === ImportPlan::MODE_REPLACE) {
            $target = $targetLearningId === null ? null : Learning::find($targetLearningId);
        }

        $plan = new ImportPlan(
            $lesson,
            $token,
            $stagingDir,
            $lessonFile,
            $files,
            $target === null ? ImportPlan::MODE_CREATE : ImportPlan::MODE_REPLACE,
            $target
        );

        $plan->issues = array_merge($priorIssues, $lesson->issues);

        if ($mode === ImportPlan::MODE_REPLACE && $target === null) {
            $plan->issues[] = ImportIssue::error(
                'Replace was chosen but no existing lesson was selected, or the lesson selected no longer exists. '
                .'Pick the lesson to replace from the list.'
            );
        }

        $this->checkSettings($plan);
        $this->checkPages($plan);
        $this->checkGroup($plan, $groupChoice);
        $this->checkSlug($plan);
        $this->checkReplaceTarget($plan);
        $this->checkFiles($plan);

        return $plan;
    }

    // -----------------------------------------------------------------------
    // Lesson settings
    // -----------------------------------------------------------------------

    private function checkSettings(ImportPlan $plan): void
    {
        $lesson = $plan->lesson;

        if ($lesson->title() === null) {
            $plan->issues[] = ImportIssue::error('The lesson file has no "title:" setting, and a lesson must have a title.');
        }

        $category = $lesson->category();

        if ($category === null) {
            $plan->issues[] = ImportIssue::error(
                'The lesson file has no "category:" setting. It must be one of: '.implode(', ', Learning::CATEGORIES).'.'
            );
        } elseif (! in_array($category, Learning::CATEGORIES, true)) {
            $plan->issues[] = ImportIssue::error(
                '"'.$category.'" is not a lesson category this app has. It must be one of: '
                .implode(', ', Learning::CATEGORIES).'.'
            );
        }

        if (! in_array($lesson->status(), Learning::STATUSES, true)) {
            $plan->issues[] = ImportIssue::error(
                '"status: '.$lesson->status().'" is not valid. Use one of: '.implode(', ', Learning::STATUSES).'.'
            );
        }

        $premium = $lesson->meta('premium');

        if ($premium !== null && ! in_array(strtolower($premium), ['yes', 'no', 'true', 'false', '1', '0', 'y', 'n'], true)) {
            $plan->issues[] = ImportIssue::warning(
                '"premium: '.$premium.'" was not understood, so this lesson will fall back to the category rule. Use "yes" or "no".'
            );
        }

        if ($lesson->title() !== null && mb_strlen($lesson->title()) > 255) {
            $plan->issues[] = ImportIssue::error('The title is longer than 255 characters, which is more than the database allows.');
        }

        foreach (['subtitle' => 255, 'read_time' => 255] as $key => $limit) {
            $value = $lesson->meta($key);

            if ($value !== null && mb_strlen($value) > $limit) {
                $plan->issues[] = ImportIssue::error('The "'.$key.'" setting is longer than '.$limit.' characters.');
            }
        }
    }

    // -----------------------------------------------------------------------
    // Pages and blocks
    // -----------------------------------------------------------------------

    private function checkPages(ImportPlan $plan): void
    {
        $lesson = $plan->lesson;
        $category = $lesson->category();

        if ($lesson->pages === []) {
            $plan->issues[] = ImportIssue::error(
                'The lesson file has no pages. Each screen starts with a line like "== PAGE: My page title".'
            );

            return;
        }

        if ($lesson->elementCount() === 0) {
            $plan->issues[] = ImportIssue::error('The lesson file has pages but no content blocks on any of them.');
        }

        foreach ($lesson->pages as $pageIndex => $page) {
            $pageLabel = $page->label($pageIndex);

            if ($page->isEmpty()) {
                $plan->issues[] = ImportIssue::warning(
                    'This page has no content blocks. It will still be created, as an empty screen.',
                    $pageLabel,
                    $page->line
                );
            }

            if ($page->title !== null && mb_strlen($page->title) > 255) {
                $plan->issues[] = ImportIssue::error('The page title is longer than 255 characters.', $pageLabel, $page->line);
            }

            foreach ($page->elements as $elementIndex => $element) {
                $this->checkElement($plan, $element, $category, $pageIndex, $elementIndex, $pageLabel);
            }
        }
    }

    private function checkElement(
        ImportPlan $plan,
        ParsedElement $element,
        ?string $category,
        int $pageIndex,
        int $elementIndex,
        string $pageLabel
    ): void {
        $where = $pageLabel.', block '.($elementIndex + 1).' ('.$element->type.')';

        if (in_array($element->type, self::UNUSABLE_TYPES, true)) {
            $plan->issues[] = ImportIssue::error(
                'The block type "'.$element->type.'" exists in the code but has no editor and is never displayed, '
                .'so it cannot be imported.',
                $where,
                $element->line
            );
            $plan->skip($pageIndex, $elementIndex);

            return;
        }

        if ($category !== null && in_array($category, Learning::CATEGORIES, true)
            && ! $this->isAllowedElement($category, $element->type)) {
            $plan->issues[] = ImportIssue::error(
                'A "'.$element->type.'" block is not allowed in a "'.$category.'" lesson, so the app would throw it away '
                .'without telling you. Either change the lesson category or remove this block. '
                .$this->allowedTypesHint($category),
                $where,
                $element->line
            );
            $plan->skip($pageIndex, $elementIndex);

            return;
        }

        if ($element->isFileType()) {
            $this->checkMediaElement($plan, $element, $where);

            return;
        }

        if ($element->type === 'sentence_visual') {
            $this->checkSentenceVisual($plan, $element, $where);
        }

        if ($element->type === 'table') {
            $this->checkTable($plan, $element, $where);
        }
    }

    private function checkMediaElement(ImportPlan $plan, ParsedElement $element, string $where): void
    {
        $file = $element->file;

        if ($file === null || $file === '') {
            $plan->issues[] = ImportIssue::error('This block has no file name.', $where, $element->line);

            return;
        }

        $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        $wantsAudio = $element->type === 'audio';
        $allowed = $wantsAudio ? ZipExtractor::AUDIO_EXTENSIONS : ZipExtractor::IMAGE_EXTENSIONS;

        if (! in_array($extension, $allowed, true)) {
            $plan->issues[] = ImportIssue::error(
                '"'.$file.'" is not a '.($wantsAudio ? 'sound' : 'picture').' file. '
                .($wantsAudio ? 'AUDIO:' : 'IMAGE:/CLEAR:').' needs one of: '.implode(', ', $allowed).'.',
                $where,
                $element->line
            );
        }
    }

    private function checkSentenceVisual(ImportPlan $plan, ParsedElement $element, string $where): void
    {
        $raw = $element->data['sentence_json'] ?? null;

        if (! is_string($raw)) {
            $plan->issues[] = ImportIssue::error(
                'A sentence visual has to be supplied as a "JSON sentence_visual:" block, because its structure is too '
                .'detailed to write by hand. Copy the JSON out of a lesson that already has one.',
                $where,
                $element->line
            );

            return;
        }

        $decoded = json_decode($raw, true);

        if (! is_array($decoded)) {
            $plan->issues[] = ImportIssue::error('The sentence visual JSON could not be read.', $where, $element->line);

            return;
        }

        $decoded['type'] = 'sentence_visual';

        try {
            $this->sentenceVisual->format($decoded);
        } catch (Throwable $e) {
            $plan->issues[] = ImportIssue::error(
                'The sentence visual does not pass the app\'s own checks: '.$e->getMessage().' '
                .'If it were imported, the app would show a simplified stand-in instead of your diagram.',
                $where,
                $element->line
            );
        }
    }

    private function checkTable(ImportPlan $plan, ParsedElement $element, string $where): void
    {
        $raw = $element->data['table_json'] ?? null;

        if (! is_string($raw)) {
            return;
        }

        $decoded = json_decode($raw, true);

        if (! is_array($decoded) || ! isset($decoded['rows']) || ! is_array($decoded['rows']) || $decoded['rows'] === []) {
            $plan->issues[] = ImportIssue::error('This table has no rows.', $where, $element->line);

            return;
        }

        $widths = array_map(fn ($row) => is_array($row) ? count($row) : 1, $decoded['rows']);

        if (count(array_unique($widths)) > 1) {
            $plan->issues[] = ImportIssue::warning(
                'The rows of this table do not all have the same number of cells ('.implode(', ', $widths).'). '
                .'The app uses the first row to decide how many columns there are, so short rows will show blank cells '
                .'and long rows will be cut off.',
                $where,
                $element->line
            );
        }
    }

    /**
     * The same rule the dashboard applies in LearningController::isAllowedElementForLearning().
     */
    private function isAllowedElement(string $category, string $type): bool
    {
        if (! in_array($type, LearningPageElement::TYPES, true)) {
            return false;
        }

        $isFnhCategory = in_array($category, LearningPageElement::FNH_CATEGORIES, true);
        $isFnhType = in_array($type, LearningPageElement::FNH_CASE_STUDY_TYPES, true);
        $isSharedStandard = in_array($type, LearningPageElement::FNH_SHARED_STANDARD_TYPES, true);

        if ($category === 'case_study' && $type === 'audio') {
            $isSharedStandard = true;
        }

        if ($isFnhCategory && ! $isFnhType && ! $isSharedStandard) {
            return false;
        }

        return $isFnhCategory || ! $isFnhType;
    }

    private function allowedTypesHint(string $category): string
    {
        if (in_array($category, LearningPageElement::FNH_CATEGORIES, true)) {
            $allowed = array_merge(LearningPageElement::FNH_CASE_STUDY_TYPES, LearningPageElement::FNH_SHARED_STANDARD_TYPES);

            if ($category === 'case_study') {
                $allowed[] = 'audio';
            }
        } else {
            $allowed = LearningPageElement::STANDARD_TYPES;
        }

        sort($allowed);

        return 'Allowed here: '.implode(', ', array_unique($allowed)).'.';
    }

    // -----------------------------------------------------------------------
    // Group
    // -----------------------------------------------------------------------

    private function checkGroup(ImportPlan $plan, ?string $groupChoice): void
    {
        $category = $plan->lesson->category();
        $label = $plan->lesson->groupLabel();
        $required = $category !== null && in_array($category, LearningPageElement::FNH_CATEGORIES, true);

        // A replace keeps the lesson on the shelf it is already on.
        if ($plan->isReplace()) {
            $plan->groupAction = 'none';
            $plan->group = $plan->target->group;

            if ($label !== null && $plan->target->group !== null
                && strcasecmp($label, (string) $plan->target->group->label) !== 0) {
                $plan->issues[] = ImportIssue::warning(
                    'The lesson file says the group is "'.$label.'" but lesson #'.$plan->target->id.' is on "'
                    .$plan->target->group->label.'". A replace never moves a lesson between groups, so it will stay where it is.'
                );
            }

            return;
        }

        if ($groupChoice === 'create') {
            if ($label === null) {
                $plan->issues[] = ImportIssue::error(
                    'Creating a new group was chosen, but the lesson file has no "group:" setting to take the name from.'
                );

                return;
            }

            $plan->groupAction = 'create';
            $plan->groupLabelToCreate = $label;

            return;
        }

        if ($groupChoice !== null && $groupChoice !== 'none' && ctype_digit($groupChoice)) {
            $chosen = LearningGroup::find((int) $groupChoice);

            if ($chosen === null) {
                $plan->issues[] = ImportIssue::error('The group that was chosen no longer exists. Pick another one.');

                return;
            }

            $plan->groupAction = 'existing';
            $plan->group = $chosen;

            if ($category !== null && $chosen->category !== $category) {
                $plan->issues[] = ImportIssue::warning(
                    'The group "'.$chosen->label.'" is set up for "'.$chosen->category.'" content but this lesson is a "'
                    .$category.'". It will still work, but check it is the shelf you meant.'
                );
            }

            return;
        }

        if ($groupChoice === 'none') {
            $plan->groupAction = 'none';

            if ($required) {
                $plan->issues[] = ImportIssue::error(
                    'A "'.$category.'" lesson must belong to a group, so "no group" cannot be used here.'
                );
            }

            return;
        }

        // Nothing chosen yet: work out what the lesson file implies.
        if ($label === null) {
            $plan->groupAction = 'none';

            if ($required) {
                $plan->issues[] = ImportIssue::error(
                    'A "'.$category.'" lesson must belong to a group. Add a "group:" line to the lesson file, or pick a '
                    .'group below.'
                );
            }

            return;
        }

        $match = LearningGroup::query()
            ->when($category !== null, fn ($q) => $q->where('category', $category))
            ->get()
            ->first(fn (LearningGroup $g) => strcasecmp((string) $g->label, $label) === 0);

        if ($match !== null) {
            $plan->groupAction = 'existing';
            $plan->group = $match;

            return;
        }

        $sameNameOtherCategory = LearningGroup::query()
            ->get()
            ->first(fn (LearningGroup $g) => strcasecmp((string) $g->label, $label) === 0);

        $extra = $sameNameOtherCategory !== null
            ? ' There is a group called "'.$sameNameOtherCategory->label.'" but it is set up for "'
              .$sameNameOtherCategory->category.'" content, not "'.$category.'".'
            : '';

        $plan->issues[] = ImportIssue::error(
            'There is no group called "'.$label.'" for '.($category ?? 'this category').' content.'.$extra
            .' Choose an existing group below, or tick the box to create this one. Nothing is created automatically.'
        );
    }

    // -----------------------------------------------------------------------
    // Slug and replace target
    // -----------------------------------------------------------------------

    private function checkSlug(ImportPlan $plan): void
    {
        if ($plan->isReplace()) {
            // A replace keeps the existing web address untouched.
            $plan->slug = $plan->target->slug;

            return;
        }

        $slug = $plan->lesson->slug();

        if ($slug === null || $slug === '') {
            if ($plan->lesson->title() !== null) {
                $plan->issues[] = ImportIssue::error(
                    'A web address could not be built from the title "'.$plan->lesson->title().'". '
                    .'Add a "slug:" line with plain letters, numbers and hyphens.'
                );
            }

            return;
        }

        $plan->slug = $slug;

        $existing = Learning::where('slug', $slug)->first();

        if ($existing !== null) {
            $plan->issues[] = ImportIssue::error(
                'A lesson with the web address "'.$slug.'" already exists: #'.$existing->id.' "'.$existing->title.'". '
                .'Importing will never overwrite it. Either change the title (or add a "slug:" line) to make a different '
                .'lesson, or switch to Replace below and pick that lesson on purpose.'
            );
        }
    }

    private function checkReplaceTarget(ImportPlan $plan): void
    {
        if (! $plan->isReplace()) {
            return;
        }

        $category = $plan->lesson->category();

        if ($category !== null && $category !== $plan->target->category) {
            $plan->issues[] = ImportIssue::error(
                'This lesson file is a "'.$category.'" but lesson #'.$plan->target->id.' "'.$plan->target->title
                .'" is a "'.$plan->target->category.'". The two kinds allow different content blocks, so a replace '
                .'across categories is not allowed. Pick a different lesson, or change the "category:" line.'
            );
        }

        $plan->issues[] = ImportIssue::warning(
            'Replacing rebuilds the pages and blocks of lesson #'.$plan->target->id.', which currently has '
            .$plan->target->pages()->count().' page(s). Any ticked checklist boxes on the old blocks are forgotten, '
            .'because the boxes are remembered per block. Completion progress and the attached quiz are kept.'
        );
    }

    // -----------------------------------------------------------------------
    // Files
    // -----------------------------------------------------------------------

    private function checkFiles(ImportPlan $plan): void
    {
        $referenced = $plan->lesson->referencedFiles();
        $present = $plan->files;
        $lowerMap = [];

        foreach ($present as $file) {
            $lowerMap[strtolower($file)] = $file;
        }

        $thumbnail = $plan->lesson->thumbnail();

        if ($thumbnail !== null) {
            $extension = strtolower(pathinfo($thumbnail, PATHINFO_EXTENSION));

            if (! in_array($extension, ZipExtractor::IMAGE_EXTENSIONS, true)) {
                $plan->issues[] = ImportIssue::error(
                    'The cover image "'.$thumbnail.'" is not a picture file. Use one of: '
                    .implode(', ', ZipExtractor::IMAGE_EXTENSIONS).'.'
                );
            }
        }

        foreach ($referenced as $file) {
            if (in_array($file, $present, true)) {
                $this->checkFileContents($plan, $file);

                continue;
            }

            $hint = '';

            if (isset($lowerMap[strtolower($file)])) {
                $hint = ' There is a file called "'.$lowerMap[strtolower($file)].'" - the capital letters do not match, '
                    .'and the live server treats them as different files.';
            } elseif ($present !== []) {
                $hint = ' The zip contains: '.implode(', ', array_slice($present, 0, 12))
                    .(count($present) > 12 ? ', …' : '').'.';
            }

            $plan->issues[] = ImportIssue::error(
                'The lesson file asks for "'.$file.'" but there is no such file in the zip.'.$hint
            );
        }

        $unused = array_values(array_filter(
            $present,
            fn (string $file) => $file !== $plan->lessonFile && ! in_array($file, $referenced, true)
        ));

        $plan->unusedFiles = $unused;

        foreach ($unused as $file) {
            $plan->issues[] = ImportIssue::warning(
                '"'.$file.'" is in the zip but no block uses it, so it will not be imported. '
                .'This is usually a misspelled file name.'
            );
        }
    }

    /**
     * Make sure a file really is what its name claims, rather than trusting the
     * extension. A .png that is actually something else would be served to
     * users as a picture.
     */
    private function checkFileContents(ImportPlan $plan, string $file): void
    {
        $path = $plan->absolutePathFor($file);

        if (! is_file($path)) {
            $plan->issues[] = ImportIssue::error('"'.$file.'" could not be read out of the zip.');

            return;
        }

        if (filesize($path) === 0) {
            $plan->issues[] = ImportIssue::error('"'.$file.'" is empty (0 bytes).');

            return;
        }

        $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));

        if ($extension === 'svg') {
            $head = (string) file_get_contents($path, false, null, 0, 4096);

            if (stripos($head, '<svg') === false) {
                $plan->issues[] = ImportIssue::error(
                    '"'.$file.'" is named as an SVG drawing but does not contain any SVG markup.'
                );
            }

            return;
        }

        $expected = self::EXPECTED_MIMES[$extension] ?? null;

        if ($expected === null) {
            return;
        }

        $actual = $this->detectMime($path);

        if ($actual !== null && ! in_array($actual, $expected, true)) {
            $plan->issues[] = ImportIssue::error(
                '"'.$file.'" is named ".'.$extension.'" but its contents are actually "'.$actual.'". '
                .'Re-save or rename the file so the two agree.'
            );

            return;
        }

        if (in_array($extension, ['png', 'jpg', 'jpeg', 'webp', 'gif'], true) && @getimagesize($path) === false) {
            $plan->issues[] = ImportIssue::error('"'.$file.'" is not a picture the server can read. It may be damaged.');
        }
    }

    private function detectMime(string $path): ?string
    {
        if (! function_exists('finfo_open')) {
            return null;
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);

        if ($finfo === false) {
            return null;
        }

        try {
            $mime = finfo_file($finfo, $path);

            return $mime === false ? null : strtolower($mime);
        } finally {
            finfo_close($finfo);
        }
    }
}
