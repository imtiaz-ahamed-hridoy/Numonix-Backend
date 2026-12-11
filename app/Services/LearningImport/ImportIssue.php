<?php

namespace App\Services\LearningImport;

/**
 * One problem found while checking a lesson import.
 *
 * Errors block the import. Warnings are shown but do not block, so the admin
 * can decide whether they matter.
 */
class ImportIssue
{
    public const ERROR = 'error';

    public const WARNING = 'warning';

    /**
     * @param  string  $severity  self::ERROR or self::WARNING
     * @param  string  $message   Plain-English description of the problem
     * @param  string|null  $where  Human-readable location, e.g. "Page 2, block 3"
     * @param  int|null  $line    1-based line number in the lesson file, when known
     */
    public function __construct(
        public readonly string $severity,
        public readonly string $message,
        public readonly ?string $where = null,
        public readonly ?int $line = null,
    ) {}

    public static function error(string $message, ?string $where = null, ?int $line = null): self
    {
        return new self(self::ERROR, $message, $where, $line);
    }

    public static function warning(string $message, ?string $where = null, ?int $line = null): self
    {
        return new self(self::WARNING, $message, $where, $line);
    }

    public function isError(): bool
    {
        return $this->severity === self::ERROR;
    }

    public function isWarning(): bool
    {
        return $this->severity === self::WARNING;
    }

    /**
     * A single readable line, for the command line and for logs.
     */
    public function describe(): string
    {
        $parts = [];

        if ($this->where !== null) {
            $parts[] = $this->where;
        }

        if ($this->line !== null) {
            $parts[] = 'line '.$this->line;
        }

        $prefix = $parts === [] ? '' : '['.implode(', ', $parts).'] ';

        return $prefix.$this->message;
    }

    /**
     * @param  array<int, ImportIssue>  $issues
     * @return array<int, ImportIssue>
     */
    public static function onlyErrors(array $issues): array
    {
        return array_values(array_filter($issues, fn (self $i) => $i->isError()));
    }

    /**
     * @param  array<int, ImportIssue>  $issues
     * @return array<int, ImportIssue>
     */
    public static function onlyWarnings(array $issues): array
    {
        return array_values(array_filter($issues, fn (self $i) => $i->isWarning()));
    }
}
