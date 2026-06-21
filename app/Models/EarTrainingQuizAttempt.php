<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class EarTrainingQuizAttempt extends Model
{
    use LogsActivity;

    protected $fillable = [
        'user_id',
        'guest_fingerprint',
        'ear_training_quiz_id',
        'total_questions',
        'correct_answers',
        'current_question_index',
        'score',
        'status',
        'answered_question_ids',
        'hint_used_question_ids',
        'total_hints_used',
    ];

    protected $hidden = [
        'guest_fingerprint',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty();
    }

    protected $casts = [
        'answered_question_ids' => 'array',
        'hint_used_question_ids' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(EarTrainingQuiz::class, 'ear_training_quiz_id');
    }
}
