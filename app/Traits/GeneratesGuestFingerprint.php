<?php

namespace App\Traits;

use Illuminate\Http\Request;

/**
 * Provides a consistent method to generate a guest fingerprint
 * from the current request's IP address and User-Agent string.
 *
 * The fingerprint is a SHA-256 hash of "ip|user-agent", used to
 * identify guest devices without requiring authentication.
 */
trait GeneratesGuestFingerprint
{
    /**
     * Build a SHA-256 guest fingerprint from the request's IP + User-Agent.
     *
     * Returns null only when both IP and User-Agent are empty/missing
     * (extremely rare — CLI requests, unit tests, etc.).
     */
    public function getGuestFingerprint(?Request $request = null): ?string
    {
        $request ??= request();

        $ip = $request->ip();
        $ua = $request->userAgent();

        if (!$ip && !$ua) {
            return null;
        }

        return hash('sha256', ($ip ?? '') . '|' . ($ua ?? ''));
    }
}
