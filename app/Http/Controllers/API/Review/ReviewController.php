<?php

namespace App\Http\Controllers\API\Review;

use App\Http\Controllers\Controller;
use App\Http\Requests\API\Review\StoreReviewRequest;
use App\Http\Requests\API\Review\UpdateReviewRequest;
use App\Services\ReviewService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * API controller for review CRUD operations.
 */
class ReviewController extends Controller
{
    use ApiResponse;

    public function __construct(
        private ReviewService $reviewService
    ) {}

    /**
     * Get all active reviews.
     */
    public function index(): JsonResponse
    {
        $reviews = $this->reviewService->getActiveReviews();

        return $this->ok(
            $reviews->isNotEmpty() ? 'Reviews found' : 'No data found',
            $reviews
        );
    }

    /**
     * Store a newly created review attributed strictly to the authenticated user.
     */
    public function store(StoreReviewRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $validated['user_id'] = (int) Auth::id();

        $review = $this->reviewService->createReview($validated);

        return $this->success('Review created successfully', $review);
    }

    /**
     * Update an existing review owned by the authenticated user.
     */
    public function update(UpdateReviewRequest $request, $id): JsonResponse
    {
        try {
            $validated = $request->validated();
            $validated['user_id'] = (int) Auth::id();

            $review = $this->reviewService->updateReview((int) $id, $validated);

            return $this->success('Review updated successfully', $review);
        } catch (NotFoundHttpException $e) {
            return $this->error($e->getMessage(), 404);
        } catch (HttpException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode());
        }
    }

    /**
     * Delete an existing review owned by the authenticated user.
     */
    public function destroy($id): JsonResponse
    {
        try {
            $review = $this->reviewService->deleteReview((int) $id, (int) Auth::id());

            return $this->success('Review deleted successfully', $review);
        } catch (NotFoundHttpException $e) {
            return $this->error($e->getMessage(), 404);
        } catch (HttpException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode());
        }
    }
}
