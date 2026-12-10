<?php

namespace App\Services\LearningImport;

use Illuminate\Support\Str;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * Looks after the private staging area where uploaded lesson zips are unpacked
 * and examined. Nothing in here is reachable from the web.
 *
 *   storage/app/private/lesson-imports/<token>/manifest.json
 *   storage/app/private/lesson-imports/<token>/source/...
 */
class ImportStager
{
    /** Staged imports older than this are swept away. */
    public const KEEP_HOURS = 24;

    public function __construct(
        private readonly ZipExtractor $extractor,
        private readonly LessonFileParser $parser,
        private readonly ImportValidator $validator,
    ) {}

    /**
     * Unpack a zip into a fresh staging folder, then check it.
     *
     * @throws ImportException
     */
    public function stageAndCheck(
        string $zipPath,
        string $originalName = 'lesson.zip',
        string $mode = ImportPlan::MODE_CREATE,
        ?int $targetLearningId = null,
        ?string $groupChoice = null,
    ): ImportPlan {
        $this->pruneOld();

        $token = (string) Str::uuid();
        $sourceDir = $this->sourceDir($token);

        try {
            $result = $this->extractor->extract($zipPath, $sourceDir);
        } catch (ImportException $e) {
            $this->discard($token);

            throw $e;
        }

        $this->writeManifest($token, [
            'zip_name' => $originalName,
            'lesson_file' => $result['lessonFile'],
            'files' => $result['files'],

            // Problems found while unpacking are recorded here rather than only
            // being shown once. A re-check, or a direct POST to confirm, must
            // see them again - otherwise an error could quietly disappear
            // between the preview and the write.
            'issues' => array_map(
                fn (ImportIssue $issue) => ['severity' => $issue->severity, 'message' => $issue->message],
                $result['issues']
            ),
            'staged_at' => now()->toIso8601String(),
        ]);

        return $this->check($token, $mode, $targetLearningId, $groupChoice);
    }

    /**
     * Re-read and re-check an already staged import. Used when the admin presses
     * Confirm, so the decision is made against a fresh check rather than against
     * anything carried in the browser.
     *
     * @throws ImportException
     */
    public function check(
        string $token,
        string $mode = ImportPlan::MODE_CREATE,
        ?int $targetLearningId = null,
        ?string $groupChoice = null,
    ): ImportPlan {
        $this->assertToken($token);
        $manifest = $this->readManifest($token);
        $sourceDir = $this->sourceDir($token);
        $lessonFile = (string) ($manifest['lesson_file'] ?? '');
        $lessonPath = $sourceDir.DIRECTORY_SEPARATOR.$lessonFile;

        if ($lessonFile === '' || ! is_file($lessonPath)) {
            throw new ImportException('This staged import has expired or been cleaned up. Please upload the zip again.');
        }

        $contents = file_get_contents($lessonPath);

        if ($contents === false) {
            throw new ImportException('The lesson file inside this import could not be read.');
        }

        $parsed = $this->parser->parse($contents);

        /** @var array<int, string> $files */
        $files = array_values(array_filter(
            (array) ($manifest['files'] ?? []),
            fn ($f) => is_string($f) && is_file($sourceDir.DIRECTORY_SEPARATOR.$f)
        ));

        return $this->validator->validate(
            $parsed,
            $token,
            $sourceDir,
            $lessonFile,
            $files,
            $this->issuesFromManifest($manifest),
            $mode,
            $targetLearningId,
            $groupChoice,
        );
    }

    /**
     * Delete one staged import and everything in it.
     */
    public function discard(string $token): void
    {
        $this->assertToken($token);
        $this->deleteTree($this->dirFor($token));
    }

    /**
     * Sweep away staged imports that were never confirmed.
     */
    public function pruneOld(int $hours = self::KEEP_HOURS): void
    {
        $root = $this->root();

        if (! is_dir($root)) {
            return;
        }

        $cutoff = now()->subHours($hours)->getTimestamp();

        foreach ((array) glob($root.DIRECTORY_SEPARATOR.'*', GLOB_ONLYDIR) as $dir) {
            if (! is_string($dir)) {
                continue;
            }

            $stamp = @filemtime($dir);

            if ($stamp !== false && $stamp < $cutoff) {
                $this->deleteTree($dir);
            }
        }
    }

    public function root(): string
    {
        return storage_path('app'.DIRECTORY_SEPARATOR.'private'.DIRECTORY_SEPARATOR.'lesson-imports');
    }

    public function dirFor(string $token): string
    {
        $this->assertToken($token);

        return $this->root().DIRECTORY_SEPARATOR.$token;
    }

    public function sourceDir(string $token): string
    {
        return $this->dirFor($token).DIRECTORY_SEPARATOR.'source';
    }

    /**
     * Resolve a path inside a staged import, refusing anything that points out of it.
     *
     * @throws ImportException
     */
    public function resolveStagedFile(string $token, string $relative): string
    {
        $sourceDir = realpath($this->sourceDir($token));

        if ($sourceDir === false) {
            throw new ImportException('This staged import is no longer available.');
        }

        $relative = ltrim(str_replace('\\', '/', $relative), '/');

        foreach (explode('/', $relative) as $segment) {
            if ($segment === '..') {
                throw new ImportException('That file path is not allowed.');
            }
        }

        $full = realpath($sourceDir.DIRECTORY_SEPARATOR.$relative);

        if ($full === false || ! is_file($full)) {
            throw new ImportException('That file is not part of this import.');
        }

        if (! str_starts_with($full, $sourceDir.DIRECTORY_SEPARATOR)) {
            throw new ImportException('That file path is not allowed.');
        }

        return $full;
    }

    /**
     * @throws ImportException
     */
    public function assertToken(string $token): void
    {
        if (preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $token) !== 1) {
            throw new ImportException('That import reference is not valid.');
        }
    }

    /**
     * Rebuild the unpacking issues recorded in the manifest.
     *
     * @param  array<string, mixed>  $manifest
     * @return array<int, ImportIssue>
     */
    private function issuesFromManifest(array $manifest): array
    {
        $rows = array_filter((array) ($manifest['issues'] ?? []), 'is_array');

        return array_values(array_map(
            fn (array $row) => new ImportIssue(
                ($row['severity'] ?? ImportIssue::ERROR) === ImportIssue::WARNING
                    ? ImportIssue::WARNING
                    : ImportIssue::ERROR,
                (string) ($row['message'] ?? 'A problem was found while unpacking the zip.')
            ),
            $rows
        ));
    }

    /**
     * @param  array<string, mixed>  $manifest
     */
    private function writeManifest(string $token, array $manifest): void
    {
        $dir = $this->dirFor($token);

        if (! is_dir($dir) && ! @mkdir($dir, 0775, true) && ! is_dir($dir)) {
            throw new ImportException('Could not create the staging folder for this import.');
        }

        file_put_contents(
            $dir.DIRECTORY_SEPARATOR.'manifest.json',
            (string) json_encode($manifest, JSON_PRETTY_PRINT)
        );
    }

    /**
     * @return array<string, mixed>
     *
     * @throws ImportException
     */
    private function readManifest(string $token): array
    {
        $path = $this->dirFor($token).DIRECTORY_SEPARATOR.'manifest.json';

        if (! is_file($path)) {
            throw new ImportException('This staged import has expired or been cleaned up. Please upload the zip again.');
        }

        $decoded = json_decode((string) file_get_contents($path), true);

        if (! is_array($decoded)) {
            throw new ImportException('The record of this staged import is damaged. Please upload the zip again.');
        }

        return $decoded;
    }

    private function deleteTree(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }

        $items = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($items as $item) {
            if ($item->isDir()) {
                @rmdir($item->getPathname());
            } else {
                @unlink($item->getPathname());
            }
        }

        @rmdir($dir);
    }
}
