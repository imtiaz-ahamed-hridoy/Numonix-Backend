<?php

namespace App\Models;

use Laravel\Sanctum\HasApiTokens;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasApiTokens, LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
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
        'is_online' => 'boolean',
        'is_agree'  => 'boolean',
        'dob'       => 'date',
        'email_verified_at' => 'datetime',
        'reset_code_expires_at' => 'datetime',
        'password'  => 'hashed',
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

    public function notificationSetting()
    {
        return $this->hasOne(UserNotificationSetting::class);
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
