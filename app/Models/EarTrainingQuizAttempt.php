<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class EarTrainingQuizAttempt extends Model
{
    use LogsActivity;

    protected $fillable = [
        'user_id',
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

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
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
