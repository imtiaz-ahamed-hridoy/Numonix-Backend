<?php

namespace App\Http\Requests\Web\Backend\EarTraining;

use Illuminate\Foundation\Http\FormRequest;
use App\Http\Requests\Concerns\ValidatesFailed;

/**
 * Validate a request to store an ear-training Quiz.
 */
class StoreEarTrainingQuizRequest extends FormRequest
{
    use ValidatesFailed;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'is_premium' => 'boolean',
            'status' => 'required|in:draft,published',
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Please enter your Title.',
            'title.max' => 'The Title must not exceed 255 characters.',
            'status.required' => 'Please enter your Status.',
            'status.in' => 'The Status must be one of: draft, published.',
        ];
    }

}
