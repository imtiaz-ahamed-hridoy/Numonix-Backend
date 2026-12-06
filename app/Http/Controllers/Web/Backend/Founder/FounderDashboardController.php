<?php

namespace App\Http\Controllers\Web\Backend\Founder;

use App\Http\Controllers\Controller;
use App\Models\FounderReviewSubmission;
use App\Models\User;
use App\Services\FounderService;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Admin Founder Programme Dashboard Controller.
 *
 * Displays:
 * - Visual Tally CSV Founder importer & single-invite actions (no CLI required)
 * - Total founder count, active/expired trial counts, conversion rate (£25/mo)
 * - Individual Founding Member feedback responses & aggregated analytics
 * - CSV exports for both Founders and Founding Member Feedback responses
 */
class FounderDashboardController extends Controller
{
    public function __construct(
        private FounderService $founderService,
    ) {}

    public function index(Request $request)
    {
        $stats = $this->getFounderStats();
        $founders = $this->getPaginatedFounders($request);
        $feedbackSummary = $this->getFeedbackSummary();
        $feedbackSubmissions = FounderReviewSubmission::with('user:id,name,email')
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'feedback_page');

        return view('backend.founder.index', compact(
            'stats',
            'founders',
            'feedbackSummary',
            'feedbackSubmissions'
        ));
    }

    /**
     * Visual Tally CSV Founder import from the Admin Dashboard (no SSH required).
     */
    public function importCsv(Request $request)
    {
        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt|max:5120',
        ]);

        $path = $request->file('csv_file')->getRealPath();
        $result = $this->founderService->importFromCsvPath($path);

        if (! empty($result['error_message'])) {
            return redirect()->route('founders.index')
                ->with('t-error', $result['error_message']);
        }

        $msg = "Import complete — Invited: {$result['imported']}, Skipped (already Founder): {$result['skipped']}, Invalid/Errors: {$result['errors']}.";
        if (! empty($result['email_failed'])) {
            $msg .= " ({$result['email_failed']} invitation email(s) failed to deliver; check mail logs.)";
        }

        return redirect()->route('founders.index')->with('t-success', $msg);
    }

    /**
     * Invite a single Founder manually from the Admin Dashboard.
     */
    public function invite(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email|max:120',
            'name'  => 'nullable|string|max:100',
        ]);

        $result = $this->founderService->inviteFounder($validated['email'], $validated['name'] ?? null);

        if ($result['status'] === 'skipped') {
            return redirect()->route('founders.index')
                ->with('t-error', "{$validated['email']} is already registered as a Founder.");
        }

        if ($result['status'] === 'error') {
            return redirect()->route('founders.index')
                ->with('t-error', "Could not invite {$validated['email']}. Please verify details and try again.");
        }

        return redirect()->route('founders.index')
            ->with('t-success', "Founder invitation sent to {$validated['email']} (30-day trial starts when they click their link).");
    }

    /**
     * Resend welcome activation email for an unactivated Founder.
     */
    public function resendInvite(User $user)
    {
        if (! $user->is_founder || $user->activated_at !== null) {
            return redirect()->route('founders.index')
                ->with('t-error', 'Cannot resend activation: user is either not a Founder or has already activated their trial.');
        }

        $sent = $this->founderService->resendInvitation($user);

        return redirect()->route('founders.index')->with(
            $sent ? 't-success' : 't-error',
            $sent
                ? "Founder activation email resent to {$user->email}."
                : "Failed sending activation email to {$user->email}; check mail configuration."
        );
    }

    /**
     * Export Founders overview list as CSV.
     */
    public function export()
    {
        $founders = User::where('is_founder', true)
            ->orderBy('created_at', 'desc')
            ->get([
                'id', 'name', 'email', 'founder_trial_ends_at',
                'founder_offer_expires_at', 'founder_review_completed',
                'founder_converted_at', 'founder_rate_revoked_at',
                'subscription_tier', 'founder_day25_sent_at',
                'founder_day30_sent_at', 'created_at',
            ]);

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="founders-export-' . now()->format('Y-m-d') . '.csv"',
        ];

        $callback = function () use ($founders) {
            $file = fopen('php://output', 'w');
            fwrite($file, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel
            fputcsv($file, [
                'ID', 'Name', 'Email', 'Trial Ends At', 'Offer Expires At',
                'Review Completed', 'Converted At', 'Rate Revoked At',
                'Tier', 'Day 25 Sent', 'Day 30 Sent', 'Registered At',
            ]);

            foreach ($founders as $founder) {
                fputcsv($file, [
                    $founder->id,
                    $this->csvSafe($founder->name),
                    $this->csvSafe($founder->email),
                    $founder->founder_trial_ends_at?->toDateTimeString(),
                    $founder->founder_offer_expires_at?->toDateTimeString(),
                    $founder->founder_review_completed ? 'Yes' : 'No',
                    $founder->founder_converted_at?->toDateTimeString(),
                    $founder->founder_rate_revoked_at?->toDateTimeString(),
                    $founder->subscription_tier,
                    $founder->founder_day25_sent_at?->toDateTimeString(),
                    $founder->founder_day30_sent_at?->toDateTimeString(),
                    $founder->created_at?->toDateTimeString(),
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Export all 6-section Founding Member feedback responses as CSV.
     */
    public function exportFeedback()
    {
        $submissions = FounderReviewSubmission::with('user:id,name,email')
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->get();

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="founder-feedback-export-' . now()->format('Y-m-d') . '.csv"',
        ];

        $callback = function () use ($submissions) {
            $file = fopen('php://output', 'w');
            fwrite($file, "\xEF\xBB\xBF");
            fputcsv($file, [
                'Submission ID', 'User ID', 'Name', 'Email', 'Submitted At',
                'Testimonial Consent', 'Role', 'Experience', 'Prior Theory',
                'Overall (1-5)', 'Clarity (1-5)', 'Click Moment', 'Click Detail',
                'Comparison vs Traditional', 'What FNH Taught',
                'Usage Frequency', 'Modules Used', 'Applied FNH', 'Listening Change (1-5)',
                'Quiz Usefulness (1-5)', 'Case Study Usefulness (1-5)',
                'Most Valuable Part', 'Difficult/Unclear Areas',
                'Navigation Ease (1-5)', 'Technical Issues', 'Bug Details',
                'Value Rating (1-5)', 'Recommend NPS (0-10)', 'Disappointment If Gone',
                'Continue at £25/mo', 'Main Decision Factor', 'Suggested Improvement',
            ]);

            foreach ($submissions as $sub) {
                fputcsv($file, [
                    $sub->id,
                    $sub->user_id,
                    $this->csvSafe($sub->user?->name),
                    $this->csvSafe($sub->user?->email),
                    $sub->submitted_at?->toDateTimeString() ?? $sub->created_at?->toDateTimeString(),
                    $sub->consent ?? 'no',
                    $sub->role,
                    $sub->experience,
                    $sub->theory,
                    $sub->overall ?? $sub->rating,
                    $sub->clarity,
                    $sub->click,
                    $this->csvSafe($sub->click_detail),
                    $sub->comparison,
                    $this->csvSafe($sub->learning),
                    $sub->usage,
                    implode('; ', $sub->modules ?? []),
                    $sub->application,
                    $sub->listening,
                    $sub->quiz_use,
                    $sub->case_use,
                    $this->csvSafe($sub->most_valuable),
                    $this->csvSafe($sub->difficulty),
                    $sub->navigation,
                    $sub->bugs,
                    $this->csvSafe($sub->bug_details),
                    $sub->value,
                    $sub->recommend,
                    $sub->disappointment,
                    $sub->subscription_intent,
                    $sub->decision,
                    $this->csvSafe($sub->improvement ?? $sub->feedback),
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Neutralize leading spreadsheet formula triggers (=, +, -, @, tab, CR)
     * so exported text fields cannot execute formulas in Excel/Sheets.
     */
    private function csvSafe(?string $value): string
    {
        $str = (string) ($value ?? '');
        if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $str;
        }

        return $str;
    }

    private function getFounderStats(): array
    {
        $totalFounders = User::where('is_founder', true)->count();
        $now = Carbon::now();

        $activeTrials = User::where('is_founder', true)
            ->whereNull('founder_converted_at')
            ->where('founder_trial_ends_at', '>', $now)->count();

        $expiredTrials = User::where('is_founder', true)
            ->whereNull('founder_converted_at')
            ->where('founder_trial_ends_at', '<=', $now)->count();

        $converted = User::where('is_founder', true)
            ->whereNotNull('founder_converted_at')->count();

        $reviewsCompleted = User::where('is_founder', true)
            ->where('founder_review_completed', true)->count();

        $conversionRate = $totalFounders > 0
            ? round(($converted / $totalFounders) * 100, 1) : 0;

        $reviewCompletionRate = $totalFounders > 0
            ? round(($reviewsCompleted / $totalFounders) * 100, 1) : 0;

        return compact(
            'totalFounders',
            'activeTrials',
            'expiredTrials',
            'converted',
            'reviewsCompleted',
            'conversionRate',
            'reviewCompletionRate'
        );
    }

    /**
     * Aggregate summary statistics across all submitted feedback records.
     */
    private function getFeedbackSummary(): array
    {
        $all = FounderReviewSubmission::all();
        $total = $all->count();

        $overallScores = $all
            ->map(fn ($s) => is_numeric($s->overall) ? (int) $s->overall : $s->rating)
            ->filter(fn ($v) => $v !== null);

        $clarityScores = $all
            ->pluck('clarity')
            ->filter(fn ($v) => is_numeric($v))
            ->map(fn ($v) => (int) $v);

        $npsScores = $all->pluck('recommend')->filter(fn ($v) => $v !== null)->map(fn ($v) => (int) $v);
        $npsTotal = $npsScores->count();
        $promoters = $npsScores->filter(fn ($v) => $v >= 9)->count();
        $passives = $npsScores->filter(fn ($v) => $v >= 7 && $v <= 8)->count();
        $detractors = $npsScores->filter(fn ($v) => $v <= 6)->count();
        $npsScore = $npsTotal > 0 ? round((($promoters - $detractors) / $npsTotal) * 100, 1) : null;

        return [
            'total'              => $total,
            'avg_overall'        => $overallScores->count() > 0 ? round($overallScores->avg(), 2) : null,
            'avg_clarity'        => $clarityScores->count() > 0 ? round($clarityScores->avg(), 2) : null,
            'nps_score'          => $npsScore,
            'promoters'          => $promoters,
            'passives'           => $passives,
            'detractors'         => $detractors,
            'consent_named'      => $all->where('consent', 'named')->count(),
            'consent_anonymous'  => $all->where('consent', 'anonymous')->count(),
            'consent_no'         => $all->where('consent', 'no')->count(),
            'intent_likely'      => $all->whereIn('subscription_intent', ['already', 'very_likely', 'somewhat_likely'])->count(),
        ];
    }

    private function getPaginatedFounders(Request $request)
    {
        $query = User::where('is_founder', true)->orderBy('created_at', 'desc');

        $status = $request->query('status');
        if ($status === 'active') {
            $query->where('founder_trial_ends_at', '>', Carbon::now())->whereNull('founder_converted_at');
        } elseif ($status === 'expired') {
            $query->where('founder_trial_ends_at', '<=', Carbon::now())->whereNull('founder_converted_at');
        } elseif ($status === 'converted') {
            $query->whereNotNull('founder_converted_at');
        }

        return $query->paginate(25);
    }
}
