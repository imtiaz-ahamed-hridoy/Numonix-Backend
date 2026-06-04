<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany};
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class LearningPage extends Model
{
    use LogsActivity;

    protected $fillable = [
        'learning_id',
        'page_number',
        'title',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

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
