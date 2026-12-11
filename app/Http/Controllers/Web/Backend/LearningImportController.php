<?php

namespace App\Http\Controllers\Web\Backend;

use App\Http\Controllers\Controller;
use App\Models\Learning;
use App\Models\LearningGroup;
use App\Services\LearningImport\ImportCommitter;
use App\Services\LearningImport\ImportException;
use App\Services\LearningImport\ImportPlan;
use App\Services\LearningImport\ImportStager;
use App\Services\LearningImport\ZipExtractor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Admin-only bulk lesson import: upload one zip per lesson, check it, preview
 * it, and only then write it.
 *
 * Nothing is written to the lessons tables until confirm() runs, and confirm()
 * re-checks the staged import from scratch rather than trusting anything the
 * browser sends back.
 */
class LearningImportController extends Controller
{
    public function __construct(
        private readonly ImportStager $stager,
        private readonly ImportCommitter $committer,
    ) {}

    /**
     * Step 1 - the upload screen.
     */
    public function form()
    {
        $this->stager->pruneOld();

        return view('backend.layouts.learning.import', [
            'maxUploadMb' => $this->maxUploadMb(),
            'maxZipFiles' => ZipExtractor::MAX_FILES,
            'maxZipFileMb' => (int) floor(ZipExtractor::MAX_FILE_BYTES / (1024 * 1024)),
            'maxZipTotalMb' => (int) floor(ZipExtractor::MAX_TOTAL_BYTES / (1024 * 1024)),
            'allowedExtensions' => $this->allowedExtensions(),
        ]);
    }

    /**
     * Step 2 - unpack the zip, check it, show the preview. Writes nothing.
     */
    public function check(Request $request)
    {
        $request->validate([
            'lesson_zip' => ['required', 'file', 'max:'.($this->maxUploadMb() * 1024)],
        ], [
            'lesson_zip.required' => 'Please choose a zip file to import.',
            'lesson_zip.max' => 'That file is larger than the '.$this->maxUploadMb().' MB upload limit.',
        ]);

        $file = $request->file('lesson_zip');

        if (strtolower((string) $file->getClientOriginalExtension()) !== 'zip') {
            return back()->with('error', 'Please upload a .zip file. "'.$file->getClientOriginalName().'" is not one.');
        }

        try {
            $plan = $this->stager->stageAndCheck(
                $file->getRealPath(),
                (string) $file->getClientOriginalName()
            );
        } catch (ImportException $e) {
            return back()->with('error', $e->getMessage());
        }

        return $this->preview($plan);
    }

    /**
     * Step 2b - the admin changed the mode or the group; check it again.
     * Still writes nothing.
     */
    public function review(Request $request)
    {
        try {
            $plan = $this->planFromRequest($request);
        } catch (ImportException $e) {
            return redirect()->route('learning.import.form')->with('error', $e->getMessage());
        }

        return $this->preview($plan);
    }

    /**
     * Step 3 - the admin pressed Confirm. Re-check, then write.
     */
    public function commit(Request $request)
    {
        try {
            $plan = $this->planFromRequest($request);
        } catch (ImportException $e) {
            return redirect()->route('learning.import.form')->with('error', $e->getMessage());
        }

        if ($plan->isReplace() && ! $request->boolean('confirm_replace')) {
            return $this->previewWithError($plan, 'To replace an existing lesson you must tick the confirmation box naming that lesson.');
        }

        if ($plan->hasErrors()) {
            return $this->previewWithError($plan, 'This import still has '.count($plan->errors()).' problem(s), so nothing was written.');
        }

        try {
            $learning = $this->committer->commit($plan);
        } catch (ImportException $e) {
            return $this->previewWithError($plan, $e->getMessage());
        } catch (\Throwable $e) {
            Log::error('Lesson import failed', ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);

            return $this->previewWithError($plan, 'The import failed and nothing was saved. '.$e->getMessage());
        }

        $this->stager->discard($plan->token);

        $verb = $plan->isReplace() ? 'replaced' : 'created';

        return redirect()->route('learning.edit', $learning->id)->with(
            'success',
            'Lesson '.$verb.' from the zip: "'.$learning->title.'" with '
            .$learning->pages()->count().' page(s) and '.$plan->savableElementCount().' block(s). '
            .'It is not published yet - check it over, then publish it from this screen when you are happy.'
        );
    }

    /**
     * Throw the staged import away without writing anything.
     */
    public function cancel(Request $request)
    {
        $token = (string) $request->input('token', '');

        try {
            $this->stager->discard($token);
        } catch (ImportException) {
            // Nothing to throw away; fall through to the upload screen.
        }

        return redirect()->route('learning.import.form')
            ->with('success', 'Import cancelled. Nothing was saved and the uploaded files were deleted.');
    }

    /**
     * Serve one picture out of the staging area so the preview can show it.
     * Admin-only, and refuses any path that is not inside this import.
     */
    public function stagedFile(Request $request, string $token)
    {
        try {
            $full = $this->stager->resolveStagedFile($token, (string) $request->query('path', ''));
        } catch (ImportException $e) {
            abort(404, $e->getMessage());
        }

        $extension = strtolower(pathinfo($full, PATHINFO_EXTENSION));

        if (! in_array($extension, ZipExtractor::IMAGE_EXTENSIONS, true)) {
            abort(404);
        }

        return response()->file($full, [
            'Cache-Control' => 'private, max-age=60',
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; sandbox",
        ]);
    }

    // -----------------------------------------------------------------------
    // Helpers
    // -----------------------------------------------------------------------

    /**
     * @throws ImportException
     */
    private function planFromRequest(Request $request): ImportPlan
    {
        $token = (string) $request->input('token', '');
        $mode = $request->input('mode') === ImportPlan::MODE_REPLACE
            ? ImportPlan::MODE_REPLACE
            : ImportPlan::MODE_CREATE;

        $targetId = $request->input('target_learning_id');
        $targetId = is_numeric($targetId) ? (int) $targetId : null;

        $groupChoice = $request->input('group_choice');
        $groupChoice = is_string($groupChoice) && $groupChoice !== '' ? $groupChoice : null;

        return $this->stager->check($token, $mode, $targetId, $groupChoice);
    }

    private function previewWithError(ImportPlan $plan, string $message)
    {
        session()->flash('error', $message);

        return $this->preview($plan);
    }

    private function preview(ImportPlan $plan)
    {
        $category = $plan->lesson->category();

        return response()->view('backend.layouts.learning.import-preview', [
            'plan' => $plan,
            'groups' => LearningGroup::query()
                ->orderBy('category')
                ->orderBy('label')
                ->get(),
            'suggestedGroups' => LearningGroup::query()
                ->when($category !== null, fn ($q) => $q->where('category', $category))
                ->orderBy('label')
                ->get(),
            'replaceCandidates' => Learning::query()
                ->when($category !== null, fn ($q) => $q->where('category', $category))
                ->orderBy('title')
                ->get(['id', 'title', 'slug', 'category', 'is_published']),
        ]);
    }

    /**
     * The real ceiling is whichever of PHP's two limits is lower.
     */
    private function maxUploadMb(): int
    {
        $upload = $this->iniBytes((string) ini_get('upload_max_filesize'));
        $post = $this->iniBytes((string) ini_get('post_max_size'));
        $limit = min($upload > 0 ? $upload : PHP_INT_MAX, $post > 0 ? $post : PHP_INT_MAX);

        if ($limit === PHP_INT_MAX) {
            return 64;
        }

        // Leave a little headroom for the rest of the form.
        return max(1, (int) floor(($limit * 0.95) / (1024 * 1024)));
    }

    private function iniBytes(string $value): int
    {
        $value = trim($value);

        if ($value === '') {
            return 0;
        }

        $unit = strtolower(substr($value, -1));
        $number = (int) $value;

        return match ($unit) {
            'g' => $number * 1024 * 1024 * 1024,
            'm' => $number * 1024 * 1024,
            'k' => $number * 1024,
            default => $number,
        };
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function allowedExtensions(): array
    {
        return [
            'Lesson file' => ZipExtractor::LESSON_EXTENSIONS,
            'Pictures' => ZipExtractor::IMAGE_EXTENSIONS,
            'Sound' => ZipExtractor::AUDIO_EXTENSIONS,
        ];
    }
}
