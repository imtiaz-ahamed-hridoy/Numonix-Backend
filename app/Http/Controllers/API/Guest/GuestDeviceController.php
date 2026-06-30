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
 * Sends `device_id` and `token` — both must be unique system-wide.
 *
 * Creates a new GuestDevice record or returns the existing one.
 * All subsequent guest activity (learnings, quizzes, ear training)
 * is tagged with this device identity so it can be migrated when
 * the user registers.
 */
class GuestDeviceController extends Controller
{
    use ApiResponse, GeneratesGuestFingerprint;

    /**
     * POST /api/guest/identify
     *
     * Request: { "device_id": "...", "token": "..." }
     *
     * Returns the guest device identity that Flutter should include
     * in subsequent API calls (as X-Guest-Device-Id and X-Guest-Token headers
     * or forwarded automatically).
     */
    public function identify(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'device_id' => 'required|string|min:1|max:255',
            'token'     => 'required|string|min:1|max:255',
        ]);

        $deviceId = $validated['device_id'];
        $token    = $validated['token'];

        // Check for uniqueness conflicts
        $existingByDevice = GuestDevice::where('device_id', $deviceId)->first();
        $existingByToken  = GuestDevice::where('token', $token)->first();

        // If both exist and they're the same record, return it
        if ($existingByDevice && $existingByToken && $existingByDevice->id === $existingByToken->id) {
            $existingByDevice->markActivity();
            return $this->success('Guest device identified.', [
                'guest_device_id' => $existingByDevice->id,
                'device_id'       => $existingByDevice->device_id,
                'token'           => $existingByDevice->token,
                'is_new'          => false,
            ]);
        }

        // Conflict: device_id belongs to one device, token to another
        if ($existingByDevice && $existingByToken && $existingByDevice->id !== $existingByToken->id) {
            // Merge: keep the device_id record, update its token, delete the old token record
            $existingByToken->delete();
            $existingByDevice->update(['token' => $token]);
            $existingByDevice->markActivity();
            return $this->success('Guest device merged.', [
                'guest_device_id' => $existingByDevice->id,
                'device_id'       => $existingByDevice->device_id,
                'token'           => $existingByDevice->token,
                'is_new'          => false,
            ]);
        }

        // Device ID exists but token is new → update token
        if ($existingByDevice && !$existingByToken) {
            $existingByDevice->update(['token' => $token]);
            $existingByDevice->markActivity();
            return $this->success('Guest device token updated.', [
                'guest_device_id' => $existingByDevice->id,
                'device_id'       => $existingByDevice->device_id,
                'token'           => $existingByDevice->token,
                'is_new'          => false,
            ]);
        }

        // Token exists but device_id is new → update device_id
        if (!$existingByDevice && $existingByToken) {
            $existingByToken->update(['device_id' => $deviceId]);
            $existingByToken->markActivity();
            return $this->success('Guest device ID updated.', [
                'guest_device_id' => $existingByToken->id,
                'device_id'       => $existingByToken->device_id,
                'token'           => $existingByToken->token,
                'is_new'          => false,
            ]);
        }

        // Completely new device — create record
        $guestFingerprint = $this->getGuestFingerprint($request);

        $device = GuestDevice::create([
            'device_id'         => $deviceId,
            'token'             => $token,
            'guest_fingerprint' => $guestFingerprint,
            'last_activity_at'  => now(),
        ]);

        return $this->success('Guest device registered.', [
            'guest_device_id' => $device->id,
            'device_id'       => $device->device_id,
            'token'           => $device->token,
            'guest_fingerprint' =>$device->guest_fingerprint,
            'is_new'          => true,
        ], 201);
    }

    /**
     * GET /api/guest/device
     *
     * Returns the guest device info for the given device_id + token.
     * Requires X-Guest-Device-Id and X-Guest-Token headers.
     */
    public function device(Request $request): JsonResponse
    {
        $device = $this->resolveGuestDevice($request);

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

    /* ------------------------------------------------------------------
     * Helpers
     * ----------------------------------------------------------------*/

    /**
     * Resolve a GuestDevice from request headers or body.
     */
    public function resolveGuestDevice(Request $request): ?GuestDevice
    {
        // Prefer headers (set by Flutter after identify call)
        $deviceId = $request->header('X-Guest-Device-Id')
                 ?? $request->input('device_id');
        $token    = $request->header('X-Guest-Token')
                 ?? $request->input('guest_token');

        if (!$deviceId || !$token) {
            return null;
        }

        return GuestDevice::where('device_id', $deviceId)
            ->where('token', $token)
            ->first();
    }
}
