<?php

namespace App\Http\Controllers\API\Preferences;

use App\Http\Controllers\Controller;
use App\Models\UserPreference;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PreferencesController extends Controller
{
    use ApiResponse;

    /**
     * GET /api/preferences
     *
     * Returns all stored preferences for the authenticated user.
     */
    public function index()
    {
        $user = Auth::user();

        $preferences = UserPreference::where('user_id', $user->id)
            ->pluck('value', 'key')
            ->toArray();

        return $this->success('Preferences fetched successfully.', [
            'preferences' => $preferences,
        ]);
    }

    /**
     * POST /api/preferences
     *
     * Bulk upsert preferences.
     * Request body: { "preferences": { "bpm": "120", "hierarchical_view": "tree", ... } }
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'preferences'   => 'required|array',
            'preferences.*' => 'nullable|string|max:1000',
        ]);

        $user = Auth::user();

        foreach ($validated['preferences'] as $key => $value) {
            if (!is_string($key) || empty($key)) {
                continue;
            }

            UserPreference::updateOrCreate(
                [
                    'user_id' => $user->id,
                    'key'     => $key,
                ],
                [
                    'value' => $value,
                ]
            );
        }

        // Return all preferences after update
        $preferences = UserPreference::where('user_id', $user->id)
            ->pluck('value', 'key')
            ->toArray();

        return $this->success('Preferences saved successfully.', [
            'preferences' => $preferences,
        ]);
    }
}
