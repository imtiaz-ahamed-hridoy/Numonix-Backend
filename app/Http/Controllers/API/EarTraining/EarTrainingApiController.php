<?php

namespace App\Http\Controllers\API\EarTraining;

use App\Http\Controllers\Controller;
use App\Http\Requests\EarTraining\EarTrainingSubmitRequest;
use App\Http\Resources\EarTraining\EarTrainingLevelCompleteResource;
use App\Http\Resources\EarTraining\EarTrainingQuestionResource;
use App\Http\Resources\EarTraining\EarTrainingSubmitResultResource;
use App\Models\GuestDevice;
use App\Services\EarTrainingService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * API controller for ear training operations.
 */
class EarTrainingApiController extends Controller
{
    use ApiResponse;

    public function __construct(
        private EarTrainingService $earTrainingService
    ) {}

    /**
     * GET /api/ear-training/levels
     */
    public function levels(): JsonResponse
    {
        try {
            $user = auth('sanctum')->user();
            $guestDevice = $user ? null : $this->getGuestDevice(request());

            $data = $this->earTrainingService->getLevels($user, $guestDevice);

            return $this->success('Ear training levels fetched successfully.', $data);
        } catch (\Throwable $e) {
            return $this->error('Levels not found.', 404);
        }
    }

    /**
     * GET /api/ear-training/levels/quizzes/{levelId}
     */
    public function quizzesByLevel($levelId): JsonResponse
    {
        try {
            $user = auth('sanctum')->user();
            $guestDevice = $user ? null : $this->getGuestDevice(request());

            $data = $this->earTrainingService->getQuizzesByLevel((int) $levelId, $user, $guestDevice);

            return $this->success('Level quizzes fetched successfully.', $data);
        } catch (HttpException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getHeaders());
        } catch (\Throwable $e) {
            return $this->error('Level quizzes not found.', 404);
        }
    }

    /**
     * GET /api/ear-training/quizzes/questions/{quizId}
     */
    public function questionsByQuiz($quizId): JsonResponse
    {
        try {
            $questions = $this->earTrainingService->getQuestionsByQuiz((int) $quizId);

            return $this->success('Questions fetched successfully.', $questions);
        } catch (\Throwable $e) {
            return $this->error('Questions not found.', 404);
        }
    }

    /**
     * POST /api/ear-training/submit/{quizId}
     */
    public function submit(EarTrainingSubmitRequest $request, $quizId): JsonResponse
    {
        try {
            $user = auth('sanctum')->user();

            $data = $this->earTrainingService->submitQuiz(
                (int) $quizId,
                $request->validated(),
                $user,
                $request
            );

            $resource = new EarTrainingSubmitResultResource($data);

            return $this->success('Ear training quiz submitted successfully.', $resource->toArray($request));
        } catch (HttpException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getHeaders());
        } catch (ModelNotFoundException $e) {
            return $this->error('Quiz not found.', 404);
        } catch (\Throwable $e) {
            return $this->error('Quiz submission failed.', 400);
        }
    }

    /**
     * GET /api/ear-training/tonic-root-hint/{questionId}
     */
    public function tonicRootHint(Request $request, $questionId): JsonResponse
    {
        try {
            $user = auth('sanctum')->user();

            $data = $this->earTrainingService->getTonicRootHint((int) $questionId, $user);

            return $this->success('Tonic root hint fetched successfully.', $data);
        } catch (HttpException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getHeaders());
        } catch (\Throwable $e) {
            return $this->error('Hint not found.', 404);
        }
    }

    /**
     * GET /api/ear-training/level-complete/{levelId}
     */
    public function levelComplete(Request $request, $levelId): JsonResponse
    {
        try {
            $user = auth('sanctum')->user();
            $guestDevice = $user ? null : $this->getGuestDevice($request);

            $data = $this->earTrainingService->getLevelComplete((int) $levelId, $user, $guestDevice);

            $resource = new EarTrainingLevelCompleteResource($data);

            return $this->success('Level complete data fetched successfully.', $resource->toArray($request));
        } catch (\Throwable $e) {
            return $this->error('Level complete data not found.', 404);
        }
    }

    /* ------------------------------------------------------------------
     * Private Helpers
     * ----------------------------------------------------------------*/

    private function getGuestDevice(Request $request): ?GuestDevice
    {
        return $request->input('_guest_device');
    }
}
