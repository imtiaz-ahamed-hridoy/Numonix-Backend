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
                'lesson_updates'      => true,
                'practice_reminders'  => false,
            ]
        );

        return $this->success('Notification settings retrieved successfully.', [
            'email_notifications' => (bool) $settings->email_notifications,
            'push_notifications'  => (bool) $settings->push_notifications,
            'lesson_updates'      => (bool) $settings->lesson_updates,
            'practice_reminders'  => (bool) $settings->practice_reminders,
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email_notifications' => ['sometimes', 'boolean'],
            'push_notifications'  => ['sometimes', 'boolean'],
            'lesson_updates'      => ['sometimes', 'boolean'],
            'practice_reminders'  => ['sometimes', 'boolean'],
        ]);

        $user = $request->user();

        $settings = UserNotificationSetting::firstOrCreate(
            ['user_id' => $user->id],
            [
                'email_notifications' => true,
                'push_notifications'  => true,
                'lesson_updates'      => true,
                'practice_reminders'  => false,
            ]
        );

        $settings->update($validated);

        return $this->success('Notification settings updated successfully.', [
            'email_notifications' => (bool) $settings->email_notifications,
            'push_notifications'  => (bool) $settings->push_notifications,
            'lesson_updates'      => (bool) $settings->lesson_updates,
            'practice_reminders'  => (bool) $settings->practice_reminders,
        ]);
    }
}
