<?php

namespace App\Http\Requests\Web\Backend\Settings;

use Illuminate\Foundation\Http\FormRequest;
use App\Http\Requests\Concerns\ValidatesFailed;

/**
 * Validate an update request for a firebase setting.
 */
class UpdateFirebaseSettingRequest extends FormRequest
{
    use ValidatesFailed;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'firebase_credentials' => 'required|file|mimetypes:application/json,text/plain|max:2048',
        ];
    }

    public function messages(): array
    {
        return [
            'firebase_credentials.required' => 'Please upload a JSON file.',
            'firebase_credentials.mimetypes' => 'The file must be a JSON file.',
        ];
    }
}
