<?php

namespace App\Services\Auth;

use App\Jobs\UserDataExportJob;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProfileService
{
    use ApiResponse;

    /* ------------------------------------------------------------------
     * GET /profile — Main profile page (matches Frame.png)
     * ----------------------------------------------------------------*/
    public function profilePayload(User $user): array
    {
        $user = $user->fresh();

        $isSubscribed = (bool) ($user->is_subscribed ?? false);

        $unlockBanner = $isSubscribed
            ? null
            : [
                'title'       => 'Unlock Full Access',
                'description' => 'Unlock the full learning path, composition tools, and ear training.',
            ];

        return [
            'show_unlock_banner' => !$isSubscribed,
            'unlock_banner'      => $unlockBanner,
            'user' => [
                'id'         => $user->id,
                'name'       => $user->name,
                'email'      => $user->email,
                'phone'      => $user->phone,
                'dob'        => $user->dob,
                'avatar_url' => $user->avatar_url,
                'tier'       => $user->plan_name ?? 'Tier 1',
            ],
            'membership' => [
                'current_plan'      => $user->plan_name ?? 'Tier 1',
                'next_billing_date' => $user->next_billing_date ?? null,
                'is_subscribed'     => (bool) ($user->is_subscribed ?? false),
            ],
            'sections' => [
                [
                    'key'   => 'account',
                    'label' => 'ACCOUNT',
                    'items' => [
                        ['key' => 'edit_profile',   'label' => 'Edit Profile',   'description' => 'Name, email, photo',          'api_endpoint' => '/profile/details',              'method' => 'POST'],
                        ['key' => 'manage_account', 'label' => 'Manage Account', 'description' => 'Membership, data, privacy',   'api_endpoint' => '/profile/manage-account',       'method' => 'GET'],
                        ['key' => 'notifications',  'label' => 'Notifications',  'description' => 'Email and push preferences',  'api_endpoint' => '/notification-settings-show',   'method' => 'GET'],
                    ],
                ],
                [
                    'key'   => 'support',
                    'label' => 'SUPPORT',
                    'items' => [
                        ['key' => 'help_support', 'label' => 'Help & Support', 'description' => 'Contact, bug reports, feedback', 'api_endpoint' => '/support/contact', 'method' => 'POST'],
                    ],
                ],
                [
                    'key'   => 'other',
                    'label' => 'OTHER',
                    'items' => [
                        ['key' => 'rate_app', 'label' => 'Rate the App', 'description' => null, 'api_endpoint' => null,             'method' => null],
                        ['key' => 'logout',   'label' => 'Log Out',      'description' => null, 'api_endpoint' => '/logout',    'method' => 'POST'],
                    ],
                ],
            ],
        ];
    }

    /* ------------------------------------------------------------------
     * GET /profile/manage-account (matches 390w light-2, light-6, etc.)
     * ----------------------------------------------------------------*/
    public function manageAccountPayload(User $user): array
    {
        $user = $user->fresh();

        return [
            'personal_information' => [
                'id'         => $user->id,
                'name'       => $user->name,
                'email'      => $user->email,
                'phone'      => $user->phone,
                'dob'        => $user->dob,
                'avatar_url' => $user->avatar_url,
                'tier'       => $user->plan_name ?? 'Tier 1',
                'actions'    => [
                    ['key' => 'edit_profile',    'label' => 'Edit Profile',    'api_endpoint' => '/profile/details',        'method' => 'POST'],
                    ['key' => 'change_password', 'label' => 'Change Password', 'api_endpoint' => '/profile/change-password', 'method' => 'POST'],
                ],
            ],
            'membership' => [
                'current_plan'      => $user->plan_name ?? 'Tier 1',
                'next_billing_date' => $user->next_billing_date ?? null,
                'is_subscribed'     => (bool) ($user->is_subscribed ?? false),
            ],
            'data_privacy' => [
                ['key' => 'download_my_data', 'label' => 'Download My Data',  'api_endpoint' => '/profile/download-my-data', 'method' => 'POST'],
                ['key' => 'delete_account',   'label' => 'Delete Account',    'api_endpoint' => '/profile/delete-account',   'method' => 'POST'],
                ['key' => 'privacy_policy',   'label' => 'Privacy Policy',    'api_endpoint' => '/cms/privacy-policy',       'method' => 'GET'],
            ],
        ];
    }

    /* ------------------------------------------------------------------
     * POST /profile/details — Edit Profile (matches 390w light-1.png)
     * Returns slim user fields only, NOT the full manage-account payload.
     * ----------------------------------------------------------------*/
    public function updateProfile(User $user, array $data, ?UploadedFile $avatar = null)
    {
        DB::beginTransaction();

        try {
            // Update non-file fields
            $user->update(collect($data)->except('avatar')->toArray());

            // If avatar uploaded, replace it
            if ($avatar) {
                // 1) delete old avatar file
                $this->deleteOldAvatar($user->avatar);

                // 2) store new avatar to public disk
                $ext = strtolower($avatar->getClientOriginalExtension() ?: 'png');
                $filename = time() . '_' . Str::random(16) . '.' . $ext;

                // storeAs returns relative path like: uploads/avatar/xxx.png
                $relativePath = $avatar->storeAs('uploads/avatar', $filename, ['disk' => 'public', 'visibility' => 'public']);

                // 3) save RELATIVE PATH in DB (full URL built dynamically by accessor)
                $user->avatar = $relativePath;
                $user->save();
            }

            DB::commit();

            // Return slim payload matching the Edit Profile UI
            return $this->ok('Profile updated successfully', [
                'id'         => $user->id,
                'name'       => $user->name,
                'email'      => $user->email,
                'phone'      => $user->phone,
                'dob'        => optional($user->dob)->format('Y-m-d'),
                'avatar_url' => $user->avatar_url,
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return $this->error($e->getMessage(), 500);
        }
    }

    /* ------------------------------------------------------------------
     * POST /profile/change-password (matches 390w light-3.png)
     * Returns simple success message — no heavy payload.
     * ----------------------------------------------------------------*/
    public function changePassword(User $user, string $oldPassword, string $newPassword)
    {
        if (!Hash::check($oldPassword, $user->password)) {
            return $this->error('Incorrect current password', 422);
        }

        if (Hash::check($newPassword, $user->password)) {
            return $this->error('New password cannot be the same as current password', 422);
        }

        $user->password = Hash::make($newPassword);
        $user->save();

        return $this->ok('Password changed successfully');
    }

    /* ------------------------------------------------------------------
     * POST /profile/delete-account (matches 390w light-7.png dialog)
     * Returns clean success message — Flutter pops to login.
     * ----------------------------------------------------------------*/
    public function deleteAccount(User $user)
    {
        DB::beginTransaction();

        try {
            // delete avatar file if exists
            $this->deleteOldAvatar($user->avatar);

            // revoke tokens
            if (method_exists($user, 'tokens')) {
                $user->tokens()->delete();
            }

            $user->delete();

            DB::commit();

            return $this->ok('Account deleted successfully');
        } catch (\Throwable $e) {
            DB::rollBack();
            return $this->error($e->getMessage(), 500);
        }
    }

    /* ------------------------------------------------------------------
     * POST /profile/download-my-data (matches 390w light-8, light-9, Frame-1, Frame-2)
     * Dispatches background job, returns immediate toast message.
     * ----------------------------------------------------------------*/
    public function requestDataDownload(User $user)
    {
        UserDataExportJob::dispatch($user);

        return $this->ok('Your data is being prepared. Check your email shortly.');
    }

    /* ------------------------------------------------------------------
     * Helper — delete an old avatar from the public disk.
     * Handles both relative paths (new) and full URLs (legacy).
     * ----------------------------------------------------------------*/
    private function deleteOldAvatar(?string $avatar): void
    {
        if (!$avatar) return;

        // If it's a relative path (new format), delete directly
        if (!str_starts_with($avatar, 'http')) {
            if (Storage::disk('public')->exists($avatar)) {
                Storage::disk('public')->delete($avatar);
            }
            return;
        }

        // Legacy: full URL — extract disk path from /storage/ prefix
        $path = parse_url($avatar, PHP_URL_PATH) ?: '';
        $path = ltrim($path, '/');

        if (str_starts_with($path, 'storage/')) {
            $diskPath = substr($path, strlen('storage/'));
            if ($diskPath && Storage::disk('public')->exists($diskPath)) {
                Storage::disk('public')->delete($diskPath);
            }
        }
    }
}
