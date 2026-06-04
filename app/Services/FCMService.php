<?php

namespace App\Services;

use Kreait\Laravel\Firebase\Facades\Firebase;

class FCMService
{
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
