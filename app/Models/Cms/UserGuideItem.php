<?php

namespace App\Models\Cms;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserGuideItem extends Model
{
    protected $table = 'cms_user_guide_items';

    protected $fillable = [
        'section_id',
        'title',
        'body',
        'images',
        'keys',
    ];

    protected $casts = [
        'images' => 'array',
        'keys' => 'array',
    ];

    /**
     * Public URL for a stored image src. New uploads are saved as full URLs
     * (returned as-is); older entries are relative paths on the public disk.
     */
    public static function imageUrl(?string $src): ?string
    {
        if (empty($src)) {
            return null;
        }
        if (filter_var($src, FILTER_VALIDATE_URL)) {
            return $src;                                 // already a full URL
        }
        $src = ltrim($src, '/');
        if (str_starts_with($src, 'uploads/') || str_starts_with($src, 'storage/')) {
            return asset($src);                          // already rooted
        }
        return asset('storage/' . $src);                 // old-style relative path
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(UserGuideSection::class, 'section_id');
    }
}
