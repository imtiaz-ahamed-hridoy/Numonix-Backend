<?php

namespace App\Http\Requests\Concerns;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;

/**
 * Provides a consistent JSON error response when Form Request validation fails.
 *
 * Use this trait in API-facing Form Request classes to ensure validation
 * errors are always returned as structured JSON with a 422 status code,
 * matching the pattern used by the ApiResponse trait in controllers.
 */
trait ValidatesFailed
{
    /**
     * Handle a failed validation attempt for API requests.
     *
     * Returns a 422 JSON response with the first validation error message
     * and the full error map under a "meta" key, consistent with the
     * API's error response format.
     */
    protected function failedValidation(Validator $validator): void
    {
        $errors = $validator->errors();

        throw new HttpResponseException(
            response()->json([
                'status' => 'error',
                'message' => $errors->first(),
                'errors' => $errors->toArray(),
                'meta' => [
                    'errors' => $errors->toArray(),
                ],
            ], JsonResponse::HTTP_UNPROCESSABLE_ENTITY)
        );
    }
}
