<?php

namespace App\Services\LearningImport;

use App\Models\LearningPageElement;

/**
 * One content block read out of a lesson file, before it is checked or saved.
 *
 * $data is deliberately held in the same shape the admin dashboard's form
 * posts (e.g. 'items_text', 'table_json'), so the committer can hand it to
 * ElementDataNormalizer and get a result identical to a hand-built lesson.
 */
class ParsedElement
{
    /**
     * @param  string  $type   One of LearningPageElement::TYPES
     * @param  array<string, mixed>  $data  Dashboard-form-shaped data
     * @param  string|null  $file  Path of a media file inside the zip, for image/transparent_image/audio
     * @param  string|null  $caption  Caption, kept separately for the preview screen
     * @param  int  $line  1-based line in the lesson file where this block started
     * @param  string|null  $jsonType  Set when the block came from a "JSON <type>:" block
     */
    public function __construct(
        public readonly string $type,
        public array $data = [],
        public readonly ?string $file = null,
        public readonly ?string $caption = null,
        public readonly int $line = 0,
        public readonly ?string $jsonType = null,
    ) {}

    public function isFileType(): bool
    {
        return in_array($this->type, LearningPageElement::FILE_TYPES, true);
    }

    /**
     * A short description of what this block holds, for the preview screen.
     */
    public function summary(): string
    {
        if ($this->isFileType()) {
            return (string) $this->file;
        }

        if ($this->type === 'table') {
            return $this->describeTable();
        }

        if ($this->type === 'sentence_visual') {
            return $this->describeSentenceVisual();
        }

        $title = isset($this->data['title']) && is_string($this->data['title']) ? trim($this->data['title']) : '';
        $text = isset($this->data['text']) && is_string($this->data['text']) ? trim($this->data['text']) : '';

        if ($title !== '' && $text !== '') {
            return $title.' — '.$text;
        }

        if ($text !== '') {
            return $text;
        }

        if ($title !== '') {
            return $title;
        }

        if (isset($this->data['items_text']) && is_string($this->data['items_text'])) {
            $items = preg_split('/\r\n|\r|\n/', $this->data['items_text']) ?: [];

            return implode(' • ', array_map('trim', $items));
        }

        foreach ($this->data as $key => $value) {
            if (str_ends_with((string) $key, '_json') && is_string($value)) {
                return 'pasted JSON ('.strlen($value).' characters)';
            }
        }

        return '';
    }

    /**
     * Describe a table as "rows x columns" plus its first row.
     */
    private function describeTable(): string
    {
        $decoded = json_decode((string) ($this->data['table_json'] ?? ''), true);

        if (! is_array($decoded) || ! is_array($decoded['rows'] ?? null) || $decoded['rows'] === []) {
            return '(no rows)';
        }

        $rows = $decoded['rows'];
        $first = is_array($rows[0]) ? $rows[0] : [];
        $prefix = isset($decoded['title']) && $decoded['title'] !== '' ? '"'.$decoded['title'].'" · ' : '';

        return $prefix.count($rows).' row(s) x '.count($first).' column(s): '.implode(' | ', array_map('strval', $first));
    }

    /**
     * Describe a sentence visual by its size rather than by its JSON.
     */
    private function describeSentenceVisual(): string
    {
        $decoded = json_decode((string) ($this->data['sentence_json'] ?? ''), true);

        if (! is_array($decoded)) {
            return '(unreadable JSON)';
        }

        $beats = is_array($decoded['beats'] ?? null) ? count($decoded['beats']) : 0;
        $rows = is_array($decoded['rows'] ?? null) ? count($decoded['rows']) : 0;
        $label = isset($decoded['label']) && is_string($decoded['label']) ? $decoded['label'].' · ' : '';

        return $label.$beats.' beat(s), '.$rows.' row(s)';
    }
}
