<?php

namespace App\Http\Requests\API\Notification;

use App\Http\Requests\Concerns\ValidatesFailed;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validate a request to send a custom notification.
 */
class SendCustomNotificationRequest extends FormRequest
{
    use ValidatesFailed;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'user_id' => 'required|exists:users,id',
            'title' => 'required|string',
            'body' => 'required|string',
            'data' => 'nullable|array',
        ];
    }

    public function messages(): array
    {
        return [
            'user_id.required' => 'Please select a user to receive the notification.',
            'user_id.exists'   => 'The selected user does not exist in our system.',
            'title.required'   => 'Please enter a notification title.',
            'body.required'    => 'Please enter the notification message body.',
        ];
    }
}
