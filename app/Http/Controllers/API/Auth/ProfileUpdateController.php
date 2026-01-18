<?php

namespace App\Http\Controllers\API\Auth;

use App\Http\Controllers\Controller;
use App\Services\Auth\ProfileService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class ProfileUpdateController extends Controller
{
    public function __construct(private readonly ProfileService $service) {}

    public function manageAccount()
    {
        return $this->service->ok(
            'Manage account loaded',
            $this->service->manageAccountPayload(Auth::user()),
            200
        );
    }

    public function updateDetails(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'name'  => ['sometimes', 'nullable', 'string', 'max:255'],
            'email' => [
                'sometimes',
                'nullable',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'phone' => ['sometimes', 'nullable', 'string', 'max:50'],
            'dob'   => ['sometimes', 'nullable', 'date'],

            // Avatar in same endpoint
            'avatar' => ['sometimes', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        return $this->service->updateProfile(
            $user,
            $validated,
            $request->file('avatar')
        );
    }

    public function changePassword(Request $request)
    {
        $validated = $request->validate([
            'old_password' => ['required', 'string'],
            'password'     => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        return $this->service->changePassword(
            Auth::user(),
            $validated['old_password'],
            $validated['password']
        );
    }

    public function accountDelete(Request $request)
    {
        $validated = $request->validate([
            'password' => ['required', 'string'],
        ]);

        return $this->service->deleteAccount(Auth::user(), $validated['password']);
    }
}
