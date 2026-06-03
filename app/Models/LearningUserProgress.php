<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LearningUserProgress extends Model
{
    protected $table = 'learning_user_progress';

    protected $fillable = [
        'user_id',
        'learning_id',
        'is_completed',
    ];

    protected $casts = [
        'is_completed' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function learning(): BelongsTo
    {
        return $this->belongsTo(Learning::class, 'learning_id');
    }
}
