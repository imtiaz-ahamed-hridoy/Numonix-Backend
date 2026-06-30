<?php

namespace App\Traits;

use Illuminate\Http\Request;

/**
 * Provides a consistent method to generate a guest fingerprint
 * from the current request's IP address and User-Agent string,
 * OR from the X-Guest-Fingerprint request header.
 *
 * Priority:
 *   1. X-Guest-Fingerprint header (client-provided override)
 *   2. SHA-256 hash of "ip|user-agent" (computed server-side)
 *
 * The header override allows clients (e.g. Postman, Flutter) to
 * maintain a stable fingerprint across requests even when the
 * IP address or User-Agent changes.
 */
trait GeneratesGuestFingerprint
{
    /**
     * Build a SHA-256 guest fingerprint from the request's IP + User-Agent,
     * or return the value of the X-Guest-Fingerprint header if provided.
     *
     * Returns null only when all sources are empty/missing
     * (extremely rare — CLI requests, unit tests, etc.).
     */
    public function getGuestFingerprint(?Request $request = null): ?string
    {
        $request ??= request();

        // 1. Prefer the X-Guest-Fingerprint header (client-side override)
        $headerFingerprint = $request->header('X-Guest-Fingerprint');
        if ($headerFingerprint) {
            return $headerFingerprint;
        }

        // 2. Fall back to server-side computation from IP + User-Agent
        $ip = $request->ip();
        $ua = $request->userAgent();

        if (!$ip && !$ua) {
            return null;
        }

        return hash('sha256', ($ip ?? '') . '|' . ($ua ?? ''));
    }
}
