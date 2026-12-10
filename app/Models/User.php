<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Laravel\Paddle\Billable;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasApiTokens, LogsActivity, Billable;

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
        'is_age_verified',
        'is_online',
        'is_agree',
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
        'next_billing_date'     => 'datetime',
        'email_verified_at'     => 'datetime',
        'reset_code_expires_at' => 'datetime',
        'password'              => 'hashed',
        'trial_ends_at'           => 'datetime',
        'is_founder'              => 'boolean',
        'founder_trial_ends_at'   => 'datetime',
        'founder_offer_expires_at'=> 'datetime',
        'founder_review_completed'=> 'boolean',
        'founder_day25_sent_at'   => 'datetime',
        'founder_day30_sent_at'   => 'datetime',
        'founder_converted_at'    => 'datetime',
        'founder_rate_revoked_at' => 'datetime',
        'founder_full_refund_approved_at' => 'datetime',
        'imported_at'             => 'datetime',
        'activated_at'            => 'datetime',
    ];

    // Avatar URL accessor: builds a full publicly accessible URL.
    protected $appends = ['avatar_url'];

    public function getAvatarUrlAttribute(): ?string
    {
        if (empty($this->avatar)) {
            return null;
        }

        // Social login avatars or any external URL - return as-is
        if (str_starts_with($this->avatar, 'http')) {
            return $this->avatar;
        }

        // Stored as relative path e.g. "uploads/avatar/xxx.png"
        // asset() -> APP_URL + '/' + path
        // -> https://api.numonix.app/uploads/avatar/xxx.png  ✓ (no symlink needed)
        $path = ltrim($this->avatar, '/');

        // Legacy: old Storage::disk records look like "uploads/avatar/xxx.png"
        // but were served via /storage/uploads/avatar/xxx.png.
        // Strip 'storage/' prefix so old DB records still resolve correctly.
        if (str_starts_with($path, 'storage/')) {
            $path = substr($path, strlen('storage/'));
        }

        return asset($path);
    }


    /* ------------------------------------------------------------------
     * Subscription helpers
     * ----------------------------------------------------------------*/

    /**
     * Check if the user has any active (paid) subscription.
     * Only tier_2+ are considered subscribed. tier_1 is treated as tier_1/guest.
     */
    public function hasActiveSubscription(): bool
    {
        if ($this->isFounderTrialActive()) {
            return true;
        }

        if ($this->is_founder && $this->founder_converted_at !== null && $this->founder_rate_revoked_at === null) {
            return true;
        }

        if (method_exists($this, 'subscribed') && $this->subscribed()) {
            return true;
        }

        return $this->hasTier('tier_2');
    }

    /**
     * Return the resolved subscription tier.
     *
     * Only 3 tiers exist: tier_1 (guest + tier_1), tier_2, tier_3.
     * Normalizes any null value to 'tier_1'.
     */
    public function getSubscriptionTier(): string
    {
        if ($this->isFounderTrialActive()) {
            return 'tier_3';
        }

        if ($this->is_founder && $this->founder_converted_at !== null && $this->founder_rate_revoked_at === null) {
            return 'tier_3';
        }

        if (method_exists($this, 'subscribed') && $this->subscribed()) {
            return $this->subscription_tier ?: 'tier_2';
        }

        // Expired unconverted founder drops to tier_1 (spec 3.15)
        if ($this->is_founder && ($this->founder_trial_ends_at === null || $this->founder_trial_ends_at->isPast())) {
            return 'tier_1';
        }

        if (!empty($this->subscription_tier)) {
            $parsed = \App\Enums\SubscriptionTier::tryFrom($this->subscription_tier);
            if ($parsed !== null) {
                return $parsed->value;
            }

            \Illuminate\Support\Facades\Log::warning('Corrupted subscription_tier on user model; normalizing to tier_1', [
                'user_id' => $this->id,
                'raw_tier' => $this->subscription_tier,
            ]);
        }

        return \App\Enums\SubscriptionTier::Foundation->value;
    }

    /**
     * Helper to check if founder is currently in active 30-day trial.
     */
    public function isFounderTrialActive(): bool
    {
        return $this->is_founder
            && $this->founder_trial_ends_at !== null
            && $this->founder_trial_ends_at->isFuture();
    }

    /**
     * Whether the Founding Member is within their conversion offer window
     * (either inside active 30-day trial or inside the configurable post-trial
     * offer period, and not already converted or revoked).
     */
    public function isFounderOfferWindowActive(): bool
    {
        if (! $this->is_founder || $this->founder_rate_revoked_at !== null || $this->founder_converted_at !== null) {
            return false;
        }

        if ($this->isFounderTrialActive()) {
            return true;
        }

        return $this->founder_offer_expires_at !== null
            && $this->founder_offer_expires_at->isFuture();
    }

    /**
     * Whether this account is eligible for the £25/month Founder rate.
     * Enforces retention only while continuously active, or during the valid
     * trial / 14-day post-trial conversion offer window.
     */
    public function isEligibleForFounderRate(): bool
    {
        if (! $this->is_founder || $this->founder_rate_revoked_at !== null) {
            return false;
        }

        if ($this->founder_converted_at !== null && $this->hasActiveSubscription()) {
            return true;
        }

        return $this->isFounderOfferWindowActive();
    }

    /**
     * Get or generate a persistent personalised feedback link token for this founder.
     */
    public function ensureFeedbackToken(): string
    {
        if (! empty($this->founder_feedback_token)) {
            return $this->founder_feedback_token;
        }

        $this->founder_feedback_token = \Illuminate\Support\Str::random(64);
        if ($this->exists) {
            $this->save();
        }

        return $this->founder_feedback_token;
    }

    /**
     * Get or generate a persistent checkout token for the Founder 14-day offer.
     */
    public function ensureCheckoutToken(): string
    {
        if (! empty($this->founder_checkout_token)) {
            return $this->founder_checkout_token;
        }

        $this->founder_checkout_token = \Illuminate\Support\Str::random(64);
        if ($this->exists) {
            $this->save();
        }

        return $this->founder_checkout_token;
    }

    /**
     * Extract the user's first name cleanly for transactional email greetings.
     */
    public function firstName(): string
    {
        $trimmed = trim((string) ($this->name ?? ''));
        if ($trimmed === '') {
            return 'there';
        }

        return explode(' ', $trimmed)[0] ?: 'there';
    }

    /**
     * Check if the user's subscription is at least the given tier.
     *
     * Only valid tiers: tier_1, tier_2, tier_3.
     */
    public function hasTier(string $requiredTier): bool
    {
        $hierarchy = ['tier_1' => 0, 'tier_2' => 1, 'tier_3' => 2];

        if (!isset($hierarchy[$requiredTier])) {
            return false;
        }

        $current = $hierarchy[$this->getSubscriptionTier()] ?? 0;
        $required = $hierarchy[$requiredTier];

        return $current >= $required;
    }

    /**
     * Get the customer-facing tier name.
     * Uses the SubscriptionTier enum as the single source of truth.
     * Mappings:
     *   tier_1 (or null)             → Foundation (Free)
     *   tier_2                       → Tier 1
     *   tier_3 (non-founder)         → Tier 2
     *   tier_3 (active founder)      → Tier 2 (Founder)
     */
    public function getTierDisplayName(): string
    {
        $isActive = $this->is_founder && $this->founder_rate_revoked_at === null && (
            ($this->founder_trial_ends_at && $this->founder_trial_ends_at->isFuture()) ||
            $this->founder_converted_at !== null
        );
        return \App\Enums\SubscriptionTier::resolveLabel(
            $this->getSubscriptionTier(),
            (bool) $this->is_founder,
            $isActive
        );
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

    public function founderReview()
    {
        return $this->hasOne(FounderReviewSubmission::class);
    }

    public function founderReviewSubmission()
    {
        return $this->hasOne(FounderReviewSubmission::class);
    }
}
