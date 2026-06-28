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
        'is_guest_accessible',
        'exercises',
        'completion_title',
        'completion_description',
        'motivational_quote',
        'icon',
        'status',
    ];

    protected $casts = [
        'is_premium'          => 'boolean',
        'is_guest_accessible' => 'boolean',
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
