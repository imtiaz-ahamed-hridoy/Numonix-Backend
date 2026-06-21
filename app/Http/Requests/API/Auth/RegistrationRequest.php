<?php

namespace App\Http\Requests\API\Auth;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class RegistrationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'name' => 'required|string|min:3|max:50',
            'email' => 'required|string|email|max:80|unique:users,email',
            'phone' => 'nullable|string|max:20',
            //            'password' => 'required|string|min:8|confirmed|regex:/[a-z]/|regex:/[A-Z]/|regex:/[0-9]/|regex:/[@$!%*?&]/', //for production
            'password' => 'required|string|min:6|confirmed',
            'is_age_verified' => 'required|boolean',

            // Optional: guest data migration payload (sent by Flutter)
            'guest_data'                                          => 'sometimes|nullable|array',
            'guest_data.learning_progress'                        => 'sometimes|array',
            'guest_data.learning_progress.*.learning_id'          => 'required_with:guest_data.learning_progress|integer',
            'guest_data.learning_progress.*.is_completed'         => 'sometimes|boolean',
            'guest_data.quiz_attempts'                            => 'sometimes|array',
            'guest_data.quiz_attempts.*.quiz_id'                  => 'required_with:guest_data.quiz_attempts|integer',
            'guest_data.ear_training_progress'                    => 'sometimes|array',
            'guest_data.ear_training_progress.*.ear_training_quiz_id' => 'required_with:guest_data.ear_training_progress|integer',
            'guest_data.preferences'                              => 'sometimes|nullable|array',
        ];
    }

    /**
     * Validation message for this rules
     *
     * @return string[]
     */
    public function messages(): array
    {
        return [
            'password.regex' => 'The password must contain at least one lowercase letter, one uppercase letter, one digit, and one special character.',
        ];
    }
}
