<?php

namespace App\Services\LearningImport;

use Illuminate\Support\Str;

/**
 * A whole lesson read out of a lesson file, before it is checked or saved.
 */
class ParsedLesson
{
    /** @var array<string, string> Header settings, keys lower-cased */
    public array $meta = [];

    /** @var array<int, ParsedPage> */
    public array $pages = [];

    /** @var array<int, ImportIssue> Problems found while reading the file itself */
    public array $issues = [];

    public function meta(string $key, ?string $default = null): ?string
    {
        $value = $this->meta[$key] ?? null;

        if ($value === null || trim($value) === '') {
            return $default;
        }

        return trim($value);
    }

    public function title(): ?string
    {
        return $this->meta('title');
    }

    public function category(): ?string
    {
        $category = $this->meta('category');

        return $category === null ? null : strtolower(str_replace([' ', '-'], '_', $category));
    }

    public function status(): string
    {
        $status = $this->meta('status', 'active');

        return strtolower(str_replace([' ', '-'], '_', (string) $status));
    }

    /**
     * The slug this lesson would get: an explicit "slug:" setting if given,
     * otherwise one built from the title, exactly as the dashboard does.
     */
    public function slug(): ?string
    {
        $explicit = $this->meta('slug');

        if ($explicit !== null) {
            return Str::slug($explicit);
        }

        $title = $this->title();

        return $title === null ? null : Str::slug($title);
    }

    /**
     * "premium: yes" -> true, "premium: no" -> false, absent -> null
     * (null means "use the category rule", matching the dashboard's default).
     */
    public function premium(): ?bool
    {
        $value = $this->meta('premium');

        if ($value === null) {
            return null;
        }

        return in_array(strtolower($value), ['yes', 'true', '1', 'y'], true);
    }

    public function groupLabel(): ?string
    {
        return $this->meta('group');
    }

    public function thumbnail(): ?string
    {
        return $this->meta('thumbnail');
    }

    public function elementCount(): int
    {
        return array_sum(array_map(fn (ParsedPage $p) => count($p->elements), $this->pages));
    }

    /**
     * Every file inside the zip that this lesson file points at.
     *
     * @return array<int, string>
     */
    public function referencedFiles(): array
    {
        $files = [];

        if ($this->thumbnail() !== null) {
            $files[] = $this->thumbnail();
        }

        foreach ($this->pages as $page) {
            foreach ($page->elements as $element) {
                if ($element->file !== null && $element->file !== '') {
                    $files[] = $element->file;
                }
            }
        }

        return array_values(array_unique($files));
    }
}
