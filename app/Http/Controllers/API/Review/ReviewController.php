<?php

namespace App\Http\Controllers\API\Review;

use App\Models\Review;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Traits\ApiResponse;

class ReviewController extends Controller
{
    use ApiResponse;

    /**
     * GET /api/reviews
     * Fetch latest 5 active reviews
     */
    public function index()
    {
        $reviews = Review::query()
            ->with('user:id,name')
            ->where('status', 'Active')
            ->latest()
            ->take(5)
            ->get();

        return $this->ok(
            $reviews->isNotEmpty() ? 'Reviews found' : 'No data found',
            $reviews
        );
    }

    /**
     * POST /api/reviews
     * CREATE review
     * Body: user_id, ratings
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'ratings' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        $review = Review::create([
            'user_id' => $validated['user_id'],
            'ratings' => $validated['ratings'],
            'comment' => $validated['comment'] ?? null,
            'status'  => 'Active',
        ]);

        // Send notification
        $review->user->notify(new \App\Notifications\AppNotification(
            'Review Submitted!',
            "Thank you for your {$review->ratings}-star review!",
            ['review_id' => $review->id, 'ratings' => $review->ratings],
            'review_created'
        ));

        return $this->success(
            'Review created successfully',
            $review->load('user:id,name')
        );
    }

    /**
     * PUT /api/reviews/{id}
     * UPDATE review (rating + optional status)
     */
    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'ratings' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:1000'],
            'status'  => ['sometimes', 'in:Active,Inactive'],
        ]);

        $review = Review::find($id);

        if (!$review) {
            return $this->error('Review not found', 404);
        }

        // Keep review tied to same user
        if ((int) $review->user_id !== (int) $validated['user_id']) {
            return $this->error('User mismatch for this review', 403);
        }

        /** @var Review $review */
        $review->update([
            'ratings' => $validated['ratings'],
            'comment' => $validated['comment'] ?? $review->comment,
            'status'  => $validated['status'] ?? $review->status,
        ]);

        return $this->success(
            'Review updated successfully',
            $review->load('user:id,name')
        );
    }

    /**
     * DELETE /api/reviews/{id}
     */
    public function destroy($id)
    {
        $review = Review::find($id);

        if (!$review) {
            return $this->error('Review not found', 404);
        }

        /** @var Review $review */
        $review->delete();

        return $this->success('Review deleted successfully', $review);
    }
}
