<?php

namespace App\Http\Controllers\Web\Frontend;

use App\Http\Controllers\Controller;
use App\Services\FounderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Web controller for the optional founder review form.
 *
 * Per the product spec: review is OPTIONAL and NOT a condition of receiving
 * the £24.99 checkout link. The checkout link is sent automatically at day 30
 * via the founders:process-trials scheduled command for ALL founders,
 * regardless of form completion.
 */
class FounderReviewController extends Controller
{
    public function __construct(
        private FounderService $founderService
    ) {}

    public function show()
    {
        $user = Auth::user();

        if (! $user->is_founder) {
            return redirect('/')->with('error', 'Only founders can access this page.');
        }

        if ($user->founder_review_completed) {
            return redirect()->route('founder.review.thankyou');
        }

        return view('frontend.founder.review');
    }

    public function submit(Request $request)
    {
        $user = Auth::user();

        if (! $user->is_founder) {
            return redirect('/')->with('error', 'Only founders can access this page.');
        }

        if ($user->founder_review_completed) {
            return redirect()->route('founder.review.thankyou');
        }

        $validated = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'feedback' => 'nullable|string|max:2000',
        ]);

        $this->founderService->submitReview(
            $user,
            (int) $validated['rating'],
            $validated['feedback'] ?? null
        );

        return redirect()->route('founder.review.thankyou');
    }

    public function thankyou()
    {
        $user = Auth::user();

        if (!$user->is_founder) {
            return redirect('/')->with('error', 'Only founders can access this page.');
        }

        return view('frontend.founder.review-thankyou', compact('user'));
    }
}
