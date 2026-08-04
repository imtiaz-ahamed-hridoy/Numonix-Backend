<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class EarTrainingLevel extends Model
{
    use LogsActivity;

    protected $fillable = [
        // Core identity
        'level',
        'short_description',
        'description',

        // Stage display (automated model)
        'accent_colour',
        'patterns_label',
        'next_stage_teaser',

        // Ordering & unlock chain
        'sort_order',
        'unlock_after_level_id',

        // Level Complete Screen (legacy — kept for backwards compat)
        'completion_title',
        'completion_description',
        'motivational_quote',

        // Access control & status
        'exercises',
        'icon',
        'status',
        'is_premium',
        'is_guest_accessible',
    ];

    protected $casts = [
        'is_premium'    => 'boolean',
        'sort_order'    => 'integer',
        // is_guest_accessible intentionally NOT cast as boolean.
        // It is a tri-state field: null = "Use Category Rule",
        // true = "Force Unlocked", false = "Force Locked".
        // A boolean cast would convert null → false and destroy
        // the null semantics. The custom accessor below handles conversion.
    ];

    /**
     * Accessor for is_guest_accessible.
     * Normalises raw DB values (null/1/0) to proper nullable bool:
     *   null → null  (Use Category Rule)
     *   1    → true  (Force Unlocked)
     *   0    → false (Force Locked)
     *
     * ContentAccessConfig uses getRawOriginal() which bypasses this
     * accessor to get the raw DB value.
     */
    public function getIsGuestAccessibleAttribute($value): ?bool
    {
        if ($value === null) {
            return null;
        }

        return (bool) $value;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty();
    }

    // ── Relationships ──────────────────────────────────────────────────────

    public function quizzes(): HasMany
    {
        return $this->hasMany(EarTrainingQuiz::class)->orderBy('order');
    }

    public function unlockAfter(): BelongsTo
    {
        return $this->belongsTo(EarTrainingLevel::class, 'unlock_after_level_id');
    }
}
