<?php

namespace App\Http\Controllers\API\SocialLogin;

use Exception;
use App\Models\User;
use App\Models\GuestDevice;
use App\Services\GuestDeviceSyncService;
use App\Services\GuestFingerprintService;
use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use Firebase\JWT\ExpiredException;
use Firebase\JWT\SignatureInvalidException;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;
use App\Http\Controllers\Controller;
use App\Traits\ApiResponse;

class SocialLoginController extends Controller
{
    use ApiResponse;

    public function redirectCallbackApple(): \Illuminate\Http\JsonResponse
    {
        return $this->ok('You are now logged in');
    }

    /**
     * Entry point for social login
     */
    public function socialLogin(Request $request): \Illuminate\Http\JsonResponse
    {
        $request->validate([
            'provider'          => 'required|in:google,facebook,apple',
            'token'             => 'required|string',
            // Guest device identity — Flutter sends these to sync server-side guest data
            'device_id'         => 'sometimes|nullable|string|max:255',
            'guest_token'       => 'sometimes|nullable|string|max:255',
            'guest_fingerprint' => 'sometimes|nullable|string|max:255',
        ]);

        $provider = $request->provider;

        try {
            // Route to provider-specific handler
            switch ($provider) {
                case 'google':
                    $socialUser = $this->handleGoogle($request->token);
                    break;
                case 'facebook':
                    $socialUser = $this->handleFacebook($request->token);
                    break;
                case 'apple':
                    $socialUser = $this->handleApple($request->token);
                    break;
                default:
                    throw new Exception('Unsupported provider');
            }

            if (!$socialUser || empty($socialUser['email'])) {
                return response()->json(['message' => 'Email not provided or invalid token'], 401);
            }

            [$user, $isNewAccount] = $this->createOrUpdateUser($socialUser, $provider);

            // Sync server-side guest data if device_id + guest_token + fingerprint provided
            // Flutter should send these after calling /api/guest/identify
            // Server recomputes the fingerprint and validates it for security.
            if ($isNewAccount) {
                $deviceId         = $request->input('device_id');
                $guestToken       = $request->input('guest_token');
                $guestFingerprint = $request->input('guest_fingerprint');

                if ($deviceId && $guestToken && $guestFingerprint) {
                    $fingerprintService = app(GuestFingerprintService::class);

                    // Validate fingerprint via centralized service (handles
                    // trim, strtolower, and hash_equals() internally).
                    if (!$fingerprintService->matches($deviceId, $guestToken, $guestFingerprint)) {
                        \Illuminate\Support\Facades\Log::warning('Social login guest sync skipped: fingerprint mismatch', [
                            'device_id' => $deviceId,
                        ]);
                    } else {
                        // Re-compute for the DB lookup (matches() normalises
                        // internally but does not expose the computed value).
                        $serverFingerprint = $fingerprintService->compute($deviceId, $guestToken);

                        $device = GuestDevice::where('device_id', $deviceId)
                            ->where('token', $guestToken)
                            ->where('guest_fingerprint', $serverFingerprint)
                            ->unmigrated()
                            ->first();

                        if ($device) {
                            app(GuestDeviceSyncService::class)->sync($user, $device);
                        }
                    }
                }
            }

            // Generate Sanctum token
            $token = $user->createToken('auth_token')->plainTextToken;

            return $this->success("{$provider} login successful.", [
                'token'          => $token,
                'token_type'     => 'Bearer',
                'expires_in'     => null,
                'is_new_account' => $isNewAccount,
                'user'           => $user->fresh(),
            ], 200);
        } catch (Exception $e) {
            Log::error('Social Login Error: ', ['provider' => $provider, 'error' => $e->getMessage()]);
            return $this->error('Failed to login via ' . $provider . ' account.', 500, ['error' => $e->getMessage()]);
        }
    }

    /* ---------------- PROVIDER HANDLERS ---------------- */

    private function handleGoogle(string $token): array
    {
        $user = Socialite::driver('google')->stateless()->userFromToken($token);

        return [
            'id'     => $user->getId(),
            'email'  => $user->getEmail(),
            'name'   => $user->getName() ?? 'Google User',
            'avatar' => $user->getAvatar() ?? null,
        ];
    }

    private function handleFacebook(string $token): array
    {
        $user = Socialite::driver('facebook')->stateless()->userFromToken($token);

        return [
            'id'     => $user->getId(),
            'email'  => $user->getEmail(),
            'name'   => $user->getName(),
            'avatar' => $user->getAvatar(),
        ];
    }

    private function handleApple(string $token): array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            throw new Exception('Invalid Apple token format.');
        }

        $header = json_decode(JWT::urlsafeB64Decode($parts[0]));
        $kid = $header->kid ?? null;
        if (!$kid) {
            throw new Exception('Apple token missing "kid" in header.');
        }

        $appleKeys = cache()->remember('apple_public_keys', 3600, function () {
            return Http::get('https://appleid.apple.com/auth/keys')->json();
        });

        if (!isset($appleKeys['keys'])) {
            throw new Exception('Unable to fetch Apple public keys.');
        }

        $publicKeys = JWK::parseKeySet($appleKeys);
        $publicKey = $publicKeys[$kid] ?? null;

        if (!$publicKey) {
            cache()->forget('apple_public_keys');
            $appleKeys = Http::get('https://appleid.apple.com/auth/keys')->json();
            $publicKeys = JWK::parseKeySet($appleKeys);
            $publicKey = $publicKeys[$kid] ?? null;
        }

        if (!$publicKey) {
            throw new Exception('No matching Apple public key found.');
        }

        try {
            $decoded = JWT::decode($token, $publicKey, ['RS256']);
        } catch (ExpiredException $ex) {
            throw new Exception('Apple token expired.');
        } catch (SignatureInvalidException $ex) {
            throw new Exception('Invalid Apple token signature.');
        } catch (Exception $ex) {
            throw new Exception('Failed to decode Apple token: ' . $ex->getMessage());
        }

        if (($decoded->iss ?? '') !== 'https://appleid.apple.com') {
            throw new Exception('Invalid Apple token issuer.');
        }

        $appleClientId = config('services.apple.client_id');
        $aud = $decoded->aud ?? $decoded->audience ?? null;
        $audArray = is_array($aud) ? $aud : [$aud];
        if (!in_array($appleClientId, $audArray, true)) {
            Log::warning("Apple audience mismatch: expected {$appleClientId}, got " . json_encode($audArray));
            throw new Exception('Invalid Apple token audience.');
        }

        return [
            'id'     => $decoded->sub,
            'email'  => $decoded->email ?? null,
            'name'   => 'Apple User',
            'avatar' => null,
        ];
    }

    /* ---------------- USER CREATION/UPDATE ---------------- */

    /**
     * @return array{0: User, 1: bool}  [user, isNewAccount]
     */
    private function createOrUpdateUser(array $socialUser, string $provider): array
    {
        return DB::transaction(function () use ($socialUser, $provider) {
            $user = User::where('email', $socialUser['email'])->lockForUpdate()->first();

            if ($user) {
                $user->update([
                    'socialite_id'       => $socialUser['id'],
                    'socialite_provider' => $provider,
                    'avatar'             => $socialUser['avatar'] ?? $user->avatar,
                ]);
                return [$user, false];
            }

            $password = Str::random(16);
            $user = User::create([
                'name'               => $socialUser['name'],
                'email'              => $socialUser['email'],
                'password'           => bcrypt($password),
                'avatar'             => $socialUser['avatar'] ?? null,
                'socialite_id'       => $socialUser['id'],
                'socialite_provider' => $provider,
                'status'             => 'active',
                'role'               => 'User',
                'email_verified_at'  => now(),
            ]);

            // Welcome notification
            $user->notify(new \App\Notifications\AppNotification(
                'Welcome!',
                "Welcome to Leemcwest, {$user->name}!",
                [],
                'welcome_notification'
            ));

            return [$user, true];
        });
    }
}
