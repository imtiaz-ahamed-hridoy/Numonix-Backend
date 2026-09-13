<?php

namespace App\Listeners;

use App\Models\User;
use App\Models\EmailLog;
use App\Mail\FounderConversionWelcomeEmail;
use App\Services\PaddleService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Laravel\Paddle\Events\WebhookReceived;

class PaddleWebhookListener
{
    protected PaddleService $paddleService;

    public function __construct(PaddleService $paddleService)
    {
        $this->paddleService = $paddleService;
    }

    public function handle(WebhookReceived $event)
    {
        $payload = $event->payload;
        $eventType = $payload['event_type'] ?? null;

        Log::info("Paddle Webhook Received: {$eventType}", ['payload' => $payload]);

        if (!$eventType) return;

        switch ($eventType) {
            case 'subscription.created':
                $this->handleSubscriptionCreated($payload);
                break;
            case 'subscription.updated':
                $this->handleSubscriptionUpdated($payload);
                break;
            case 'subscription.canceled':
                $this->handleSubscriptionCancelled($payload);
                break;
            case 'subscription.past_due':
                $this->handleSubscriptionPastDue($payload);
                break;
            case 'transaction.completed':
                $this->handleTransactionCompleted($payload);
                break;
        }
    }

    protected function handleSubscriptionCreated(array $payload)
    {
        $customerId = $payload['data']['customer_id'] ?? null;
        $customData = $payload['data']['custom_data'] ?? [];
        $userId = $customData['user_id'] ?? null;

        $user = null;
        if ($customerId) {
            $user = User::where('paddle_id', $customerId)->first();
        }
        if (!$user && $userId) {
            $user = User::find($userId);
            if ($user && $customerId) {
                $user->paddle_id = $customerId;
            }
        }

        if ($user) {
            $user->is_subscribed = true;
            $user->subscription_tier = 'tier_2';
            $user->plan_name = 'Tier 2';
            $user->save();
        }
    }

    protected function handleSubscriptionUpdated(array $payload)
    {
        $customerId = $payload['data']['customer_id'] ?? null;
        $status = $payload['data']['status'] ?? null;
        $customData = $payload['data']['custom_data'] ?? [];
        $userId = $customData['user_id'] ?? null;

        if (!$status) return;

        $user = null;
        if ($customerId) {
            $user = User::where('paddle_id', $customerId)->first();
        }
        if (!$user && $userId) {
            $user = User::find($userId);
        }

        if ($user) {
            $user->subscription_tier = $this->paddleService->mapStatusToTier($status);
            $user->save();
        }
    }

    protected function handleSubscriptionCancelled(array $payload)
    {
        $customerId = $payload['data']['customer_id'] ?? null;
        $customData = $payload['data']['custom_data'] ?? [];
        $userId = $customData['user_id'] ?? null;

        $user = null;
        if ($customerId) {
            $user = User::where('paddle_id', $customerId)->first();
        }
        if (!$user && $userId) {
            $user = User::find($userId);
        }

        if ($user) {
            $user->is_subscribed = false;
            $user->subscription_tier = 'tier_1';
            $user->plan_name = null;
            // Per spec 3.15: Cancellation drops user to Free tier. The £24.99 checkout
            // link is cleared so it cannot be reused. We do NOT clear founder_converted_at
            // — that is a permanent historical record of when the founder paid.
            $user->founder_checkout_link = null;
            $user->save();
        }
    }

    protected function handleSubscriptionPastDue(array $payload)
    {
        $customerId = $payload['data']['customer_id'] ?? null;
        if (!$customerId) return;

        Log::warning("Subscription past due for customer: {$customerId}");
    }

    protected function handleTransactionCompleted(array $payload)
    {
        $customerId = $payload['data']['customer_id'] ?? null;
        $customData = $payload['data']['custom_data'] ?? [];
        $userId = $customData['user_id'] ?? null;

        // Check if custom_data flags it as founder offer, or if price id matches
        $isFounderOffer = !empty($customData['is_founder_offer']);

        if (!$isFounderOffer) {
            $items = $payload['data']['items'] ?? [];
            $founderPriceId = config('cashier.founder_price_id');
            foreach ($items as $item) {
                if (isset($item['price']['id']) && $item['price']['id'] === $founderPriceId) {
                    $isFounderOffer = true;
                    break;
                }
            }
        }

        $user = null;
        if ($customerId) {
            $user = User::where('paddle_id', $customerId)->first();
        }
        if (!$user && $userId) {
            $user = User::find($userId);
            if ($user && $customerId) {
                $user->paddle_id = $customerId;
            }
        }

        if ($user && $isFounderOffer) {
            $alreadyConverted = $user->founder_converted_at !== null;

            $user->founder_converted_at = $user->founder_converted_at ?: now();
            $user->subscription_tier = 'tier_2';
            $user->is_subscribed = true;
            $user->plan_name = 'Tier 2 Founder';
            $user->save();

            // Send founder conversion welcome email only once (idempotent)
            if (!$alreadyConverted) {
                try {
                    $mailable = new FounderConversionWelcomeEmail($user);
                    Mail::to($user->email)->send($mailable);

                    EmailLog::create([
                        'user_id' => $user->id,
                        'type' => 'founder_conversion_welcome',
                        'status' => 'sent',
                        'sent_at' => now(),
                        'subject' => 'Welcome to the NumoniX Founder\'s Club!',
                        'body' => $mailable->render(),
                    ]);
                } catch (\Exception $e) {
                    Log::error("Failed sending FounderConversionWelcomeEmail to {$user->email}: " . $e->getMessage());
                }
            }
        }
    }
}
