<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Quiz extends Model
{
    protected $fillable = [
        'learning_id',
        'status',
    ];

    protected $casts = [
        'learning_id' => 'integer',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function learning(): BelongsTo
    {
        return $this->belongsTo(Learning::class);
    }

    public function questions(): HasMany
    {
        return $this->hasMany(QuizQuestion::class)
                    ->orderBy('sort_order');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(QuizAttempt::class);
    }
}