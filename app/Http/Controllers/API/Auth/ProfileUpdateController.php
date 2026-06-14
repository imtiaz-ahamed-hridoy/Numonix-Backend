<?php

namespace App\Http\Controllers\API\Auth;

use App\Http\Controllers\Controller;
use App\Services\Auth\ProfileService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProfileUpdateController extends Controller
{
    use \App\Traits\ApiResponse;

    public function __construct(private readonly ProfileService $service) {}

    /* ------------------------------------------------------------------
     * GET /profile — Main profile page (Frame.png)
     * ----------------------------------------------------------------*/
    public function profile()
    {
        return $this->ok(
            'Profile loaded successfully.',
            $this->service->profilePayload(Auth::user())
        );
    }

    /* ------------------------------------------------------------------
     * GET /profile/manage-account — Manage Account page
     * ----------------------------------------------------------------*/
    public function manageAccount()
    {
        return $this->ok(
            'Manage account loaded',
            $this->service->manageAccountPayload(Auth::user())
        );
    }

    /* ------------------------------------------------------------------
     * POST /profile/details — Edit Profile (390w light-1.png)
     * Now validates email field too, returns slim profile response.
     * ----------------------------------------------------------------*/
    public function updateDetails(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'name'   => ['sometimes', 'nullable', 'string', 'max:255'],
            'email'  => ['sometimes', 'nullable', 'email', 'max:255'],
            'phone'  => ['sometimes', 'nullable', 'string', 'max:50'],
            'dob'    => ['sometimes', 'nullable', 'date'],
            'avatar' => ['sometimes', 'image', 'mimes:jpg,jpeg,png,webp'],
        ]);

        return $this->service->updateProfile(
            $user,
            $validated,
            $request->file('avatar')
        );
    }

    /* ------------------------------------------------------------------
     * POST /profile/change-password — Change Password (390w light-3.png)
     * ----------------------------------------------------------------*/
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

    /* ------------------------------------------------------------------
     * POST /profile/delete-account — Delete Account (390w light-7.png)
     * ----------------------------------------------------------------*/
    public function accountDelete()
    {
        return $this->service->deleteAccount(Auth::user());
    }

    /* ------------------------------------------------------------------
     * POST /profile/download-my-data — Download My Data (390w light-8/9)
     * ----------------------------------------------------------------*/
    public function downloadMyData()
    {
        return $this->service->requestDataDownload(Auth::user());
    }
}
