<?php

namespace App\Services\LearningImport;

use App\Models\Learning;
use App\Models\LearningGroup;

/**
 * Everything that has been worked out about one staged import: what would be
 * written, and everything wrong with it. Holding a plan writes nothing.
 */
class ImportPlan
{
    public const MODE_CREATE = 'create';

    public const MODE_REPLACE = 'replace';

    /** @var array<int, ImportIssue> */
    public array $issues = [];

    /** How the group will be handled: 'existing', 'create' or 'none'. */
    public string $groupAction = 'none';

    public ?LearningGroup $group = null;

    public ?string $groupLabelToCreate = null;

    public ?string $slug = null;

    /** @var array<int, string> Files in the zip that nothing refers to */
    public array $unusedFiles = [];

    /**
     * Blocks that will not be saved, keyed by "pageIndex:elementIndex".
     *
     * @var array<string, true>
     */
    public array $skippedElements = [];

    public function __construct(
        public readonly ParsedLesson $lesson,
        public readonly string $token,
        public readonly string $stagingDir,
        public readonly string $lessonFile,
        /** @var array<int, string> */
        public readonly array $files,
        public readonly string $mode = self::MODE_CREATE,
        public readonly ?Learning $target = null,
    ) {}

    public function isReplace(): bool
    {
        return $this->mode === self::MODE_REPLACE && $this->target !== null;
    }

    /** @return array<int, ImportIssue> */
    public function errors(): array
    {
        return ImportIssue::onlyErrors($this->issues);
    }

    /** @return array<int, ImportIssue> */
    public function warnings(): array
    {
        return ImportIssue::onlyWarnings($this->issues);
    }

    public function hasErrors(): bool
    {
        return $this->errors() !== [];
    }

    public function canCommit(): bool
    {
        return ! $this->hasErrors();
    }

    public function isSkipped(int $pageIndex, int $elementIndex): bool
    {
        return isset($this->skippedElements[$pageIndex.':'.$elementIndex]);
    }

    public function skip(int $pageIndex, int $elementIndex): void
    {
        $this->skippedElements[$pageIndex.':'.$elementIndex] = true;
    }

    /**
     * How many blocks would actually be saved.
     */
    public function savableElementCount(): int
    {
        $total = 0;

        foreach ($this->lesson->pages as $pageIndex => $page) {
            foreach ($page->elements as $elementIndex => $element) {
                if (! $this->isSkipped($pageIndex, $elementIndex)) {
                    $total++;
                }
            }
        }

        return $total;
    }

    /**
     * One plain sentence describing what pressing Confirm would do.
     */
    public function headline(): string
    {
        if ($this->isReplace()) {
            return 'This will REPLACE the pages and blocks of lesson #'.$this->target->id
                .' "'.$this->target->title.'". The lesson itself is kept, so its web address and anyone\'s progress on it survive.';
        }

        return 'This will CREATE a new lesson "'.($this->lesson->title() ?? 'untitled')
            .'". It will start unpublished, so nothing appears in the app until you publish it yourself.';
    }

    public function absolutePathFor(string $relative): string
    {
        return rtrim($this->stagingDir, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.ltrim($relative, '/');
    }
}
