<?php

namespace App\Services\LearningImport;

use App\Models\Learning;
use App\Models\LearningGroup;
use App\Models\LearningPage;
use App\Models\LearningPageElement;
use App\Traits\ElementDataNormalizer;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Writes a checked import into the database.
 *
 * Everything happens inside one transaction. Media files are copied into the
 * same folders the admin dashboard uses, through the same trait, so an imported
 * lesson is stored in a shape identical to a hand-built one. If anything fails,
 * the database is rolled back and every file this import copied is removed.
 *
 * This class never publishes a lesson and never sends a notification.
 */
class ImportCommitter
{
    use ElementDataNormalizer;

    /**
     * Element types the dashboard stores as one pasted JSON string.
     * Mirrors the map in LearningController::normalizeElementDataForSave().
     */
    private const JSON_KEY_MAP = LessonFileParser::JSON_DATA_KEYS;

    /** @var array<int, string> URLs of files copied during this commit, for clean-up on failure */
    private array $copiedFiles = [];

    /**
     * @throws ImportException if the plan still has errors, or the write fails
     */
    public function commit(ImportPlan $plan): Learning
    {
        if ($plan->hasErrors()) {
            throw new ImportException('This import still has problems that must be fixed first, so nothing was written.');
        }

        $this->copiedFiles = [];

        try {
            return DB::transaction(function () use ($plan) {
                $learning = $plan->isReplace()
                    ? $this->updateExistingLesson($plan)
                    : $this->createLesson($plan);

                $this->writePages($plan, $learning);

                return $learning;
            });
        } catch (Throwable $e) {
            $this->removeCopiedFiles();

            if ($e instanceof ImportException) {
                throw $e;
            }

            throw new ImportException('The import failed and nothing was saved: '.$e->getMessage(), 0, $e);
        }
    }

    // -----------------------------------------------------------------------
    // The lesson row
    // -----------------------------------------------------------------------

    private function createLesson(ImportPlan $plan): Learning
    {
        $lesson = $plan->lesson;
        $slug = (string) $plan->slug;

        // Last line of defence against a second import claiming the same web
        // address between the check and the confirm.
        if (Learning::where('slug', $slug)->exists()) {
            throw new ImportException(
                'A lesson with the web address "'.$slug.'" was created while you were reviewing this import. '
                .'Nothing was written. Re-check the zip to see the clash.'
            );
        }

        $data = [
            'category' => (string) $lesson->category(),
            'title' => (string) $lesson->title(),
            'subtitle' => $lesson->meta('subtitle'),
            'slug' => $slug,
            'read_time' => $lesson->meta('read_time'),
            'summary' => $lesson->meta('summary'),
            'status' => $lesson->status(),
            'group_id' => $this->resolveGroupId($plan),

            // Imported lessons always start hidden. Publishing is a separate,
            // deliberate action on the normal edit screen - which is also what
            // stops the "New Lesson Available!" notification being sent to
            // every user by an import.
            'is_published' => false,

            // null means "use the category rule", matching the dashboard's default.
            'is_premium' => $lesson->premium(),
            'is_guest_accessible' => null,
        ];

        $thumbnail = $lesson->thumbnail();

        if ($thumbnail !== null) {
            $data['thumbnail_image_url'] = $this->copyFile($plan, $thumbnail, 'learnings/thumbnails');
        }

        return Learning::create($data);
    }

    /**
     * A replace keeps the lesson row itself - same id, same web address, same
     * group, same published state - so progress records and the attached quiz
     * all survive. Only the written content is refreshed.
     */
    private function updateExistingLesson(ImportPlan $plan): Learning
    {
        $lesson = $plan->lesson;
        $learning = $plan->target;

        $data = [
            'title' => (string) $lesson->title(),
            'subtitle' => $lesson->meta('subtitle'),
            'read_time' => $lesson->meta('read_time'),
            'summary' => $lesson->meta('summary'),
        ];

        $thumbnail = $lesson->thumbnail();

        if ($thumbnail !== null) {
            // The old cover file is deliberately left on disk: an unused file is
            // harmless, a deleted one is not recoverable.
            $data['thumbnail_image_url'] = $this->copyFile($plan, $thumbnail, 'learnings/thumbnails');
        }

        $learning->update($data);

        // Remove the old screens. The database cascades this to their blocks.
        // Their image files are left alone on purpose.
        foreach ($learning->pages()->get() as $page) {
            $page->delete();
        }

        return $learning->refresh();
    }

    private function resolveGroupId(ImportPlan $plan): ?int
    {
        if ($plan->groupAction === 'create' && $plan->groupLabelToCreate !== null) {
            $group = LearningGroup::create([
                'category' => (string) $plan->lesson->category(),
                'label' => $plan->groupLabelToCreate,
                'description' => null,
                'color' => null,
                'is_premium' => false,
            ]);

            return $group->id;
        }

        if ($plan->groupAction === 'existing' && $plan->group !== null) {
            return $plan->group->id;
        }

        return null;
    }

    // -----------------------------------------------------------------------
    // Pages and blocks
    // -----------------------------------------------------------------------

    private function writePages(ImportPlan $plan, Learning $learning): void
    {
        $pageNumber = 1;

        foreach ($plan->lesson->pages as $pageIndex => $parsedPage) {
            $page = LearningPage::create([
                'learning_id' => $learning->id,
                'page_number' => $pageNumber++,
                'title' => $parsedPage->title,
                'section_title' => $parsedPage->sectionTitle,
            ]);

            $position = 1;

            foreach ($parsedPage->elements as $elementIndex => $element) {
                if ($plan->isSkipped($pageIndex, $elementIndex)) {
                    continue;
                }

                LearningPageElement::create([
                    'learning_page_id' => $page->id,
                    'position' => $position++,
                    'type' => $element->type,
                    'data' => $this->normalizeForSave($element->type, $element->data),
                    'file_url' => $this->elementFileUrl($plan, $element),
                ]);
            }
        }
    }

    private function elementFileUrl(ImportPlan $plan, ParsedElement $element): ?string
    {
        if (! $element->isFileType() || $element->file === null) {
            return null;
        }

        $folder = $element->type === 'audio'
            ? 'learnings/elements/audio'
            : 'learnings/elements/images';

        return $this->copyFile($plan, $element->file, $folder);
    }

    /**
     * Normalise a block's data exactly as the dashboard does on save.
     *
     * This mirrors LearningController::normalizeElementDataForSave() rather than
     * calling it, so that building the import could not change the behaviour of
     * the existing, working editor. Both routes end up in the same
     * ElementDataNormalizer trait.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalizeForSave(string $type, array $data): array
    {
        if (isset(self::JSON_KEY_MAP[$type])) {
            $jsonKey = self::JSON_KEY_MAP[$type];
            $jsonVal = $data[$jsonKey] ?? null;
            $decoded = is_string($jsonVal) && trim($jsonVal) !== '' ? json_decode($jsonVal, true) : null;

            if (! is_array($decoded)) {
                return [];
            }

            if ($type === 'sentence_visual') {
                $decoded['type'] = 'sentence_visual';

                return $this->removeSentenceVisualBeatStrong($decoded);
            }

            return $decoded;
        }

        return $this->normalizeElementData($type, $data);
    }

    /**
     * Same clean-up the dashboard performs on sentence visuals before saving.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function removeSentenceVisualBeatStrong(array $data): array
    {
        if (! isset($data['beats']) || ! is_array($data['beats'])) {
            return $data;
        }

        $data['beats'] = array_map(function ($beat) {
            if (is_array($beat)) {
                unset($beat['strong']);
            }

            return $beat;
        }, $data['beats']);

        return $data;
    }

    // -----------------------------------------------------------------------
    // Files
    // -----------------------------------------------------------------------

    /**
     * Copy one staged file into the live media folder, the same way the
     * dashboard stores an upload, and remember it in case we have to undo.
     */
    private function copyFile(ImportPlan $plan, string $relative, string $folder): string
    {
        $path = $plan->absolutePathFor($relative);

        if (! is_file($path)) {
            throw new ImportException('The file "'.$relative.'" went missing from the staging folder before it could be saved.');
        }

        $upload = new UploadedFile($path, basename($relative), null, null, true);
        $url = $this->storePublicFile($upload, $folder);

        $this->copiedFiles[] = $url;

        return $url;
    }

    private function removeCopiedFiles(): void
    {
        foreach ($this->copiedFiles as $url) {
            $this->deletePublicFile($url);
        }

        $this->copiedFiles = [];
    }

    /**
     * @return array<int, string>
     */
    public function copiedFiles(): array
    {
        return $this->copiedFiles;
    }
}
