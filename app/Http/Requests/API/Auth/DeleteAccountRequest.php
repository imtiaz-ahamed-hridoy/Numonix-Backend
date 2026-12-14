<?php

namespace App\Http\Requests\API\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class DeleteAccountRequest extends FormRequest
{
    private const MAX_PASSWORD_ATTEMPTS = 5;

    private const PASSWORD_ATTEMPT_DECAY_SECONDS = 600;

    public function authorize(): bool
    {
        return Auth::check();
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'password' => ['required', 'string'],
        ];
    }

    protected function passedValidation(): void
    {
        $user = Auth::user();
        $key = 'account-delete-password:'.Auth::id();

        if (RateLimiter::tooManyAttempts($key, self::MAX_PASSWORD_ATTEMPTS)) {
            throw ValidationException::withMessages([
                'password' => __('Too many password attempts. Please try again later.'),
            ]);
        }

        if (! $user || ! Hash::check($this->input('password'), $user->getAuthPassword())) {
            RateLimiter::hit($key, self::PASSWORD_ATTEMPT_DECAY_SECONDS);

            throw ValidationException::withMessages([
                'password' => __('The current password is incorrect.'),
            ]);
        }

        RateLimiter::clear($key);
    }
}
