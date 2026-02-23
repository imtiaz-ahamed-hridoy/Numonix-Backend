<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuizAttempt extends Model
{
    protected $table = 'quiz_attempts';

    protected $primaryKey = 'attempt_id';

    public $incrementing = true;

    protected $keyType = 'int';

    protected $fillable = [
        'quiz_id',
        'user_id',
        'total_questions',
        'attempted_questions',
        'correct_answers',
        'score',
        'answers_data',
    ];

    protected $casts = [
        'answers_data' => 'array',
        'score' => 'decimal:2',
        'total_questions' => 'integer',
        'attempted_questions' => 'integer',
        'correct_answers' => 'integer',
    ];

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class, 'quiz_id', 'quiz_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}