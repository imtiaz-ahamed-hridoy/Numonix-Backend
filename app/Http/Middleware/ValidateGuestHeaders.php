<?php

namespace App\Http\Middleware;

use App\Models\GuestDevice;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * REQUIRED guest header validation middleware.
 *
 * Every guest-aware endpoint MUST send all three headers:
 *   X-Guest-Device-Id
 *   X-Guest-Token
 *   X-Guest-Fingerprint
 *
 * This middleware:
 *   1. Verifies all three headers are present and non-empty.
 *   2. Confirms a matching GuestDevice record exists.
 *   3. Confirms the token and fingerprint belong to that device.
 *   4. Confirms the device has NOT been migrated to a user.
 *   5. Attaches the resolved GuestDevice to $request->_guest_device.
 *
 * If ANY validation fails, the request is rejected immediately
 * — no controller executes, no data is created, no fallback occurs.
 */
class ValidateGuestHeaders
{
    /**
     * Handle an incoming request.
     *
     * - Authenticated users pass through without guest header validation.
     * - Unauthenticated users MUST provide all three guest headers.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Authenticated users bypass guest header validation
        if (auth('sanctum')->check()) {
            return $next($request);
        }

        $deviceId    = $request->header('X-Guest-Device-Id');
        $token       = $request->header('X-Guest-Token');
        $fingerprint = $request->header('X-Guest-Fingerprint');

        // ── 1. All three headers must be present and non-empty ────────────
        $missing = [];
        if (empty($deviceId))    $missing[] = 'X-Guest-Device-Id';
        if (empty($token))       $missing[] = 'X-Guest-Token';
        if (empty($fingerprint)) $missing[] = 'X-Guest-Fingerprint';

        if (!empty($missing)) {
            return response()->json([
                'message' => 'Missing required guest headers.',
                'errors'  => [
                    'headers' => ['The following guest headers are required: ' . implode(', ', $missing)],
                ],
                'status'  => 422,
            ], 422);
        }

        // ── 2. Device must exist and token must match ────────────────────
        $device = GuestDevice::where('device_id', $deviceId)
            ->where('token', $token)
            ->first();

        if (!$device) {
            return response()->json([
                'message' => 'Invalid guest credentials.',
                'errors'  => [
                    'X-Guest-Device-Id' => ['No matching device found for the given device_id and token combination.'],
                    'X-Guest-Token'     => ['No matching device found for the given device_id and token combination.'],
                ],
                'status'  => 401,
            ], 401);
        }

        // ── 3. Fingerprint must match the stored fingerprint ─────────────
        if (!$device->guest_fingerprint || $fingerprint !== $device->guest_fingerprint) {
            return response()->json([
                'message' => 'Guest fingerprint mismatch.',
                'errors'  => [
                    'X-Guest-Fingerprint' => ['The provided fingerprint does not match the stored fingerprint for this device.'],
                ],
                'status'  => 422,
            ], 422);
        }

        // ── 4. Device must not have been migrated to a registered user ───
        if ($device->isMigrated()) {
            return response()->json([
                'message' => 'This guest device has already been registered to a user.',
                'errors'  => [
                    'device' => ['The device has already been associated with an account. Please log in instead.'],
                ],
                'status'  => 409,
            ], 409);
        }

        // ── All valid — attach device to request for downstream use ──────
        $device->markActivity();
        $request->merge(['_guest_device' => $device]);

        return $next($request);
    }
}
