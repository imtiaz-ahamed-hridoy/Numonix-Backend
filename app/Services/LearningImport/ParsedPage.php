<?php

namespace App\Services\LearningImport;

/**
 * One screen read out of a lesson file, before it is checked or saved.
 */
class ParsedPage
{
    /** @var array<int, ParsedElement> */
    public array $elements = [];

    public function __construct(
        public ?string $title = null,
        public ?string $sectionTitle = null,
        public int $line = 0,
    ) {}

    public function add(ParsedElement $element): void
    {
        $this->elements[] = $element;
    }

    public function isEmpty(): bool
    {
        return $this->elements === [];
    }

    public function label(int $index): string
    {
        return 'Page '.($index + 1).($this->title !== null ? ' "'.$this->title.'"' : '');
    }
}
