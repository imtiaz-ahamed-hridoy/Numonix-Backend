<?php

namespace App\Http\Controllers\API\Guest;

use App\Exceptions\DeviceConflictException;
use App\Http\Controllers\Controller;
use App\Models\GuestDevice;
use App\Services\GuestFingerprintService;
use App\Traits\ApiResponse;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * POST /api/guest/identify
 *
 * Flutter calls this endpoint to register/identify the guest device.
 * Accepts only `device_id` and `token` in the JSON body.
 *
 * The backend computes a deterministic guest_fingerprint using
 * HMAC-SHA256 of device_id + token with APP_KEY as the secret.
 * This fingerprint never changes for the same device_id + token pair.
 *
 * Flow:
 *   1. Compute fingerprint = HMAC-SHA256(device_id | token, APP_KEY)
 *   2. Lookup by fingerprint (deterministic — always succeeds for returning devices)
 *   3. If found, verify device_id and token match → 200
 *   4. If not found, check device_id / token conflicts → 403 / 409
 *   5. Create new device in a DB::transaction → 201
 *
 * Status codes:
 *   201 - New guest created successfully
 *   200 - Existing guest identified (credentials match)
 *   403 - Same device_id but different token/device_id (identity mismatch)
 *   409 - device_id or token already registered to another device
 *   422 - Validation failure
 *
 * See also: GET /api/guest/device (requires validate.guest.headers middleware)
 */
class GuestDeviceController extends Controller
{
    use ApiResponse;

    private GuestFingerprintService $fingerprintService;

    public function __construct(GuestFingerprintService $fingerprintService)
    {
        $this->fingerprintService = $fingerprintService;
    }

    /**
     * POST /api/guest/identify
     *
     * Request body (JSON):
     *   { "device_id": "...", "token": "..." }
     *
     * Returns the guest identity: guest_device_id, device_id, token, guest_fingerprint.
     */
    public function identify(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'device_id' => 'required|string|min:1|max:255',
            'token'     => 'required|string|min:1|max:255',
        ]);

        $deviceId           = $validated['device_id'];
        $token              = $validated['token'];
        $guestFingerprint   = $this->fingerprintService->compute($deviceId, $token);

        // ── 1. Check by deterministic fingerprint (fast path) ────────────
        $existingByFingerprint = GuestDevice::where('guest_fingerprint', $guestFingerprint)->first();

        if ($existingByFingerprint) {
            // Fingerprint matches — this is the same device identity.
            // Verify device_id and token haven't drifted (they shouldn't,
            // since fingerprint is derived from them).
            if ($existingByFingerprint->device_id !== $deviceId ||
                $existingByFingerprint->token !== $token) {
                // Cryptographic integrity failure: fingerprint derives from
                // device_id+token, so this should never happen unless data
                // corruption or manual DB tampering occurred.
                Log::warning('Guest device fingerprint collision or data corruption', [
                    'stored_device_id'  => $existingByFingerprint->device_id,
                    'stored_token'      => $existingByFingerprint->token,
                    'request_device_id' => $deviceId,
                    'request_token'     => $token,
                    'fingerprint'       => $guestFingerprint,
                ]);
                return $this->error('Device identity integrity check failed.', 500);
            }

            $existingByFingerprint->markActivity();
            return $this->success('Guest device identified.', [
                'guest_device_id'   => $existingByFingerprint->id,
                'device_id'         => $existingByFingerprint->device_id,
                'token'             => $existingByFingerprint->token,
                'guest_fingerprint' => $existingByFingerprint->guest_fingerprint,
                'is_new'            => false,
            ]);
        }

        // ── 2. Check identity conflicts ─────────────────────────────────
        // Same device_id with different token → 403 (identity mismatch)
        $existingById = GuestDevice::where('device_id', $deviceId)->first();
        if ($existingById) {
            return $this->error(
                'Device identity mismatch. This device_id is already registered with a different token.',
                403
            );
        }

        // Same token with different device_id → 409 (token belongs to another guest)
        $existingByToken = GuestDevice::where('token', $token)->first();
        if ($existingByToken) {
            return $this->error(
                'The provided token is already registered to another device.',
                409
            );
        }

        // ── 3. Create new device in a transaction ────────────────────────
        try {
            $device = DB::transaction(function () use ($deviceId, $token, $guestFingerprint): GuestDevice {
                // Re-check within transaction to prevent race conditions
                $existing = GuestDevice::where('guest_fingerprint', $guestFingerprint)
                    ->lockForUpdate()
                    ->first();

                if ($existing) {
                    // Another concurrent request beat us to it
                    return $existing;
                }

                // Double-check uniqueness constraints within the transaction
                $conflictById = GuestDevice::where('device_id', $deviceId)
                    ->lockForUpdate()
                    ->first();
                if ($conflictById) {
                    throw new DeviceConflictException('device_id', $deviceId);
                }

                $conflictByToken = GuestDevice::where('token', $token)
                    ->lockForUpdate()
                    ->first();
                if ($conflictByToken) {
                    throw new DeviceConflictException('token', $token);
                }

                return GuestDevice::create([
                    'device_id'         => $deviceId,
                    'token'             => $token,
                    'guest_fingerprint' => $guestFingerprint,
                    'last_activity_at'  => now(),
                ]);
            });

            if ($device->wasRecentlyCreated === false) {
                // Concurrent request created it — treat as existing
                $device->markActivity();
                return $this->success('Guest device identified.', [
                    'guest_device_id'   => $device->id,
                    'device_id'         => $device->device_id,
                    'token'             => $device->token,
                    'guest_fingerprint' => $device->guest_fingerprint,
                    'is_new'            => false,
                ]);
            }

            return $this->success('Guest device registered.', [
                'guest_device_id'   => $device->id,
                'device_id'         => $device->device_id,
                'token'             => $device->token,
                'guest_fingerprint' => $device->guest_fingerprint,
                'is_new'            => true,
            ], 201);

        } catch (DeviceConflictException $e) {
            return $this->error(
                $e->getField() === 'device_id'
                    ? 'The provided device_id is already registered to another device.'
                    : 'The provided token is already registered to another device.',
                409
            );
        } catch (QueryException $e) {
            // Handle duplicate key violations (race condition edge case)
            if (str_contains($e->getMessage(), 'Duplicate entry') ||
                str_contains($e->getMessage(), 'UNIQUE constraint')) {
                // Another concurrent request created the record — try to find it
                $device = GuestDevice::where('guest_fingerprint', $guestFingerprint)->first();
                if ($device) {
                    $device->markActivity();
                    return $this->success('Guest device identified.', [
                        'guest_device_id'   => $device->id,
                        'device_id'         => $device->device_id,
                        'token'             => $device->token,
                        'guest_fingerprint' => $device->guest_fingerprint,
                        'is_new'            => false,
                    ]);
                }

                // Could not resolve — return a clean error instead of 500
                Log::error('Guest device creation failed due to duplicate key', [
                    'device_id'  => $deviceId,
                    'token'      => $token,
                    'fingerprint' => $guestFingerprint,
                    'error'      => $e->getMessage(),
                ]);
                return $this->error(
                    'A device with these credentials was just registered. Please retry.',
                    409
                );
            }

            // Unexpected database error — log and return 500
            Log::error('Guest device creation database error', [
                'device_id'  => $deviceId,
                'token'      => $token,
                'fingerprint' => $guestFingerprint,
                'error'      => $e->getMessage(),
                'trace'      => $e->getTraceAsString(),
            ]);
            return $this->error('A database error occurred. Please try again later.', 500);
        }
    }

    /**
     * GET /api/guest/device
     *
     * Returns the guest device info for the given authenticated guest.
     * Requires X-Guest-Device-Id, X-Guest-Token, and X-Guest-Fingerprint headers.
     */
    public function device(Request $request): JsonResponse
    {
        $device = $request->input('_guest_device');

        if (!$device) {
            return $this->error('Guest device not found.', 404);
        }

        return $this->success('Guest device found.', [
            'guest_device_id'    => $device->id,
            'device_id'          => $device->device_id,
            'has_activity'       => $device->activityLogs()->count() > 0,
            'is_migrated'        => $device->isMigrated(),
            'last_activity_at'   => $device->last_activity_at?->toIso8601String(),
        ]);
    }
}


