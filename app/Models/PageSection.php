<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PageSection extends Model
{
    use HasFactory;

    protected $fillable = [
        'page_id', 'type', 'order', 'content', 'settings', 'created_by'
    ];

    protected $casts = [
        'content' => 'array',
        'settings' => 'array',
    ];

    public function page()
    {
        return $this->belongsTo(Page::class);
    }
}
