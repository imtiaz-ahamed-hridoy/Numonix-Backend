<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class EarTrainingQuiz extends Model
{
    use LogsActivity;

    protected $fillable = [
        'ear_training_level_id',
        'title',
        'description',
        'order',
        'is_premium',
        'status',
    ];

    protected $casts = [
        'is_premium' => 'boolean',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function level(): BelongsTo
    {
        return $this->belongsTo(EarTrainingLevel::class, 'ear_training_level_id');
    }

    public function questions(): HasMany
    {
        return $this->hasMany(EarTrainingQuestion::class);
    }
}
