<?php

namespace App\Http\Controllers\API\Guest;

use App\Http\Controllers\Controller;
use App\Models\GuestDevice;
use App\Traits\ApiResponse;
use App\Traits\GeneratesGuestFingerprint;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * POST /api/guest/identify
 *
 * Flutter calls this endpoint to register/identify the guest device.
 * Accepts only `device_id` and `token` — NOT guest_data, progress, etc.
 *
 * The backend generates a unique guest_fingerprint server-side from
 * the request's IP + User-Agent (or X-Guest-Fingerprint header override).
 *
 * If the device already exists, returns the existing record without
 * generating a new fingerprint.
 *
 * Returns: guest_device_id, device_id, token, guest_fingerprint
 * Flutter must include ALL three values (as headers) in every subsequent call.
 */
class GuestDeviceController extends Controller
{
    use ApiResponse, GeneratesGuestFingerprint;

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

        $deviceId = $validated['device_id'];
        $token    = $validated['token'];

        // ── Check for existing device ───────────────────────────────────
        $existing = GuestDevice::where('device_id', $deviceId)->first();

        if ($existing) {
            // Update token if it changed
            if ($existing->token !== $token) {
                // Ensure new token isn't taken by another device
                $tokenConflict = GuestDevice::where('token', $token)
                    ->where('id', '!=', $existing->id)
                    ->first();
                if ($tokenConflict) {
                    $tokenConflict->delete();
                }
                $existing->update(['token' => $token]);
            }

            $existing->markActivity();
            return $this->success('Guest device identified.', [
                'guest_device_id'   => $existing->id,
                'device_id'         => $existing->device_id,
                'token'             => $existing->token,
                'guest_fingerprint' => $existing->guest_fingerprint,
                'is_new'            => false,
            ]);
        }

        // ── Token uniqueness check ──────────────────────────────────────
        $tokenExisting = GuestDevice::where('token', $token)->first();
        if ($tokenExisting) {
            // Token belongs to another device — reassign to this device_id
            $tokenExisting->update(['device_id' => $deviceId]);
            $tokenExisting->markActivity();
            return $this->success('Guest device identified.', [
                'guest_device_id'   => $tokenExisting->id,
                'device_id'         => $tokenExisting->device_id,
                'token'             => $tokenExisting->token,
                'guest_fingerprint' => $tokenExisting->guest_fingerprint,
                'is_new'            => false,
            ]);
        }

        // ── Create new device with server-generated fingerprint ─────────
        $guestFingerprint = $this->getGuestFingerprint($request);

        $device = GuestDevice::create([
            'device_id'         => $deviceId,
            'token'             => $token,
            'guest_fingerprint' => $guestFingerprint,
            'last_activity_at'  => now(),
        ]);

        return $this->success('Guest device registered.', [
            'guest_device_id'   => $device->id,
            'device_id'         => $device->device_id,
            'token'             => $device->token,
            'guest_fingerprint' => $device->guest_fingerprint,
            'is_new'            => true,
        ], 201);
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
