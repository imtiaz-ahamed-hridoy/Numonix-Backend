<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany};

class Lesson extends Model
{
    protected $fillable = [
        'title',
        'slug',
        'summary',
        'sort_order',
        'thumnail_image_url',
        'is_published',
        'status',
    ];

    protected $casts = [
        'is_published' => 'boolean',
        'sort_order' => 'integer',
    ];



    public function progresses(): HasMany
    {
        return $this->hasMany(LessonUserProgress::class);
    }

    public function contents()
    {
        return $this->hasMany(LessonContent::class)->orderBy('sort_order');
    }

    public function getThumnailImageUrlAttribute($value)
    {
        if ($value && !str_starts_with($value, 'http')) {
            return url($value);
        }
        return $value;
    }

    public function quizzes(): HasMany
    {
        return $this->hasMany(Quiz::class);
    }
}
