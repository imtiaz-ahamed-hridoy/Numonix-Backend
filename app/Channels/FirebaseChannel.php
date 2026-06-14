<?php

namespace App\Channels;

use App\Services\FCMService;
use Illuminate\Notifications\Notification;

class FirebaseChannel
{
    protected $fcmService;

    public function __construct(FCMService $fcmService)
    {
        $this->fcmService = $fcmService;
    }

    public function send($notifiable, Notification $notification)
    {
        // 1. Check Global Push Setting
        $settings = $notifiable->notificationSettings;

        if (!$settings || !$settings->push_notifications) {
            return;
        }

        if (!method_exists($notification, 'toFirebase')) {
            return;
        }

        /** @var \App\Notifications\AppNotification $notification */
        $message = $notification->toFirebase($notifiable);

        if (!$message || !isset($message['title'], $message['body'])) {
            return;
        }

        // 2. Multi-device Support: Loop through all registered tokens
        $tokens = $notifiable->firebaseTokens()->pluck('token');

        if ($tokens->isEmpty()) {
            return;
        }

        foreach ($tokens as $token) {
            try {
                $this->fcmService->sendMessage(
                    $token,
                    $message['title'],
                    $message['body'],
                    $message['data'] ?? []
                );
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error("FCM Send Error for User {$notifiable->id}: " . $e->getMessage());
            }
        }
    }
}
