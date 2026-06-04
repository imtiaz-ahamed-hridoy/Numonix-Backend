<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class PageSection extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'page_id', 'type', 'order', 'content', 'settings', 'created_by'
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    protected $casts = [
        'content' => 'array',
        'settings' => 'array',
    ];

    public function page()
    {
        return $this->belongsTo(Page::class);
    }
}
