<?php

namespace App\Http\Controllers\API\Cookie;

use App\Http\Controllers\Controller;
use App\Models\UserCookieSetting;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CookieSettingsController extends Controller
{
    use ApiResponse;

    public function show(Request $request): JsonResponse
    {
        $settings = $this->settings($request);

        return $this->success('Cookie settings retrieved successfully.', [
            'essential_cookies' => true,
            'analytics_cookies' => (bool) $settings->analytics_cookies,
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'analytics_cookies' => ['sometimes', 'boolean'],
        ]);

        $settings = $this->settings($request);
        $settings->update($validated + ['essential_cookies' => true]);

        return $this->success('Cookie settings updated successfully.', [
            'essential_cookies' => true,
            'analytics_cookies' => (bool) $settings->analytics_cookies,
        ]);
    }

    private function settings(Request $request): UserCookieSetting
    {
        return UserCookieSetting::firstOrCreate(
            ['user_id' => $request->user()->id],
            [
                'essential_cookies' => true,
                'analytics_cookies' => true,
            ]
        );
    }
}
