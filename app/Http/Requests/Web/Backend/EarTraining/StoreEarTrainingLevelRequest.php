<?php

namespace App\Http\Requests\Web\Backend\EarTraining;

use Illuminate\Foundation\Http\FormRequest;
use App\Http\Requests\Concerns\ValidatesFailed;

/**
 * Validate a request to store an ear-training Level.
 */
class StoreEarTrainingLevelRequest extends FormRequest
{
    use ValidatesFailed;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'level' => 'required|in:beginner,intermediate,advance',
            'short_description' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'completion_title' => 'nullable|string|max:255',
            'completion_description' => 'nullable|string',
            'motivational_quote' => 'nullable|string|max:500',
            'is_premium' => 'nullable|boolean',
            'is_guest_accessible' => 'nullable|in:null,true,false',
            'status' => 'required|in:draft,published',
        ];
    }

    public function messages(): array
    {
        return [
            'level.required' => 'Please enter your Level.',
            'level.in' => 'The Level must be one of: beginner, intermediate, advance.',
            'short_description.max' => 'The Short Description must not exceed 255 characters.',
            'completion_title.max' => 'The Completion Title must not exceed 255 characters.',
            'motivational_quote.max' => 'The Motivational Quote must not exceed 500 characters.',
            'is_guest_accessible.in' => 'The Is Guest Accessible must be one of: null, true, false.',
            'status.required' => 'Please enter your Status.',
            'status.in' => 'The Status must be one of: draft, published.',
        ];
    }

}
