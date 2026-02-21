<?php

namespace App\Http\Controllers\API\Notification;

use Illuminate\Http\{JsonResponse, Request};
use App\Http\Controllers\Controller;
use App\Models\UserNotificationSetting;
use App\Traits\ApiResponse;

class NotificationSettingsController extends Controller
{
    use ApiResponse;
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

        return $this->success('Notification settings retrieved successfully.', [
            'email_notifications' => (bool) $settings->email_notifications,
            'push_notifications'  => (bool) $settings->push_notifications,
        ]);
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

        return $this->success('Notification settings updated successfully.', [
            'email_notifications' => (bool) $settings->email_notifications,
            'push_notifications'  => (bool) $settings->push_notifications,
        ]);
    }
}
