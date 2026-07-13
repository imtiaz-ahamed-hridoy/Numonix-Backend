<?php

namespace App\Http\Controllers\API\Subscription;

use App\Http\Controllers\Controller;
use App\Services\RevenueCatWebhookService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Handles RevenueCat server-to-server webhooks.
 *
 * Configure in RevenueCat dashboard → Integrations → Webhooks:
 *   URL: https://your-domain.com/api/webhooks/revenuecat
 *   Authorization Header: Bearer {REVENUECAT_WEBHOOK_SECRET}
 *
 * @see https://www.revenuecat.com/docs/integrations/webhooks
 */
class RevenueCatWebhookController extends Controller
{
    use ApiResponse;

    private RevenueCatWebhookService $webhookService;

    public function __construct(RevenueCatWebhookService $webhookService)
    {
        $this->webhookService = $webhookService;
    }

    /**
     * POST /api/webhooks/revenuecat
     */
    public function handle(Request $request)
    {
        // Validate webhook secret
        $authHeader = $request->header('Authorization');
        if (! $this->webhookService->verifyAuthorization($authHeader)) {
            Log::warning('RevenueCat webhook: invalid authorization', [
                'ip' => $request->ip(),
            ]);

            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $payload = $request->all();
        $event = $payload['event'] ?? [];
        $eventType = $event['type'] ?? null;

        Log::info('RevenueCat webhook received', [
            'type' => $eventType,
            'app_user_id' => $event['app_user_id'] ?? null,
        ]);

        if (! $eventType) {
            return response()->json(['message' => 'No event type'], 400);
        }

        $appUserId = $event['app_user_id'] ?? null;
        if (! $appUserId) {
            Log::warning('RevenueCat webhook: missing app_user_id');

            return response()->json(['message' => 'Missing app_user_id'], 400);
        }

        $user = $this->webhookService->findUser($appUserId);

        if (! $user) {
            Log::warning('RevenueCat webhook: user not found', ['app_user_id' => $appUserId]);

            return response()->json(['message' => 'User not found'], 200);
        }

        $this->webhookService->processEvent($eventType, $user, $event);

        return response()->json(['message' => 'Webhook processed'], 200);
    }
}
