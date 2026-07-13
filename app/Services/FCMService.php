<?php

namespace App\Services;

use Kreait\Laravel\Firebase\Facades\Firebase;

/**
 * Service for sending Firebase Cloud Messaging push notifications.
 *
 * Provides a simple interface for sending notifications to individual
 * device tokens with custom data payloads.
 */
class FCMService
{
    /**
     * Send a push notification to a single device token.
     *
     * @param  string  $token  Firebase device token
     * @param  string  $title  Notification title
     * @param  string  $body  Notification body text
     * @param  array  $data  Optional custom data payload (will be cast to string values)
     */
    public function sendMessage($token, $title, $body, $data = [])
    {
        $data = collect($data)
            ->mapWithKeys(fn ($value, $key) => [(string) $key => is_scalar($value) ? (string) $value : json_encode($value)])
            ->all();

        $message = [
            'token' => $token,
            'notification' => [
                'title' => $title,
                'body' => $body,
            ],
            'data' => array_merge($data, [
                'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
            ]),
        ];

        Firebase::messaging()->send($message);
    }
}
