<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FounderReviewSubmission extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'rating',
        'feedback',
        'role',
        'experience',
        'theory',
        'overall',
        'clarity',
        'click',
        'click_detail',
        'comparison',
        'learning',
        'usage',
        'modules',
        'application',
        'listening',
        'quiz_use',
        'case_use',
        'most_valuable',
        'difficulty',
        'navigation',
        'bugs',
        'bug_details',
        'value',
        'recommend',
        'disappointment',
        'subscription_intent',
        'decision',
        'improvement',
        'consent',
        'responses',
        'submitted_at',
    ];

    protected $casts = [
        'submitted_at' => 'datetime',
        'rating' => 'integer',
        'recommend' => 'integer',
        'modules' => 'array',
        'responses' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
