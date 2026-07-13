<?php

namespace App\Traits;

use Illuminate\Support\Facades\Storage;

/**
 * Converts file paths into full URLs for API responses and storage access.
 */
trait ImagePathTrait
{
    /**
     * Convert a file path into a full URL.
     * Works for both public and storage uploaded files.
     */
    public function fullImageUrl(?string $path): ?string
    {
        if (empty($path)) {
            return null;
        }

        // If already URL, return as-is
        if (filter_var($path, FILTER_VALIDATE_URL)) {
            return $path;
        }

        // 1. Files uploaded directly without standard prefixes
        if (str_starts_with($path, 'uploads/') || str_starts_with($path, '/uploads/')) {
            return asset($path);
        }

        // 2. Storage uploaded file: example "lessons/..."
        if (Storage::disk('public')->exists($path)) {
            return Storage::disk('public')->url($path);
        }

        // If nothing matches, just return the original value
        return $path;
    }

    /**
     * Convert ONLY for API requests.
     */
    public function fullImageUrlForApi(?string $path): ?string
    {
        if (request()->is('api/*')) {
            return $this->fullImageUrl($path);
        }

        return $path;
    }
}
