<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany};

class LearningPage extends Model
{
    protected $fillable = [
        'learning_id',
        'page_number',
        'title',
    ];

    protected $casts = [
        'page_number' => 'integer',
    ];

    public function learning(): BelongsTo
    {
        return $this->belongsTo(Learning::class);
    }

    public function elements(): HasMany
    {
        return $this->hasMany(LearningPageElement::class)->orderBy('sort_order');
    }
}
