<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class LearningPageElement extends Model
{
    public const TYPES = [
        'title',
        'subtitle',
        'section_label',
        'text',
        'rich_text',
        'highlight_text',
        'bullet_list',
        'checklist',
        'table',
        'info_box',
        'key_insight',
        'image',
        'transparent_image',
        'audio',
        'cycle_player',
        'tabs',
        'button',
        'card_list',
        'glossary_list',
        'sentence_visual',
        'quote',
        'divider',
        'exercise',
        'progress_check',
        'navigation',
    ];

    use LogsActivity;

    protected $fillable = [
        'learning_page_id',
        'type',
        'data',
        'file_url',
        'sort_order',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    protected $casts = [
        'data' => 'array',
        'sort_order' => 'integer',
    ];

    public function page(): BelongsTo
    {
        return $this->belongsTo(LearningPage::class, 'learning_page_id');
    }

    public function getFileUrlAttribute($value)
    {
        if ($value && !str_starts_with($value, 'http')) {
            return url($value);
        }
        return $value;
    }
}
