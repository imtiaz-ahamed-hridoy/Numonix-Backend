<?php

namespace App\Services\Auth;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{DB, Hash, Storage};
use Illuminate\Support\Str;
use App\Models\{DynamicPage, User};
use App\Traits\ApiResponse;
use Stripe\Subscription;

class ProfileService
{
    use ApiResponse;

    public function manageAccountPayload(User $user): array
    {
        $user = $user->fresh();
        $dynamicPage = DynamicPage::where('status', 'Active')->where('page_slug', 'privacy-policy')->first();

        return [
            'personal_information' => [
                'id'        => $user->id,
                'name'      => $user->name,
                'email'     => $user->email,
                'phone'     => $user->phone,
                'dob'       => optional($user->dob)->format('Y-m-d'),
                'role'      => $user->role,
                'status'    => $user->status,
                'is_online' => (bool) $user->is_online,

                // Always FULL URL
                'avatar_url' => $user->avatar_url,


            ],


            // Placeholder until you connect billing/subscription tables
            'subscription_status' => [
                'current_plan'      => $user->plan_name ?? 'Tier 1',
                'next_billing_date' => $user->next_billing_date ?? null,
                'is_active'         => (bool) ($user->is_subscribed ?? true),
            ],

            'data_privacy' => [
                'download_my_data_url' => '/download-my-data',
                'privacy_policy_url'   => $dynamicPage ? $dynamicPage : '/privacy-policy',
            ],
        ];
    }

    public function updateProfile(User $user, array $data, ?UploadedFile $avatar = null)
    {
        DB::beginTransaction();

        try {
            // Update non-file fields
            $user->update(collect($data)->except('avatar')->toArray());

            // If avatar uploaded, replace it
            if ($avatar) {
                // 1) delete old avatar file (if DB had full URL)
                $this->deletePublicFileFromFullUrl($user->avatar);

                // 2) store new avatar to public disk (storage/app/public/uploads/avatar)
                $ext = strtolower($avatar->getClientOriginalExtension() ?: 'png');
                $filename = time() . '_' . Str::random(16) . '.' . $ext;

                // storeAs returns relative path like: uploads/avatar/xxx.png
                $relativePath = $avatar->storeAs('uploads/avatar', $filename, 'public');

                // 3) save FULL URL in DB
                $user->avatar = url('storage/' . ltrim($relativePath, '/'));
                $user->save();
            }

            DB::commit();

            return $this->ok('Profile updated successfully', $this->manageAccountPayload($user), 200);
        } catch (\Throwable $e) {
            DB::rollBack();
            return $this->error($e->getMessage(), 500);
        }
    }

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

        return $this->ok('Password changed successfully', $this->manageAccountPayload($user), 200);
    }

    public function deleteAccount(User $user, string $password)
    {
        if (!Hash::check($password, $user->password)) {
            return $this->error('Incorrect password', 422);
        }

        DB::beginTransaction();

        try {
            // delete avatar file if exists
            $this->deletePublicFileFromFullUrl($user->avatar);

            // revoke tokens
            if (method_exists($user, 'tokens')) {
                $user->tokens()->delete();
            }

            $user->delete();

            DB::commit();

            return $this->ok('Account deleted successfully', [], 200);
        } catch (\Throwable $e) {
            DB::rollBack();
            return $this->error($e->getMessage(), 500);
        }
    }

    /**
     * Deletes a file from storage/app/public by accepting either:
     * - FULL URL (https://domain.com/storage/uploads/avatar/x.png)
     * - null/empty
     */
    private function deletePublicFileFromFullUrl(?string $fullUrl): void
    {
        if (!$fullUrl) return;

        // Only delete if it's a /storage/ URL we control
        $path = parse_url($fullUrl, PHP_URL_PATH) ?: '';
        $path = ltrim($path, '/'); // storage/uploads/avatar/x.png

        if (!str_starts_with($path, 'storage/')) {
            return;
        }

        // Convert to disk path: uploads/avatar/x.png
        $diskPath = substr($path, strlen('storage/'));

        if ($diskPath) {
            Storage::disk('public')->delete($diskPath);
        }
    }
}
