<?php

namespace App\Services\Auth;

use Illuminate\Http\{JsonResponse, Request};
use Illuminate\Support\Facades\Auth;
use App\Traits\ApiResponse;
use App\Models\User;

class AuthenticationService
{
    use ApiResponse;

    /**
     * Handle user login
     */
    public function login(string $email, string $password): JsonResponse
    {
        if (! Auth::attempt(['email' => $email, 'password' => $password])) {
            return $this->error('The provided credentials do not match our records.', 401, [
                'email' => 'The provided credentials do not match our records.',
            ]);
        }

        $user = User::where('email', $email)->first();

        if ($user->status !== 'active') {
            Auth::logout();

            return $this->error('Your account has been deactivated. Please contact the administrator for assistance.', 401);
        }

        if (!$user->email_verified_at) {
            Auth::logout();

            return $this->error('Your account has not been verified. Please verify your email address.', 401);
        }

        return response()->json([
            'status'         => true,
            'message'        => 'Login Successful',
            'token_type'     => 'Bearer',
            'token'          => $user->createToken('AuthToken')->plainTextToken,
            'is_new_account' => false,  // Existing account: Flutter must discard guest data
            'data'           => $user,
        ]);
    }

    /**
     * Handle user logout
     */
    public function logout(Request $request): JsonResponse
    {
        try {
            $request->user()->currentAccessToken()->delete();

            return $this->ok('Logged out successfully.');
        } catch (\Exception $exception) {
            return $this->error('Something went wrong.', 500);
        }
    }

    /**
     * Logout from all devices
     */
    public function logoutAll(Request $request): JsonResponse
    {
        try {
            $request->user()->tokens()->delete();

            return $this->ok('All devices have been successfully logged out.');
        } catch (\Exception $exception) {
            return $this->error('Something went wrong.', 500);
        }
    }
}
