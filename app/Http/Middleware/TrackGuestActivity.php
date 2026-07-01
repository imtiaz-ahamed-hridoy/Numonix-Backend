<?php

namespace App\Http\Middleware;

use App\Models\GuestDevice;
use App\Services\GuestFingerprintService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tracks API activity for both guest and authenticated users.
 *
 * Uses the terminate() method to log AFTER the response is sent,
 * so it does not add latency to API responses.
 *
 * If Flutter sends X-Guest-Device-Id and X-Guest-Token headers
 * (from the /api/guest/identify response), the activity log is
 * tagged with the guest_device_id so it can be migrated later.
 *
 * Fingerprint computation delegates to GuestFingerprintService.
 */
class TrackGuestActivity
{
    private GuestFingerprintService $fingerprintService;

    public function __construct(GuestFingerprintService $fingerprintService)
    {
        $this->fingerprintService = $fingerprintService;
    }

    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    /**
     * Perform logging after the response has been sent to the client.
     */
    public function terminate(Request $request, Response $response): void
    {
        try {
            $user = auth('sanctum')->user();

            $deviceId = $this->normalizeHeaderValue($request->header('X-Guest-Device-Id'));
            $token    = $this->normalizeHeaderValue($request->header('X-Guest-Token'));
            $fingerprint = $this->normalizeHeaderValue($request->header('X-Guest-Fingerprint'));

            if (!$user && ($deviceId === '' || $token === '' || $fingerprint === '')) {
                return;
            }

            $fingerprint = $user
                ? 'auth:' . $user->id
                : $this->fingerprintService->compute($deviceId, $token);

            $guestDeviceId = $user ? null : $this->resolveGuestDeviceId($deviceId, $token, $fingerprint);

            if (!$user && $guestDeviceId === null) {
                return;
            }

            // Detect content type and ID from the request path
            $path = $request->path();
            [$contentType, $contentId] = $this->parseContentInfo($path);

            // Determine if the content was locked (from response status code)
            $wasLocked = $response->getStatusCode() === 403;

            DB::table('guest_activity_logs')->insert([
                'guest_device_id'        => $guestDeviceId,
                'session_id'             => $fingerprint,
                'ip_address'             => $request->ip(),
                'user_agent'             => substr((string) $request->userAgent(), 0, 500),
                'endpoint'               => substr($path, 0, 255),
                'content_type'           => $contentType,
                'content_id'             => $contentId,
                'was_locked'             => $wasLocked,
                'is_authenticated'       => $user !== null,
                'user_subscription_tier' => $user?->getSubscriptionTier(),
                'user_id'                => $user?->id,
                'created_at'             => now(),
            ]);
        } catch (\Throwable $e) {
            // Silently fail — tracking should never break the API
            report($e);
        }
    }

    private function normalizeHeaderValue(mixed $value): string
    {
        return trim((string) ($value ?? ''));
    }

    /**
     * Resolve the guest device ID from request headers.
     * Flutter sends these after calling /api/guest/identify.
     */
    private function resolveGuestDeviceId(string $deviceId, string $token, string $fingerprint): ?int
    {
        if ($deviceId === '' || $token === '' || $fingerprint === '') {
            return null;
        }

        $device = GuestDevice::where('guest_fingerprint', $fingerprint)
            ->where('device_id', $deviceId)
            ->where('token', $token)
            ->first();

        if ($device) {
            $device->markActivity();
            return $device->id;
        }

        return null;
    }

    /**
     * Parse content type and ID from the API path.
     *
     * @return array{0: string|null, 1: int|null}
     */
    private function parseContentInfo(string $path): array
    {
        // Match: api/learnings/show/{id}
        if (preg_match('#learnings/show/(\d+)#', $path, $m)) {
            return ['learning', (int) $m[1]];
        }

        // Match: api/learnings/summary/{id}
        if (preg_match('#learnings/summary/(\d+)#', $path, $m)) {
            return ['learning', (int) $m[1]];
        }

        // Match: api/learnings/{category} listing endpoints
        if (preg_match('#learnings/(lessons|core-theory|advanced-insights|case-studies|fnh-architecture)#', $path)) {
            return ['learning', null];
        }

        // Match: api/learnings (all categories)
        if (preg_match('#api/learnings$#', $path)) {
            return ['learning', null];
        }

        // Match: api/ear-training/levels/quizzes/{levelId}
        if (preg_match('#ear-training/levels/quizzes/(\d+)#', $path, $m)) {
            return ['ear_training', (int) $m[1]];
        }

        // Match: api/ear-training/quizzes/questions/{quizId}
        if (preg_match('#ear-training/quizzes/questions/(\d+)#', $path, $m)) {
            return ['ear_training', (int) $m[1]];
        }

        // Match: api/ear-training/levels
        if (preg_match('#ear-training/levels$#', $path)) {
            return ['ear_training', null];
        }

        // Match: api/ear-training/next-question or previous-question
        if (preg_match('#ear-training/(next|previous)-question#', $path)) {
            return ['ear_training', null];
        }

        // Match: api/ear-training/tonic-root-hint/{questionId}
        if (preg_match('#ear-training/tonic-root-hint/(\d+)#', $path, $m)) {
            return ['ear_training', (int) $m[1]];
        }

        // Match: api/ear-training/level-complete/{levelId}
        if (preg_match('#ear-training/level-complete/(\d+)#', $path, $m)) {
            return ['ear_training', (int) $m[1]];
        }

        // Match: api/quiz/by-learning/{learning_id}
        if (preg_match('#quiz/by-learning/(\d+)#', $path, $m)) {
            return ['quiz', (int) $m[1]];
        }

        // Match: api/quiz/check-answer
        if (preg_match('#quiz/check-answer#', $path)) {
            return ['quiz', null];
        }

        // Match: api/ear-training/submit/{quizId}
        if (preg_match('#ear-training/submit/(\d+)#', $path, $m)) {
            return ['ear_training', (int) $m[1]];
        }

        // Match: api/quiz/review/{attempt_id}
        if (preg_match('#quiz/review/(\d+)#', $path, $m)) {
            return ['quiz', (int) $m[1]];
        }

        // Match: api/quiz/review-by-learning/{learning_id}
        if (preg_match('#quiz/review-by-learning/(\d+)#', $path, $m)) {
            return ['quiz', (int) $m[1]];
        }

        // Match: api/quiz/attempt-details/{id}
        if (preg_match('#quiz/attempt-details/(\d+)#', $path, $m)) {
            return ['quiz', (int) $m[1]];
        }

        // Match: api/quiz/retry/{learning_id}
        if (preg_match('#quiz/retry/(\d+)#', $path, $m)) {
            return ['quiz', (int) $m[1]];
        }

        // Match: api/quiz/submit/{learning_id}
        if (preg_match('#quiz/submit/(\d+)#', $path, $m)) {
            return ['quiz', (int) $m[1]];
        }

        return [null, null];
    }
}
