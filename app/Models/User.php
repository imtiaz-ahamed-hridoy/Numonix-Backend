<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasApiTokens, LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty();
    }

    protected $fillable = [
        'name',
        'email',
        'phone',
        'dob',
        'avatar',
        'password',
        'socialite_id',
        'socialite_provider',
        'socialite_token',
        'socialite_refresh_token',
        'socialite_expires_at',
        'is_age_verified',
        'role',
        'status',
        'is_subscribed',
        'subscription_tier',
        'rc_customer_id',
        'rc_entitlement',
        'plan_name',
        'next_billing_date',
        'is_online',
        'is_agree',
        'reset_code',
        'reset_code_expires_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'reset_code',
        'reset_code_expires_at',
        'created_at',
        'updated_at',
    ];

    protected $casts = [
        'is_online'             => 'boolean',
        'is_agree'              => 'boolean',
        'is_subscribed'         => 'boolean',
        'dob'                   => 'date',
        'next_billing_date'     => 'date',
        'email_verified_at'     => 'datetime',
        'reset_code_expires_at' => 'datetime',
        'password'              => 'hashed',
    ];

    // If you want a computed avatar URL, keep this:
    protected $appends = ['avatar_url'];

    public function getAvatarUrlAttribute(): ?string
    {
        if (empty($this->avatar)) {
            return null;
        }

        // Social login avatars or legacy full URLs — return as-is
        if (str_starts_with($this->avatar, 'http')) {
            return $this->avatar;
        }

        // Relative path (new format) — build full URL via Storage disk
        return \Illuminate\Support\Facades\Storage::disk('public')->url($this->avatar);
    }

    /* ------------------------------------------------------------------
     * Subscription helpers
     * ----------------------------------------------------------------*/

    /**
     * Check if the user has any active (paid) subscription.
     */
    public function hasActiveSubscription(): bool
    {
        return $this->getSubscriptionTier() !== 'free';
    }

    /**
     * Return the resolved subscription tier.
     * Falls back to legacy `is_subscribed` boolean for backward compatibility.
     */
    public function getSubscriptionTier(): string
    {
        // Prefer the explicit tier column when set
        if (!empty($this->subscription_tier) && $this->subscription_tier !== 'free') {
            return $this->subscription_tier;
        }

        // Legacy fallback: old `is_subscribed` boolean → treat as tier_1
        if ((bool) $this->is_subscribed) {
            return 'tier_1';
        }

        return 'free';
    }

    /**
     * Check if the user's subscription is at least the given tier.
     */
    public function hasTier(string $requiredTier): bool
    {
        $hierarchy = ['free' => 0, 'tier_1' => 1, 'tier_2' => 2];
        $current = $hierarchy[$this->getSubscriptionTier()] ?? 0;
        $required = $hierarchy[$requiredTier] ?? 0;

        return $current >= $required;
    }

    /* ------------------------------------------------------------------
     * Relationships
     * ----------------------------------------------------------------*/

    public function notificationSettings()
    {
        return $this->hasOne(UserNotificationSetting::class);
    }

    public function firebaseTokens()
    {
        return $this->hasMany(FirebaseToken::class);
    }

    public function cookieSetting()
    {
        return $this->hasOne(UserCookieSetting::class);
    }

    public function preferences()
    {
        return $this->hasMany(UserPreference::class);
    }

    public function learningProgress()
    {
        return $this->hasMany(LearningUserProgress::class);
    }
}
