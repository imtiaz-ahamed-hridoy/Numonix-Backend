<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Validates incoming Paddle Billing v2 webhook requests before dispatching to Cashier.
 *
 * Security guarantee:
 * - In production/staging environments, refuses all webhook requests if
 *   PADDLE_WEBHOOK_SECRET is not configured (fail-closed) so Cashier's
 *   VerifyWebhookSignature middleware cannot be bypassed accidentally.
 * - Rejects malformed or empty payloads with HTTP 400.
 */
class ValidatePaddleWebhookPayload
{
    public function handle(Request $request, Closure $next): Response
    {
        if (app()->environment(['production', 'staging']) && empty(config('cashier.webhook_secret'))) {
            Log::critical('Rejected Paddle webhook: PADDLE_WEBHOOK_SECRET is not configured in ' . app()->environment());

            return response()->json([
                'status'  => false,
                'message' => 'Paddle webhook verification is not configured on this environment.',
            ], 503);
        }

        $rawBody = $request->getContent();

        if (empty($rawBody)) {
            return response()->json([
                'status'  => false,
                'message' => 'Invalid Paddle webhook payload: empty request body.',
            ], 400);
        }

        $payload = json_decode($rawBody, true);

        if (! is_array($payload)) {
            return response()->json([
                'status'  => false,
                'message' => 'Invalid Paddle webhook payload: not valid JSON.',
            ], 400);
        }

        if (! array_key_exists('event_type', $payload)) {
            return response()->json([
                'status'  => false,
                'message' => 'Invalid Paddle webhook payload: missing event_type.',
            ], 400);
        }

        if (! is_string($payload['event_type']) || empty(trim($payload['event_type']))) {
            return response()->json([
                'status'  => false,
                'message' => 'Invalid Paddle webhook payload: event_type must be a non-empty string.',
            ], 400);
        }

        return $next($request);
    }
}
