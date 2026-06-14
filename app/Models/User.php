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

    public function getAvatarUrlAttribute(): string
    {
        // DB contains FULL URL
        if (!empty($this->avatar)) {
            return $this->avatar;
        }

        // Default avatar FULL URL
        return url('frontend/default-avatar-profile.jpg');
    }

    public function hasActiveSubscription(): bool
    {
        return (bool) $this->is_subscribed;
    }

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
}
