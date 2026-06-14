<?php

namespace App\Http\Controllers\API\Notification;

use Illuminate\Http\{JsonResponse, Request};
use App\Http\Controllers\Controller;
use App\Models\UserNotificationSetting;
use App\Traits\ApiResponse;

class NotificationSettingsController extends Controller
{
    use ApiResponse;

    /**
     * Setting definitions matching the Flutter UI (390w light-4.png).
     * Each item carries key, label, description so the frontend renders dynamically.
     */
    private const SETTING_DEFINITIONS = [
        [
            'key'          => 'email_notifications',
            'label'        => 'Email Notifications',
            'description'  => 'Updates sent to your email',
            'is_toggleable' => true,
        ],
        [
            'key'          => 'push_notifications',
            'label'        => 'Push Notifications',
            'description'  => 'Alerts on your device',
            'is_toggleable' => true,
        ],
        [
            'key'          => 'lesson_updates',
            'label'        => 'Lesson Updates',
            'description'  => 'When new lessons are available',
            'is_toggleable' => true,
        ],
        [
            'key'          => 'practice_reminders',
            'label'        => 'Practice Reminders',
            'description'  => 'Daily streak reminders',
            'is_toggleable' => true,
        ],
    ];

    /**
     * GET /api/notification-settings-show
     */
    public function show(Request $request): JsonResponse
    {
        $settings = $this->getOrCreateSettings($request->user());

        return $this->success('Notification settings retrieved successfully.', [
            'update_endpoint' => '/notification-settings-update',
            'update_method'   => 'POST',
            'settings'        => $this->formatSettings($settings),
        ]);
    }

    /**
     * POST /api/notification-settings-update
     */
    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email_notifications' => ['sometimes', 'boolean'],
            'push_notifications'  => ['sometimes', 'boolean'],
            'lesson_updates'      => ['sometimes', 'boolean'],
            'practice_reminders'  => ['sometimes', 'boolean'],
        ]);

        $settings = $this->getOrCreateSettings($request->user());
        $settings->update($validated);
        $settings->refresh();

        return $this->success('Notification settings updated successfully.', [
            'update_endpoint' => '/notification-settings-update',
            'update_method'   => 'POST',
            'settings'        => $this->formatSettings($settings),
        ]);
    }

    /**
     * Get or create the notification settings row for a user.
     */
    private function getOrCreateSettings($user): UserNotificationSetting
    {
        return UserNotificationSetting::firstOrCreate(
            ['user_id' => $user->id],
            [
                'email_notifications' => true,
                'push_notifications'  => true,
                'lesson_updates'      => true,
                'practice_reminders'  => false,
            ]
        );
    }

    /**
     * Map the DB record onto the structured array the Flutter UI expects.
     */
    private function formatSettings(UserNotificationSetting $settings): array
    {
        return collect(self::SETTING_DEFINITIONS)->map(function ($def) use ($settings) {
            return [
                'key'           => $def['key'],
                'label'         => $def['label'],
                'description'   => $def['description'],
                'value'         => (bool) $settings->{$def['key']},
                'is_toggleable' => $def['is_toggleable'],
                'api_endpoint'  => '/notification-settings-update',
                'method'        => 'POST',
                'param_key'     => $def['key'],
            ];
        })->values()->toArray();
    }
}
