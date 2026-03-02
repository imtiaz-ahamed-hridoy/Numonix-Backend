<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EarTrainingLevel extends Model
{
    protected $fillable = [
        'level',
        'description',
        'status',
    ];

    public function quizzes(): HasMany
    {
        return $this->hasMany(EarTrainingQuiz::class);
    }
}
