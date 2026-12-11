<?php

namespace App\Services\LearningImport;

use App\Models\LearningPageElement;

/**
 * Turns a plain-text lesson file into a ParsedLesson.
 *
 * The format is deliberately simple enough to check by eye:
 *
 *   key: value            <- settings, one per line, until a blank line
 *
 *   == PAGE: Page title   <- starts a new screen
 *   section: Small label  <- optional, directly under the page line
 *
 *   # Heading             <- title
 *   ## Sub heading        <- subtitle
 *   LABEL: Tag            <- section_label
 *   Plain text            <- text (consecutive lines join into one paragraph)
 *   - item                <- bullet_list (consecutive lines group together)
 *   [ ] item              <- checklist  (consecutive lines group together)
 *   INFO: title | body    <- info_box
 *   KEY: title | body     <- key_insight
 *   IMAGE: f | cap | alt  <- image
 *   CLEAR: f | cap | alt  <- transparent_image
 *   AUDIO: f | cap        <- audio
 *   TABLE:                <- table, followed by rows of  a | b | c
 *   JSON <type>:          <- any block type, raw JSON, terminated by END
 *   END
 */
class LessonFileParser
{
    /**
     * Element types whose data the dashboard stores as one pasted JSON string
     * under a dedicated key. Mirrors the map in LearningController.
     */
    public const JSON_DATA_KEYS = [
        'sentence_visual' => 'sentence_json',
        'table' => 'table_json',
        'template_form_table' => 'template_form_table_json',
        'movement_quality_table' => 'movement_quality_table_json',
        'centre_character_table' => 'centre_character_table_json',
        'functional_flow' => 'functional_flow_json',
        'exploring_section' => 'exploring_section_json',
        'centre_identity_card' => 'centre_identity_card_json',
        'form_identity_card' => 'form_identity_card_json',
    ];

    public const KNOWN_SETTINGS = [
        'title', 'subtitle', 'category', 'group', 'read_time',
        'summary', 'status', 'premium', 'thumbnail', 'slug',
    ];

    /** Markers that end a paragraph or a table. */
    private const MARKER_PATTERN = '/^(==\s*PAGE|#|##|LABEL\s*:|INFO\s*:|KEY\s*:|IMAGE\s*:|CLEAR\s*:|AUDIO\s*:|TABLE\s*:|JSON\s+[A-Za-z0-9_]+\s*:|END$|-\s+|\[\s*[xX ]?\s*\])/i';

    public function parse(string $contents): ParsedLesson
    {
        $lesson = new ParsedLesson();

        $contents = $this->stripBom($contents);
        $lines = preg_split('/\r\n|\r|\n/', $contents) ?: [];

        $index = $this->parseHeader($lines, $lesson);
        $this->parseBody($lines, $index, $lesson);

        return $lesson;
    }

    /**
     * Read the "key: value" settings block. Returns the line index where the body starts.
     *
     * @param  array<int, string>  $lines
     */
    private function parseHeader(array $lines, ParsedLesson $lesson): int
    {
        $count = count($lines);

        for ($i = 0; $i < $count; $i++) {
            $line = trim($lines[$i]);

            if ($this->isPageLine($line)) {
                return $i;
            }

            if ($line === '') {
                // A blank line ends the settings block, but leading blank
                // lines before any setting are simply skipped.
                if ($lesson->meta !== []) {
                    return $i + 1;
                }

                continue;
            }

            if (str_starts_with($line, '#')) {
                $lesson->issues[] = ImportIssue::error(
                    'The lesson file starts with content before any settings. The file must begin with its settings '
                    .'(title, category and so on), then a blank line, then the first "== PAGE:" line.',
                    null,
                    $i + 1
                );

                return $i;
            }

            if (preg_match('/^([A-Za-z][A-Za-z0-9_ -]*?)\s*:\s*(.*)$/', $line, $m) === 1) {
                $key = strtolower(str_replace([' ', '-'], '_', trim($m[1])));
                $value = trim($m[2]);

                if (! in_array($key, self::KNOWN_SETTINGS, true)) {
                    $lesson->issues[] = ImportIssue::warning(
                        '"'.trim($m[1]).'" is not a setting this tool understands, so it will be ignored. '
                        .'The settings it reads are: '.implode(', ', self::KNOWN_SETTINGS).'.',
                        null,
                        $i + 1
                    );

                    continue;
                }

                if (array_key_exists($key, $lesson->meta)) {
                    $lesson->issues[] = ImportIssue::warning(
                        'The setting "'.$key.'" appears more than once. The later value is the one that will be used.',
                        null,
                        $i + 1
                    );
                }

                $lesson->meta[$key] = $value;

                continue;
            }

            $lesson->issues[] = ImportIssue::error(
                'This line is in the settings block but is not written as "name: value".',
                null,
                $i + 1
            );
        }

        return $count;
    }

    /**
     * Read pages and blocks.
     *
     * @param  array<int, string>  $lines
     */
    private function parseBody(array $lines, int $start, ParsedLesson $lesson): void
    {
        $count = count($lines);
        $page = null;
        $i = $start;

        while ($i < $count) {
            $raw = $lines[$i];
            $line = trim($raw);

            if ($this->isPageLine($line)) {
                preg_match('/^==\s*PAGE\s*:?\s*(.*?)\s*=*$/i', $line, $m);
                $title = trim($m[1] ?? '');
                $page = new ParsedPage($title === '' ? null : $title, null, $i + 1);
                $lesson->pages[] = $page;
                $i++;

                continue;
            }

            if ($line === '') {
                $i++;

                continue;
            }

            if ($page === null) {
                $lesson->issues[] = ImportIssue::error(
                    'Content appears before the first "== PAGE:" line, so there is no page to put it on.',
                    null,
                    $i + 1
                );
                $i++;

                continue;
            }

            // "section:" only counts directly under the page line, before any content.
            if ($page->isEmpty()
                && $page->sectionTitle === null
                && preg_match('/^section\s*:\s*(.*)$/i', $line, $m) === 1) {
                $value = trim($m[1]);
                $page->sectionTitle = $value === '' ? null : $value;
                $i++;

                continue;
            }

            $i = $this->parseBlock($lines, $i, $page, $lesson);
        }
    }

    /**
     * Read one block starting at $i. Returns the next line index to read.
     *
     * @param  array<int, string>  $lines
     */
    private function parseBlock(array $lines, int $i, ParsedPage $page, ParsedLesson $lesson): int
    {
        $line = trim($lines[$i]);
        $lineNumber = $i + 1;

        // -- JSON escape hatch -------------------------------------------------
        if (preg_match('/^JSON\s+([A-Za-z0-9_]+)\s*:\s*(.*)$/i', $line, $m) === 1) {
            return $this->parseJsonBlock($lines, $i, strtolower($m[1]), trim($m[2]), $page, $lesson);
        }

        // -- Table -------------------------------------------------------------
        if (preg_match('/^TABLE\s*:\s*(.*)$/i', $line, $m) === 1) {
            return $this->parseTableBlock($lines, $i, trim($m[1]), $page, $lesson);
        }

        // -- Headings (## before #) -------------------------------------------
        if (preg_match('/^##\s*(.*)$/', $line, $m) === 1) {
            $this->addTextBlock($page, 'subtitle', trim($m[1]), $lineNumber, $lesson);

            return $i + 1;
        }

        if (preg_match('/^#\s*(.*)$/', $line, $m) === 1) {
            $this->addTextBlock($page, 'title', trim($m[1]), $lineNumber, $lesson);

            return $i + 1;
        }

        if (preg_match('/^LABEL\s*:\s*(.*)$/i', $line, $m) === 1) {
            $this->addTextBlock($page, 'section_label', trim($m[1]), $lineNumber, $lesson);

            return $i + 1;
        }

        // -- Callout boxes: "title | body" ------------------------------------
        foreach (['INFO' => 'info_box', 'KEY' => 'key_insight'] as $marker => $type) {
            if (preg_match('/^'.$marker.'\s*:\s*(.*)$/i', $line, $m) === 1) {
                $parts = array_map('trim', explode('|', $m[1], 2));
                $title = $parts[0] ?? '';
                $body = $parts[1] ?? '';

                if ($title === '' && $body === '') {
                    $lesson->issues[] = ImportIssue::error(
                        $marker.': needs some text after it, written as "'.$marker.': Title | Body".',
                        $page->label(count($lesson->pages) - 1),
                        $lineNumber
                    );

                    return $i + 1;
                }

                if ($body === '') {
                    $lesson->issues[] = ImportIssue::warning(
                        $marker.': has a title but no body text. Write it as "'.$marker.': Title | Body".',
                        $page->label(count($lesson->pages) - 1),
                        $lineNumber
                    );
                }

                $page->add(new ParsedElement($type, ['title' => $title, 'text' => $body], null, null, $lineNumber));

                return $i + 1;
            }
        }

        // -- Media -------------------------------------------------------------
        $mediaMarkers = ['IMAGE' => 'image', 'CLEAR' => 'transparent_image', 'AUDIO' => 'audio'];

        foreach ($mediaMarkers as $marker => $type) {
            if (preg_match('/^'.$marker.'\s*:\s*(.*)$/i', $line, $m) === 1) {
                $parts = array_map('trim', explode('|', $m[1]));
                $file = $parts[0] ?? '';
                $caption = $parts[1] ?? '';
                $alt = $parts[2] ?? '';

                if ($file === '') {
                    $lesson->issues[] = ImportIssue::error(
                        $marker.': needs a file name, written as "'.$marker.': images/picture.png | caption".',
                        $page->label(count($lesson->pages) - 1),
                        $lineNumber
                    );

                    return $i + 1;
                }

                $data = [];

                if ($caption !== '') {
                    $data['caption'] = $caption;
                }

                if ($alt !== '' && $type !== 'audio') {
                    $data['alt'] = $alt;
                }

                $page->add(new ParsedElement(
                    $type,
                    $data,
                    ltrim(str_replace('\\', '/', $file), '/'),
                    $caption === '' ? null : $caption,
                    $lineNumber
                ));

                return $i + 1;
            }
        }

        // -- Bullet list: consecutive "- " lines ------------------------------
        if (preg_match('/^-\s+(.*)$/', $line) === 1) {
            return $this->parseGroupedLines($lines, $i, '/^-\s+(.*)$/', 'bullet_list', $page);
        }

        // -- Checklist: consecutive "[ ]" lines -------------------------------
        if (preg_match('/^\[\s*[xX ]?\s*\]\s*(.*)$/', $line) === 1) {
            return $this->parseGroupedLines($lines, $i, '/^\[\s*[xX ]?\s*\]\s*(.*)$/', 'checklist', $page);
        }

        // -- Anything else is a paragraph -------------------------------------
        $this->warnAboutUnknownMarker($line, $page, $lesson, $lineNumber);

        return $this->parseParagraph($lines, $i, $page);
    }

    /**
     * Collect consecutive lines that match $pattern into a single block.
     *
     * @param  array<int, string>  $lines
     */
    private function parseGroupedLines(array $lines, int $i, string $pattern, string $type, ParsedPage $page): int
    {
        $items = [];
        $lineNumber = $i + 1;
        $count = count($lines);

        while ($i < $count && preg_match($pattern, trim($lines[$i]), $m) === 1) {
            $item = trim($m[1]);

            if ($item !== '') {
                $items[] = $item;
            }

            $i++;
        }

        if ($items !== []) {
            // items_text is exactly what the dashboard's textarea posts, so
            // ElementDataNormalizer turns it into the same stored structure.
            $page->add(new ParsedElement($type, ['items_text' => implode("\n", $items)], null, null, $lineNumber));
        }

        return $i;
    }

    /**
     * Collect consecutive plain lines into one paragraph.
     *
     * @param  array<int, string>  $lines
     */
    private function parseParagraph(array $lines, int $i, ParsedPage $page): int
    {
        $parts = [];
        $lineNumber = $i + 1;
        $count = count($lines);

        while ($i < $count) {
            $line = trim($lines[$i]);

            if ($line === '' || $this->isMarker($line)) {
                break;
            }

            $parts[] = $line;
            $i++;
        }

        if ($parts !== []) {
            $page->add(new ParsedElement('text', ['text' => implode(' ', $parts)], null, null, $lineNumber));
        }

        return $i;
    }

    /**
     * Read "TABLE:" and the pipe-separated rows under it.
     *
     * @param  array<int, string>  $lines
     */
    private function parseTableBlock(array $lines, int $i, string $title, ParsedPage $page, ParsedLesson $lesson): int
    {
        $lineNumber = $i + 1;
        $i++;
        $rows = [];
        $count = count($lines);

        while ($i < $count) {
            $line = trim($lines[$i]);

            if ($line === '' || $this->isMarker($line)) {
                break;
            }

            $cells = array_map('trim', explode('|', $line));

            // A row made only of empty cells adds nothing.
            if (array_filter($cells, fn ($c) => $c !== '') !== []) {
                $rows[] = $cells;
            }

            $i++;
        }

        if ($rows === []) {
            $lesson->issues[] = ImportIssue::error(
                'TABLE: has no rows under it. Put each row on its own line with the cells separated by "|".',
                $page->label(count($lesson->pages) - 1),
                $lineNumber
            );

            return $i;
        }

        $payload = ['rows' => $rows];

        if ($title !== '') {
            $payload['title'] = $title;
        }

        $page->add(new ParsedElement(
            'table',
            ['table_json' => (string) json_encode($payload)],
            null,
            null,
            $lineNumber
        ));

        return $i;
    }

    /**
     * Read a "JSON <type>:" block, ending at a line that is just END.
     *
     * @param  array<int, string>  $lines
     */
    private function parseJsonBlock(array $lines, int $i, string $type, string $firstLine, ParsedPage $page, ParsedLesson $lesson): int
    {
        $lineNumber = $i + 1;
        $pageLabel = $page->label(count($lesson->pages) - 1);
        $count = count($lines);
        $buffer = $firstLine === '' ? [] : [$firstLine];
        $i++;
        $closed = false;

        while ($i < $count) {
            $line = $lines[$i];

            if (strtoupper(trim($line)) === 'END') {
                $closed = true;
                $i++;

                break;
            }

            $buffer[] = $line;
            $i++;
        }

        if (! $closed) {
            $lesson->issues[] = ImportIssue::error(
                'The "JSON '.$type.':" block is never closed. Put a line containing just END after the JSON.',
                $pageLabel,
                $lineNumber
            );

            return $i;
        }

        $raw = trim(implode("\n", $buffer));

        if ($raw === '') {
            $lesson->issues[] = ImportIssue::error(
                'The "JSON '.$type.':" block is empty.',
                $pageLabel,
                $lineNumber
            );

            return $i;
        }

        if (! in_array($type, LearningPageElement::TYPES, true)) {
            $lesson->issues[] = ImportIssue::error(
                '"'.$type.'" is not a block type this app has. Check the spelling against the list of block types.',
                $pageLabel,
                $lineNumber
            );

            return $i;
        }

        $decoded = json_decode($raw, true);

        if (! is_array($decoded)) {
            $lesson->issues[] = ImportIssue::error(
                'The JSON in this "JSON '.$type.':" block could not be read ('.json_last_error_msg().'). '
                .'Copy it again from a lesson that already works.',
                $pageLabel,
                $lineNumber
            );

            return $i;
        }

        $page->add(new ParsedElement(
            $type,
            $this->jsonToDashboardData($type, $raw, $decoded),
            null,
            null,
            $lineNumber,
            $type
        ));

        return $i;
    }

    /**
     * Put pasted JSON into the shape the dashboard's form would have posted,
     * so ElementDataNormalizer stores it identically.
     *
     * @param  array<string, mixed>  $decoded
     * @return array<string, mixed>
     */
    private function jsonToDashboardData(string $type, string $raw, array $decoded): array
    {
        // Types the dashboard round-trips as one JSON string: pass it straight through.
        if (isset(self::JSON_DATA_KEYS[$type])) {
            return [self::JSON_DATA_KEYS[$type] => $raw];
        }

        // The remaining types are built from individual form fields, so map the
        // stored shape back onto those field names.
        if ($type === 'defining_behaviours_card') {
            $data = $decoded;
            $bestFor = is_array($decoded['best_for'] ?? null) ? $decoded['best_for'] : [];
            unset($data['best_for']);

            if (isset($bestFor['label'])) {
                $data['best_for_label'] = (string) $bestFor['label'];
            }

            if (isset($bestFor['text'])) {
                $data['best_for_text'] = (string) $bestFor['text'];
            }

            return $data;
        }

        if (in_array($type, ['bullet_list', 'checklist'], true)) {
            $items = is_array($decoded['items'] ?? null) ? $decoded['items'] : [];
            $lines = array_map(
                fn ($item) => is_array($item) ? (string) ($item['text'] ?? '') : (string) $item,
                $items
            );

            return ['items_text' => implode("\n", array_filter($lines, fn ($l) => trim($l) !== ''))];
        }

        return $decoded;
    }

    private function addTextBlock(ParsedPage $page, string $type, string $text, int $lineNumber, ParsedLesson $lesson): void
    {
        if ($text === '') {
            $lesson->issues[] = ImportIssue::warning(
                'An empty '.str_replace('_', ' ', $type).' was skipped because it had no text.',
                $page->label(count($lesson->pages) - 1),
                $lineNumber
            );

            return;
        }

        $page->add(new ParsedElement($type, ['text' => $text], null, null, $lineNumber));
    }

    /**
     * A line like "NOTE: something" looks like a marker but is not one. Say so,
     * rather than silently turning it into a paragraph.
     */
    private function warnAboutUnknownMarker(string $line, ParsedPage $page, ParsedLesson $lesson, int $lineNumber): void
    {
        if (preg_match('/^([A-Z][A-Z0-9_]{1,20})\s*:/', $line, $m) !== 1) {
            return;
        }

        $lesson->issues[] = ImportIssue::warning(
            '"'.$m[1].':" is not one of the markers this tool knows, so this line will be imported as ordinary '
            .'paragraph text. The markers are: LABEL, INFO, KEY, IMAGE, CLEAR, AUDIO, TABLE and JSON.',
            $page->label(count($lesson->pages) - 1),
            $lineNumber
        );
    }

    private function isMarker(string $line): bool
    {
        return preg_match(self::MARKER_PATTERN, $line) === 1;
    }

    private function isPageLine(string $line): bool
    {
        return preg_match('/^==\s*PAGE\b/i', $line) === 1;
    }

    private function stripBom(string $contents): string
    {
        foreach (["\xEF\xBB\xBF", "\xFE\xFF", "\xFF\xFE"] as $bom) {
            if (str_starts_with($contents, $bom)) {
                return substr($contents, strlen($bom));
            }
        }

        return $contents;
    }
}
