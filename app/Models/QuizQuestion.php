<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuizQuestion extends Model
{
    protected $fillable = [
        'quiz_id',
        'type', // mcq, drag_drop, tap_order
        'question_text',
        'image_url',
        'options',
        'correct_answer',
        'explanation',
        'sort_order',
    ];

    protected $casts = [
        'options' => 'json',
        'correct_answer' => 'json',
        'sort_order' => 'integer',
    ];

    public function getImageUrlAttribute($value)
    {
        if ($value && !str_starts_with($value, 'http')) {
            return url($value);
        }
        return $value;
    }

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }
}
