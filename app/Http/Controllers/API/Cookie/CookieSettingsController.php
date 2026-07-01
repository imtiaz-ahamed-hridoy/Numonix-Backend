<?php

namespace App\Http\Controllers\API\Cookie;

use App\Http\Controllers\Controller;
use App\Models\UserCookieSetting;
use App\Services\GuestFingerprintService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CookieSettingsController extends Controller
{
    use ApiResponse;

    private GuestFingerprintService $fingerprintService;

    public function __construct(GuestFingerprintService $fingerprintService)
    {
        $this->fingerprintService = $fingerprintService;
    }

    /**
     * Cookie setting definitions matching Flutter UI (390w light-5.png).
     */
    private const SETTING_DEFINITIONS = [
        [
            'key'          => 'essential_cookies',
            'label'        => 'Essential Cookies',
            'description'  => 'Required for the app to function. Cannot be disabled.',
            'is_required'  => true,
            'is_toggleable' => false,
        ],
        [
            'key'          => 'analytics_cookies',
            'label'        => 'Analytics Cookies',
            'description'  => 'Help us understand how you use the app so we can improve it.',
            'is_required'  => false,
            'is_toggleable' => true,
        ],
    ];

    /**
     * Quick-select presets shown as buttons in the Flutter UI.
     */
    private const AVAILABLE_PRESETS = [
        ['key' => 'essential_only', 'label' => 'Essential Only', 'api_endpoint' => '/cookie-settings-update', 'method' => 'POST'],
        ['key' => 'accept_all',     'label' => 'Accept All',    'api_endpoint' => '/cookie-settings-update', 'method' => 'POST'],
    ];

    /**
     * GET /api/cookie-settings-show
     *
     * Works for both guests (no token) and authenticated users.
     */
    public function show(Request $request): JsonResponse
    {
        $settings = $this->getOrCreateSettings($request);

        return $this->success('Cookie settings retrieved successfully.', [
            'description'       => 'NumoniX uses cookies and similar technologies to operate the app, understand usage, and personalise your experience.',
            'update_endpoint'   => '/cookie-settings-update',
            'update_method'     => 'POST',
            'settings'          => $this->formatSettings($settings),
            'available_presets' => self::AVAILABLE_PRESETS,
            'save_button'       => ['label' => 'Save My Preferences', 'api_endpoint' => '/cookie-settings-update', 'method' => 'POST'],
            'footer_note'       => 'You can update your preferences at any time. See our Privacy Policy for more information.',
        ]);
    }

    /**
     * POST /api/cookie-settings-update
     *
     * Accepts either individual toggles OR a preset shortcut:
     *   { "analytics_cookies": true }
     *   { "preset": "essential_only" }
     *   { "preset": "accept_all" }
     *
     * Works for both guests (no token) and authenticated users.
     */
    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'analytics_cookies' => ['sometimes', 'boolean'],
            'preset'            => ['sometimes', 'string', 'in:essential_only,accept_all'],
        ]);

        $settings = $this->getOrCreateSettings($request);

        // Handle preset shortcuts from the UI buttons
        if (!empty($validated['preset'])) {
            $analyticsValue = $validated['preset'] === 'accept_all';
            $settings->update([
                'essential_cookies'  => true,
                'analytics_cookies'  => $analyticsValue,
            ]);
        } else {
            $settings->update(
                collect($validated)->except('preset')->toArray() + ['essential_cookies' => true]
            );
        }

        $settings->refresh();

        return $this->success('Cookie settings updated successfully.', [
            'settings'          => $this->formatSettings($settings),
            'available_presets' => self::AVAILABLE_PRESETS,
        ]);
    }

    /**
     * Get or create the cookie settings row for the current user or guest.
     *
     * - Authenticated user  → keyed by user_id
     * - Guest               → keyed by guest_fingerprint from the middleware-validated device
     */
    private function getOrCreateSettings(Request $request): UserCookieSetting
    {
        // Try optional Sanctum auth — returns null for guests
        $user = auth('sanctum')->user();

        if ($user) {
            // Authenticated user: find/create by user_id
            return UserCookieSetting::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'essential_cookies' => true,
                    'analytics_cookies' => true,
                ]
            );
        }

        // Guest: use the middleware-validated guest device
        // The validate.guest.headers middleware attaches the resolved
        // GuestDevice to $request->_guest_device. Use it directly.
        $guestDevice = $request->input('_guest_device');

        if ($guestDevice) {
            $fingerprint = $this->fingerprintService->compute(
                $guestDevice->device_id,
                $guestDevice->token
            );

            return UserCookieSetting::firstOrCreate(
                ['guest_fingerprint' => $fingerprint],
                [
                    'user_id'           => null,
                    'essential_cookies' => true,
                    'analytics_cookies' => true,
                ]
            );
        }

        // No guest device and no authenticated user — create a record
        // without any guest_fingerprint (should never happen behind the middleware)
        return UserCookieSetting::firstOrCreate(
            ['user_id' => null, 'guest_fingerprint' => null],
            [
                'essential_cookies' => true,
                'analytics_cookies' => true,
            ]
        );
    }

    /**
     * Map the DB record onto the structured array the Flutter UI expects.
     */
    private function formatSettings(UserCookieSetting $settings): array
    {
        return collect(self::SETTING_DEFINITIONS)->map(function ($def) use ($settings) {
            return [
                'key'           => $def['key'],
                'label'         => $def['label'],
                'description'   => $def['description'],
                'value'         => (bool) $settings->{$def['key']},
                'is_required'   => $def['is_required'],
                'is_toggleable' => $def['is_toggleable'],
                'api_endpoint'  => $def['is_toggleable'] ? '/cookie-settings-update' : null,
                'method'        => $def['is_toggleable'] ? 'POST' : null,
                'param_key'     => $def['key'],
            ];
        })->values()->toArray();
    }
}
