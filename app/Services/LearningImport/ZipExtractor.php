<?php

namespace App\Services\LearningImport;

use ZipArchive;

/**
 * Unpacks a lesson zip into a private staging folder, refusing anything that
 * could escape that folder or exhaust the server.
 *
 * Entries are written one at a time through a stream rather than with
 * ZipArchive::extractTo(), so every destination path is checked by this class
 * before a single byte is written.
 */
class ZipExtractor
{
    /** Hard safety limits. Anything beyond these aborts the whole import. */
    public const MAX_FILES = 300;

    public const MAX_TOTAL_BYTES = 150 * 1024 * 1024;   // 150 MB unpacked

    public const MAX_FILE_BYTES = 25 * 1024 * 1024;     // 25 MB per file

    public const LESSON_EXTENSIONS = ['txt', 'md'];

    // SVG is intentionally excluded: imported media is published on the app's
    // origin, and an uploaded SVG can carry active script content.
    public const IMAGE_EXTENSIONS = ['png', 'jpg', 'jpeg', 'webp', 'gif'];

    public const AUDIO_EXTENSIONS = ['mp3', 'm4a', 'wav', 'ogg'];

    /**
     * Unpack $zipPath into $destination.
     *
     * @return array{files: array<int, string>, lessonFile: string|null, issues: array<int, ImportIssue>}
     *
     * @throws ImportException when the zip is unusable or breaks a hard limit
     */
    public function extract(string $zipPath, string $destination): array
    {
        if (! is_file($zipPath)) {
            throw new ImportException('The uploaded zip file could not be found on the server.');
        }

        $zip = new ZipArchive();
        $opened = $zip->open($zipPath, ZipArchive::RDONLY);

        if ($opened !== true) {
            throw new ImportException('That file is not a readable zip archive (error code '.$opened.'). Please re-create the zip and try again.');
        }

        try {
            $plan = $this->planEntries($zip);

            if (! is_dir($destination) && ! @mkdir($destination, 0775, true) && ! is_dir($destination)) {
                throw new ImportException('Could not create the staging folder for this import.');
            }

            $realDestination = realpath($destination);

            if ($realDestination === false) {
                throw new ImportException('Could not resolve the staging folder for this import.');
            }

            $written = [];
            $actualTotalBytes = 0;

            foreach ($plan['entries'] as $entry) {
                $target = $realDestination.DIRECTORY_SEPARATOR.$entry['name'];
                $targetDir = dirname($target);

                if (! is_dir($targetDir) && ! @mkdir($targetDir, 0775, true) && ! is_dir($targetDir)) {
                    throw new ImportException('Could not create folder "'.dirname($entry['name']).'" inside the staging area.');
                }

                // Belt and braces: the resolved parent folder must still sit
                // inside the staging folder after the filesystem has had its say.
                $realTargetDir = realpath($targetDir);

                if ($realTargetDir === false || ! $this->isInside($realTargetDir, $realDestination)) {
                    throw new ImportException('The zip tried to write outside the staging folder ("'.$entry['name'].'"). Import stopped.');
                }

                $actualTotalBytes += $this->writeEntry(
                    $zip,
                    $entry['index'],
                    $entry['name'],
                    $target,
                    self::MAX_TOTAL_BYTES - $actualTotalBytes,
                );
                $written[] = $entry['name'];
            }

            return [
                'files' => $written,
                'lessonFile' => $plan['lessonFile'],
                'issues' => $plan['issues'],
            ];
        } finally {
            $zip->close();
        }
    }

    /**
     * Inspect every entry and decide what will be written, before writing anything.
     *
     * @return array{entries: array<int, array{index: int, name: string, size: int}>, lessonFile: string|null, issues: array<int, ImportIssue>}
     */
    private function planEntries(ZipArchive $zip): array
    {
        $entries = [];
        $issues = [];
        $lessonCandidates = [];
        $totalBytes = 0;

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $stat = $zip->statIndex($i);

            if ($stat === false) {
                throw new ImportException('The zip contains an entry that could not be read. Please re-create the zip.');
            }

            $name = (string) $stat['name'];

            if ($this->isJunk($name)) {
                continue;
            }

            // Directory entries carry no data; folders are created as needed.
            if (str_ends_with($name, '/') || str_ends_with($name, '\\')) {
                $this->assertSafeName($name);

                continue;
            }

            $this->assertSafeName($name);

            $size = (int) $stat['size'];
            $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));

            if (! $this->isAllowedExtension($extension)) {
                $issues[] = ImportIssue::error(
                    'The zip contains "'.$name.'", which is a kind of file this tool will not accept. '
                    .'Allowed types are: '.$this->allowedExtensionList().'.'
                );

                continue;
            }

            if ($size > self::MAX_FILE_BYTES) {
                throw new ImportException(
                    'The file "'.$name.'" is '.$this->humanBytes($size).', which is over the '
                    .$this->humanBytes(self::MAX_FILE_BYTES).' limit for a single file. Import stopped.'
                );
            }

            $totalBytes += $size;

            if ($totalBytes > self::MAX_TOTAL_BYTES) {
                throw new ImportException(
                    'The contents of this zip unpack to more than '.$this->humanBytes(self::MAX_TOTAL_BYTES)
                    .'. Import stopped before anything was written.'
                );
            }

            $entries[] = ['index' => $i, 'name' => $this->normaliseName($name), 'size' => $size];

            if (count($entries) > self::MAX_FILES) {
                throw new ImportException(
                    'The zip contains more than '.self::MAX_FILES.' files. Import stopped before anything was written.'
                );
            }

            if (in_array($extension, self::LESSON_EXTENSIONS, true)) {
                $lessonCandidates[] = $this->normaliseName($name);
            }
        }

        if ($entries === []) {
            throw new ImportException('That zip appears to be empty.');
        }

        return [
            'entries' => $entries,
            'lessonFile' => $this->chooseLessonFile($lessonCandidates, $issues),
            'issues' => $issues,
        ];
    }

    /**
     * Pick the lesson text file. A single .txt/.md anywhere wins; if there are
     * several, one named lesson.txt / lesson.md at the top level wins.
     *
     * @param  array<int, string>  $candidates
     * @param  array<int, ImportIssue>  $issues
     */
    private function chooseLessonFile(array $candidates, array &$issues): ?string
    {
        if ($candidates === []) {
            throw new ImportException(
                'The zip does not contain a lesson file. Add a plain text file (lesson.txt or lesson.md) describing the lesson.'
            );
        }

        if (count($candidates) === 1) {
            return $candidates[0];
        }

        foreach (['lesson.txt', 'lesson.md'] as $preferred) {
            foreach ($candidates as $candidate) {
                if (strtolower($candidate) === $preferred) {
                    $issues[] = ImportIssue::warning(
                        'The zip contains '.count($candidates).' text files. Using "'.$candidate.'" as the lesson file and ignoring the others.'
                    );

                    return $candidate;
                }
            }
        }

        throw new ImportException(
            'The zip contains more than one text file ('.implode(', ', $candidates).') and none of them is called '
            .'lesson.txt or lesson.md, so it is not clear which one is the lesson. Rename the right one to lesson.txt.'
        );
    }

    /**
     * @throws ImportException
     */
    private function assertSafeName(string $name): void
    {
        if ($name === '') {
            throw new ImportException('The zip contains an entry with no name. Import stopped.');
        }

        if (str_contains($name, "\0")) {
            throw new ImportException('The zip contains an entry with an unsafe name. Import stopped.');
        }

        if (str_starts_with($name, '/') || preg_match('/^[A-Za-z]:/', $name) === 1) {
            throw new ImportException('The zip contains an absolute path ("'.$name.'"). Import stopped.');
        }

        $normalised = $this->normaliseName($name);

        foreach (explode('/', $normalised) as $segment) {
            if ($segment === '..') {
                throw new ImportException('The zip contains a path that tries to climb out of its folder ("'.$name.'"). Import stopped.');
            }
        }
    }

    private function normaliseName(string $name): string
    {
        return ltrim(str_replace('\\', '/', $name), '/');
    }

    private function isInside(string $path, string $parent): bool
    {
        $path = rtrim($path, DIRECTORY_SEPARATOR);
        $parent = rtrim($parent, DIRECTORY_SEPARATOR);

        return $path === $parent || str_starts_with($path, $parent.DIRECTORY_SEPARATOR);
    }

    /**
     * macOS and Windows both pad zips with metadata nobody asked for.
     */
    private function isJunk(string $name): bool
    {
        $normalised = $this->normaliseName($name);
        $base = basename($normalised);

        return str_starts_with($normalised, '__MACOSX/')
            || str_contains($normalised, '/__MACOSX/')
            || $base === '.DS_Store'
            || $base === 'Thumbs.db'
            || str_starts_with($base, '._');
    }

    private function isAllowedExtension(string $extension): bool
    {
        return in_array($extension, array_merge(
            self::LESSON_EXTENSIONS,
            self::IMAGE_EXTENSIONS,
            self::AUDIO_EXTENSIONS
        ), true);
    }

    private function allowedExtensionList(): string
    {
        return implode(', ', array_merge(self::LESSON_EXTENSIONS, self::IMAGE_EXTENSIONS, self::AUDIO_EXTENSIONS));
    }

    /**
     * @throws ImportException
     */
    private function writeEntry(ZipArchive $zip, int $index, string $originalName, string $target, int $remainingTotalBytes): int
    {
        $in = $zip->getStreamIndex($index);

        if ($in === false) {
            throw new ImportException('Could not read "'.$originalName.'" out of the zip. Import stopped.');
        }

        $out = @fopen($target, 'wb');

        if ($out === false) {
            fclose($in);

            throw new ImportException('Could not write "'.$originalName.'" into the staging folder. Import stopped.');
        }

        $copied = 0;

        try {
            while (! feof($in)) {
                $chunk = fread($in, 262144);

                if ($chunk === false) {
                    throw new ImportException('Reading "'.$originalName.'" from the zip failed part-way through. Import stopped.');
                }

                $copied += strlen($chunk);

                // Guard against a zip that under-reports its own entry sizes.
                if ($copied > self::MAX_FILE_BYTES || $copied > $remainingTotalBytes) {
                    throw new ImportException(
                        $copied > self::MAX_FILE_BYTES
                            ? 'The file "'.$originalName.'" is larger than the per-file limit. Import stopped.'
                            : 'The zip contents exceed the '.$this->humanBytes(self::MAX_TOTAL_BYTES).' unpacked limit. Import stopped.'
                    );
                }

                if ($chunk !== '' && fwrite($out, $chunk) === false) {
                    throw new ImportException('Could not finish writing "'.$originalName.'". Import stopped.');
                }
            }
        } finally {
            fclose($in);
            fclose($out);
        }

        return $copied;
    }

    private function humanBytes(int $bytes): string
    {
        if ($bytes >= 1024 * 1024) {
            return round($bytes / (1024 * 1024), 1).' MB';
        }

        return max(1, (int) round($bytes / 1024)).' KB';
    }
}
