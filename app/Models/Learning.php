<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany};
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Learning extends Model
{
    use LogsActivity;

    public const CATEGORIES = ['lesson', 'core_theory', 'case_study', 'fnh_architecture', 'advanced_insight'];
    public const STATUSES = ['active', 'coming_soon', 'inactive'];

    protected $fillable = [
        'category',
        'title',
        'subtitle',
        'slug',
        'read_time',
        'summary',
        'thumbnail_image_url',
        'is_published',
        'is_premium',
        'is_guest_accessible',
        'status',
        'sort_order',
        'group_label',
        'group_order',
        'group_description',
        'group_color',
        'group_id',
    ];

    public function group(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(LearningGroup::class, 'group_id');
    }

    protected $casts = [
        'is_published'        => 'boolean',
        'sort_order'          => 'integer',
        'is_premium'          => 'boolean',
        'is_guest_accessible' => 'boolean',
        'group_order'         => 'integer',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty();
    }

    public function progresses(): HasMany
    {
        return $this->hasMany(LearningUserProgress::class);
    }

    public function pages()
    {
        return $this->hasMany(LearningPage::class)->orderBy('page_number');
    }

    public function quizzes(): HasMany
    {
        return $this->hasMany(Quiz::class);
    }

    public function getThumbnailImageUrlAttribute($value)
    {
        if ($value && !str_starts_with($value, 'http')) {
            return url($value);
        }
        return $value;
    }

    public function getThumnailImageUrlAttribute()
    {
        return $this->thumbnail_image_url;
    }
}
