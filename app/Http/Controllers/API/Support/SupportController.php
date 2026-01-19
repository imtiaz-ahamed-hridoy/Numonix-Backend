<?php

namespace App\Http\Controllers\API\Support;

use App\Http\Controllers\Controller;
use App\Models\{BugReport, ContactSupport, FeatureSuggestion};
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SupportController extends Controller
{
    use ApiResponse;

    /**
     * POST /support/contact
     */
    public function contact(Request $request)
    {
        $validated = $request->validate([
            'name'    => ['required', 'string', 'max:100'],
            'email'   => ['required', 'email', 'max:255'],
            'message' => ['required', 'string', 'max:2000'],
        ]);

        $support = ContactSupport::create($validated);

        return $this->success(
            'Support request submitted successfully',
            [
                'id'      => $support->id,
                'name'    => $support->name,
                'email'   => $support->email,
                'message' => $support->message,
            ],
            201
        );
    }

    /**
     * POST /support/bug-report
     * screenshot saved in /storage/bug-reports/* and FULL URL stored into bug_reports.screenshot
     */
    public function reportBug(Request $request)
    {
        $validated = $request->validate([
            'title'       => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:3000'],
            'email'       => ['nullable', 'email', 'max:255'],
            'screenshot'  => ['nullable', 'image', 'max:2048'],
        ]);

        $screenshotUrl = null;

        if ($request->hasFile('screenshot')) {
            // Store file in public disk: storage/app/public/bug-reports
            $path = $request->file('screenshot')->store('bug-reports', 'public');

            // Storage::url => /storage/bug-reports/xxx.png
            // config('app.url') => https://domain.com
            $screenshotUrl = rtrim(config('app.url'), '/') . Storage::disk('public')->url($path);
        }

        $bug = BugReport::create([
            'title'       => $validated['title'],
            'description' => $validated['description'],
            'email'       => $validated['email'] ?? null,
            'screenshot'  => $screenshotUrl, // FULL URL saved in DB
        ]);

        return $this->success(
            'Bug report submitted successfully',
            [
                'id'          => $bug->id,
                'title'       => $bug->title,
                'description' => $bug->description,
                'email'       => $bug->email,
                'screenshot'  => $bug->screenshot,
                'created_at'  => optional($bug->created_at)->toDateTimeString(),
            ],
            201
        );
    }

    /**
     * POST /support/feature-suggestion
     */
    public function suggestFeature(Request $request)
    {
        $validated = $request->validate([
            'title'       => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:3000'],
            'improvement' => ['required', 'string', 'max:3000'],
            'email'       => ['nullable', 'email', 'max:255'],
        ]);

        $feature = FeatureSuggestion::create($validated);

        return $this->success(
            'Feature suggestion submitted successfully',
            [
                'id'          => $feature->id,
                'title'       => $feature->title,
                'description' => $feature->description,
                'improvement' => $feature->improvement,
                'email'       => $feature->email,
                'created_at'  => optional($feature->created_at)->toDateTimeString(),
            ],
            201
        );
    }
}
