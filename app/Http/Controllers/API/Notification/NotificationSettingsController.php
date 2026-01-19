<?php

namespace App\Http\Controllers\Api\Notification;

use Illuminate\Http\{JsonResponse, Request};
use App\Http\Controllers\Controller;
use App\Models\UserNotificationSetting;

class NotificationSettingsController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();

        $settings = UserNotificationSetting::firstOrCreate(
            ['user_id' => $user->id],
            [
                'email_notifications' => true,
                'push_notifications'  => true,
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Notification settings retrieved successfully.',
            'data' => [
                'email_notifications' => (bool) $settings->email_notifications,
                'push_notifications'  => (bool) $settings->push_notifications,
            ],
        ], 200);
    }

    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email_notifications' => ['sometimes', 'boolean'],
            'push_notifications'  => ['sometimes', 'boolean'],
        ]);

        $user = $request->user();

        $settings = UserNotificationSetting::firstOrCreate(
            ['user_id' => $user->id],
            [
                'email_notifications' => true,
                'push_notifications'  => true,
            ]
        );

        $settings->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Notification settings updated successfully.',
            'data' => [
                'email_notifications' => (bool) $settings->email_notifications,
                'push_notifications'  => (bool) $settings->push_notifications,
            ],
        ], 200);
    }
}
