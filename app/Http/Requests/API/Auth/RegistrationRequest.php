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

            // Guest device identity (from Flutter after /guest/identify)
            // This is the primary mechanism for guest data syncing.
            'device_id'                                           => 'sometimes|string|min:1|max:255',
            'token'                                               => 'sometimes|string|min:1|max:255',

            // Deprecated: guest_data payload — guest data is now tracked server-side
            // via device_id + token. This field is accepted for backward compatibility
            // but no nested validation is enforced.
            'guest_data'                                          => 'sometimes|nullable|array',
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
