<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class EarTrainingLevel extends Model
{
    use LogsActivity;

    protected $fillable = [
        'level',
        'short_description',
        'description',
        'is_premium',
        'exercises',
        'completion_title',
        'completion_description',
        'motivational_quote',
        'icon',
        'status',
        'is_guest_accessible',
    ];

    protected $casts = [
        'is_premium' => 'boolean',
        // is_guest_accessible intentionally NOT cast as boolean.
        // It is a tri-state field: null = "Use Category Rule",
        // true = "Force Unlocked", false = "Force Locked".
        // A boolean cast would convert null → false and destroy
        // the null semantics. The custom accessor below handles
        // the conversion instead.
    ];

    /**
     * Accessor for is_guest_accessible.
     * Normalises raw DB values (null/1/0) to proper nullable bool
     * so strict comparisons (===) in blade templates work correctly:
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

    public function quizzes(): HasMany
    {
        return $this->hasMany(EarTrainingQuiz::class);
    }
}
