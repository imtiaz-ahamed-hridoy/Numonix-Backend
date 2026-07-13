<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\AppNotification;
use App\Repositories\Interfaces\GuestDeviceRepositoryInterface;
use App\Repositories\Interfaces\UserRepositoryInterface;
use Exception;
use Firebase\JWT\ExpiredException;
use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use Firebase\JWT\SignatureInvalidException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

/**
 * Service layer for social authentication.
 *
 * Handles login via Google, Facebook, and Apple (Sign in with Apple),
 * including token verification, user creation/update, and guest-data sync.
 */
class SocialLoginService
{
    public function __construct(
        private GuestFingerprintService $fingerprintService,
        private GuestDeviceSyncService $deviceSyncService,
        private UserRepositoryInterface $userRepository,
        private GuestDeviceRepositoryInterface $deviceRepository,
    ) {}

    /**
     * Authenticate a user via a social provider token.
     *
     * Verifies the token against the chosen provider, creates or updates
     * the local user record, optionally merges guest data, and issues
     * an API token.
     *
     * @param  string  $provider  One of: google, facebook, apple
     * @param  string  $token  OAuth/identity token from the provider
     * @param  string|null  $deviceId  Guest device ID for data migration
     * @param  string|null  $guestToken  Guest token for fingerprint verification
     * @param  string|null  $guestFingerprint  Guest fingerprint for data migration
     * @return array{token: string, token_type: string, expires_in: null, is_new_account: bool, user: User}
     */
    public function login(string $provider, string $token, ?string $deviceId, ?string $guestToken, ?string $guestFingerprint): array
    {
        $socialUser = match ($provider) {
            'google' => $this->handleGoogle($token),
            'facebook' => $this->handleFacebook($token),
            'apple' => $this->handleApple($token),
            default => throw new Exception('Unsupported provider'),
        };

        if (! $socialUser || empty($socialUser['email'])) {
            throw new Exception('Email not provided or invalid token');
        }

        [$user, $isNewAccount] = $this->createOrUpdateUser($socialUser, $provider);

        if ($isNewAccount && $deviceId && $guestToken && $guestFingerprint) {
            $this->syncGuestData($user, $deviceId, $guestToken, $guestFingerprint);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return [
            'token' => $token,
            'token_type' => 'Bearer',
            'expires_in' => null,
            'is_new_account' => $isNewAccount,
            'user' => $user->fresh(),
        ];
    }

    /**
     * Verify a Google OAuth token and return user profile data.
     *
     * @return array{id: string, email: string|null, name: string, avatar: string|null}
     */
    private function handleGoogle(string $token): array
    {
        $user = Socialite::driver('google')->stateless()->userFromToken($token);

        return [
            'id' => $user->getId(),
            'email' => $user->getEmail(),
            'name' => $user->getName() ?? 'Google User',
            'avatar' => $user->getAvatar() ?? null,
        ];
    }

    /**
     * Verify a Facebook access token and return user profile data.
     *
     * @return array{id: string, email: string|null, name: string, avatar: string|null}
     */
    private function handleFacebook(string $token): array
    {
        $user = Socialite::driver('facebook')->stateless()->userFromToken($token);

        return [
            'id' => $user->getId(),
            'email' => $user->getEmail(),
            'name' => $user->getName(),
            'avatar' => $user->getAvatar(),
        ];
    }

    /**
     * Verify a Sign in with Apple identity token.
     *
     * Fetches Apple's public keys, decodes and validates the JWT
     * (issuer, audience, signature, expiry), then extracts the
     * user profile data.
     *
     * @return array{id: string, email: string|null, name: string, avatar: null}
     */
    private function handleApple(string $token): array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            throw new Exception('Invalid Apple token format.');
        }

        $header = json_decode(JWT::urlsafeB64Decode($parts[0]));
        $kid = $header->kid ?? null;
        if (! $kid) {
            throw new Exception('Apple token missing "kid" in header.');
        }

        $appleKeys = cache()->remember('apple_public_keys', 3600, function () {
            return Http::get('https://appleid.apple.com/auth/keys')->json();
        });

        if (! isset($appleKeys['keys'])) {
            throw new Exception('Unable to fetch Apple public keys.');
        }

        $publicKeys = JWK::parseKeySet($appleKeys);
        $publicKey = $publicKeys[$kid] ?? null;

        if (! $publicKey) {
            cache()->forget('apple_public_keys');
            $appleKeys = Http::get('https://appleid.apple.com/auth/keys')->json();
            $publicKeys = JWK::parseKeySet($appleKeys);
            $publicKey = $publicKeys[$kid] ?? null;
        }

        if (! $publicKey) {
            throw new Exception('No matching Apple public key found.');
        }

        try {
            $decoded = JWT::decode($token, $publicKey, ['RS256']);
        } catch (ExpiredException $ex) {
            throw new Exception('Apple token expired.');
        } catch (SignatureInvalidException $ex) {
            throw new Exception('Invalid Apple token signature.');
        } catch (\Throwable $ex) {
            throw new Exception('Failed to decode Apple token: '.$ex->getMessage());
        }

        if (($decoded->iss ?? '') !== 'https://appleid.apple.com') {
            throw new Exception('Invalid Apple token issuer.');
        }

        $appleClientId = config('services.apple.client_id');
        $aud = $decoded->aud ?? $decoded->audience ?? null;
        $audArray = is_array($aud) ? $aud : [$aud];
        if (! in_array($appleClientId, $audArray, true)) {
            Log::warning("Apple audience mismatch: expected {$appleClientId}, got ".json_encode($audArray));
            throw new Exception('Invalid Apple token audience.');
        }

        return [
            'id' => $decoded->sub,
            'email' => $decoded->email ?? null,
            'name' => 'Apple User',
            'avatar' => null,
        ];
    }

    /**
     * Create a new user or update an existing one from social profile data.
     *
     * @param  array{id: string, email: string|null, name: string, avatar: string|null}  $socialUser
     * @return array{0: User, 1: bool} [user, isNewAccount]
     */
    private function createOrUpdateUser(array $socialUser, string $provider): array
    {
        return DB::transaction(function () use ($socialUser, $provider) {
            $user = $this->userRepository->findByEmail($socialUser['email']);

            if ($user) {
                $this->userRepository->update($user, [
                    'socialite_id' => $socialUser['id'],
                    'socialite_provider' => $provider,
                    'avatar' => $socialUser['avatar'] ?? $user->avatar,
                ]);

                return [$user, false];
            }

            $password = Str::random(16);
            $userData = [
                'name' => $socialUser['name'],
                'email' => $socialUser['email'],
                'password' => $password,
                'avatar' => $socialUser['avatar'] ?? null,
                'socialite_id' => $socialUser['id'],
                'socialite_provider' => $provider,
                'status' => 'active',
                'role' => 'User',
                'email_verified_at' => now(),
            ];

            // Note: In the unlikely race where two concurrent requests create the
            // same email, the DB unique constraint throws a QueryException. The
            // controller catches it and returns a 500. The client retries and
            // succeeds because the first request already created the user.
            $user = $this->userRepository->create($userData);

            $user->notify(new AppNotification(
                'Welcome!',
                "Welcome to Leemcwest, {$user->name}!",
                [],
                'welcome_notification'
            ));

            return [$user, true];
        });
    }

    /**
     * Migrate guest progress data to the authenticated user's account
     * if the guest fingerprint verifies successfully.
     */
    private function syncGuestData(User $user, string $deviceId, string $guestToken, string $guestFingerprint): void
    {
        if (! $this->fingerprintService->matches($deviceId, $guestToken, $guestFingerprint)) {
            Log::warning('Social login guest sync skipped: fingerprint mismatch', [
                'device_id' => $deviceId,
            ]);

            return;
        }

        $serverFingerprint = $this->fingerprintService->compute($deviceId, $guestToken);

        $device = $this->deviceRepository->findByIdentifierUnmigrated($deviceId, $guestToken, $serverFingerprint);

        if ($device) {
            $this->deviceSyncService->sync($user, $device);
        }
    }
}
