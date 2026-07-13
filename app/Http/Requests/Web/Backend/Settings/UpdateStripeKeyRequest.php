<?php

namespace App\Http\Requests\Web\Backend\Settings;

use Illuminate\Foundation\Http\FormRequest;
use App\Http\Requests\Concerns\ValidatesFailed;

/**
 * Validate an update request for a stripe key.
 */
class UpdateStripeKeyRequest extends FormRequest
{
    use ValidatesFailed;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'stripe_key' => 'required|string',
            'stripe_secret' => 'required|string',
            'webhook_key' => 'required|string',
        ];
    }

    public function messages(): array
    {
        return [
            'stripe_key.required' => 'Please enter your Stripe Key.',
            'stripe_secret.required' => 'Please enter your Stripe Secret.',
            'webhook_key.required' => 'Please enter your Webhook Key.',
        ];
    }

}
