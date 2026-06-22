<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LearningGroup extends Model
{
    protected $fillable = [
        'category',
        'label',
        'color',
        'description',
        'group_order',
        'is_premium',
    ];

    protected $casts = [
        'group_order' => 'integer',
        'is_premium'  => 'boolean',
    ];

    public function learnings(): HasMany
    {
        return $this->hasMany(Learning::class, 'group_id');
    }
}
