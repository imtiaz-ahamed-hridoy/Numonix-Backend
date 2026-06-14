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
        'completion_title',
        'completion_description',
        'motivational_quote',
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
            ->logOnlyDirty();
    }

    public function quizzes(): HasMany
    {
        return $this->hasMany(EarTrainingQuiz::class);
    }
}
