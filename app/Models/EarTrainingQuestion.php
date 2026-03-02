<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class EarTrainingQuestion extends Model
{
    protected $fillable = [
        'ear_training_quiz_id',
        'question_text',
        'audio_url',
        'tonic_root_hint',
        'options',
        'correct_answer',
    ];

    protected $casts = [
        'options' => 'json',
        'correct_answer' => 'json',
    ];

    public function getAudioUrlAttribute($value)
    {
        if ($value && !str_starts_with($value, 'http')) {
            return url($value);
        }
        return $value;
    }

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(EarTrainingQuiz::class, 'ear_training_quiz_id');
    }
}
