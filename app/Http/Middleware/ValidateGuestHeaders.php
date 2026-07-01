<?php

namespace App\Http\Middleware;

use App\Models\GuestDevice;
use App\Services\GuestFingerprintService;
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
 *   3. Recomputes the fingerprint server-side via GuestFingerprintService.
 *   4. Compares BOTH the client-provided fingerprint AND the stored fingerprint
 *      against the server-computed authoritative fingerprint using hash_equals().
 *   5. Confirms the device has NOT been migrated to a user.
 *   6. Attaches the resolved GuestDevice to $request->_guest_device.
 *
 * SECURITY:
 *   - Never trust the fingerprint sent by the client.
 *   - Always recompute using GuestFingerprintService (HMAC-SHA256 with APP_KEY).
 *   - Use hash_equals() for secure comparison (timing-attack resistant).
 *   - Compare both client and stored values against the authoritative server
 *     computation, never compare client input directly against stored values.
 *   - Reject the request if ANY validation fails — no controller executes.
 */
class ValidateGuestHeaders
{
    private GuestFingerprintService $fingerprintService;

    public function __construct(GuestFingerprintService $fingerprintService)
    {
        $this->fingerprintService = $fingerprintService;
    }

    private const REQUIRED_HEADERS = [
        'X-Guest-Device-Id',
        'X-Guest-Token',
        'X-Guest-Fingerprint',
    ];

    private function normalizeHeaderValue(mixed $value): string
    {
        return trim((string) ($value ?? ''));
    }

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

        $deviceId          = $this->normalizeHeaderValue($request->header('X-Guest-Device-Id'));
        $token             = $this->normalizeHeaderValue($request->header('X-Guest-Token'));
        $clientFingerprint = strtolower($this->normalizeHeaderValue($request->header('X-Guest-Fingerprint')));

        // ── 1. All three headers must be present and non-empty ────────────
        $missing = [];
        if (empty($deviceId))          $missing[] = 'X-Guest-Device-Id';
        if (empty($token))             $missing[] = 'X-Guest-Token';
        if (empty($clientFingerprint)) $missing[] = 'X-Guest-Fingerprint';

        if (!empty($missing)) {
            $requiredHeaders = 'The following guest headers are required: ' . implode(', ', self::REQUIRED_HEADERS);

            return response()->json([
                'message' => $requiredHeaders,
                'errors'  => [
                    'headers' => [$requiredHeaders],
                ],
                'status'  => 422,
            ], 422);
        }

        // ── 2. Device must exist ─────────────────────────────────────────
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

        // ── 3. Recompute fingerprint server-side ─────────────────────────
        // This is the authoritative fingerprint. Both the client input and the
        // stored value must match it. Never compare client input directly
        // against the stored value — compare both against the known-good
        // server computation.
        $serverFingerprint = $this->fingerprintService->compute($deviceId, $token);

        if (empty($device->guest_fingerprint) || !hash_equals($serverFingerprint, $clientFingerprint)) {
            return response()->json([
                'message' => 'Guest fingerprint mismatch. The provided fingerprint does not match the server-computed fingerprint for this device.',
                'errors'  => [
                    'X-Guest-Fingerprint' => ['The provided fingerprint is invalid. It must match the HMAC-SHA256 of device_id and token signed with APP_KEY.'],
                ],
                'status'  => 422,
            ], 422);
        }

        // Integrity check: stored fingerprint must match server computation.
        // If this fails, data was corrupted or tampered with.
        if (!hash_equals($serverFingerprint, $device->guest_fingerprint)) {
            return response()->json([
                'message' => 'Device identity integrity check failed. Please re-identify the device.',
                'errors'  => [
                    'device' => ['The stored fingerprint does not match the server-computed fingerprint. This may indicate data corruption.'],
                ],
                'status'  => 409,
            ], 409);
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
