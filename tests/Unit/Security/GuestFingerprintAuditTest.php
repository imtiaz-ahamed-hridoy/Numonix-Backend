<?php

namespace Tests\Unit\Security;

use App\Services\GuestFingerprintService;
use Tests\TestCase;

/**
 * Security audit: Verifies that NO fingerprint fallback logic exists.
 *
 * The GuestFingerprintService is the SINGLE SOURCE OF TRUTH for all
 * guest fingerprint operations. No code anywhere in the project should:
 *
 *   - Compute fingerprints from IP or User-Agent
 *   - Use md5() or random hashes for guest identification
 *   - Have fallback logic that bypasses GuestFingerprintService
 *   - Generate fingerprints using anything other than HMAC-SHA256
 *     with device_id + token + APP_KEY
 *
 * These tests run against the actual source files to detect regressions.
 * If a developer accidentally reintroduces fallback logic, these tests
 * will fail and alert the team.
 */
class GuestFingerprintAuditTest extends TestCase
{
    /**
     * Production PHP source directories to scan.
     */
    private const SOURCE_DIRS = [
        'app/Http',
        'app/Services',
        'app/Models',
        'app/Traits',
    ];

    /**
     * Files that are AUTHORISED to contain hash_hmac() calls.
     */
    private const HASH_HMAC_WHITELIST = [
        'GuestFingerprintService.php',
    ];

    /* ------------------------------------------------------------------
     * Audit: No IP/User-Agent-based fingerprinting in source code
     * ----------------------------------------------------------------*/

    /** @test */
    public function no_ip_based_fingerprint_generation_in_source(): void
    {
        $violations = [];

        foreach ($this->getSourceFiles() as $file) {
            $content = file_get_contents($file);
            $relative = $this->relativePath($file);

            $patterns = [
                '/fingerprint.*ip\(\)/i',
                '/fingerprint.*user[_-]?agent/i',
                '/ip\(\).*fingerprint/i',
                '/user[_-]?agent.*fingerprint/i',
                '/md5\(\$request->ip\(\)/i',
                '/md5\(.*ip.*user.*agent/i',
            ];

            foreach ($patterns as $pattern) {
                if (preg_match($pattern, $content)) {
                    $violations[] = sprintf(
                        '%s matched pattern: %s',
                        $relative,
                        $pattern
                    );
                }
            }
        }

        $this->assertEmpty(
            $violations,
            "IP/User-Agent fingerprint fallback patterns found:\n" . implode("\n", $violations)
        );
    }

    /** @test */
    public function no_random_hash_fingerprint_fallback_in_source(): void
    {
        $violations = [];

        foreach ($this->getSourceFiles() as $file) {
            $content = file_get_contents($file);
            $relative = $this->relativePath($file);

            $patterns = [
                '/guest_fingerprint.*=>.*md5/i',
                '/guest_fingerprint.*=>.*uniqid/i',
                '/guest_fingerprint.*=>.*random_bytes/i',
                '/guest_fingerprint.*=>.*rand\(/i',
                '/guest_fingerprint.*=.*md5\(/i',
                '/guest_fingerprint.*=.*uniqid\(/i',
                '/guest_fingerprint.*=.*random_bytes/i',
            ];

            foreach ($patterns as $pattern) {
                if (preg_match($pattern, $content)) {
                    $violations[] = sprintf(
                        '%s matched pattern: %s',
                        $relative,
                        $pattern
                    );
                }
            }
        }

        $this->assertEmpty(
            $violations,
            "Random hash fingerprint fallback patterns found:\n" . implode("\n", $violations)
        );
    }

    /** @test */
    public function all_fingerprint_computation_uses_guest_fingerprint_service(): void
    {
        $violations = [];

        foreach ($this->getSourceFiles() as $file) {
            $filename = basename($file);

            // Skip authorised files
            if (in_array($filename, self::HASH_HMAC_WHITELIST, true)) {
                continue;
            }

            $content = file_get_contents($file);

            if (preg_match('/hash_hmac\s*\(/', $content)) {
                $violations[] = sprintf(
                    '%s contains hash_hmac() call. All fingerprint computation must go through GuestFingerprintService.',
                    $this->relativePath($file)
                );
            }
        }

        $this->assertEmpty(
            $violations,
            "Unauthorised hash_hmac() calls found:\n" . implode("\n", $violations)
        );
    }

    /** @test */
    public function guest_fingerprint_service_uses_hmac_sha256_with_app_key(): void
    {
        $service = app(GuestFingerprintService::class);

        // Deterministic: same inputs always produce same output
        $fp1 = $service->compute('device_abc', 'token_xyz');
        $fp2 = $service->compute('device_abc', 'token_xyz');
        $this->assertSame($fp1, $fp2);

        // Different inputs produce different fingerprints
        $fp3 = $service->compute('device_abc', 'token_different');
        $this->assertNotSame($fp1, $fp3);

        // Fingerprint is exactly 64 hex characters (HMAC-SHA256)
        $this->assertEquals(64, strlen($fp1));
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $fp1);
    }

    /* ------------------------------------------------------------------
     * Helpers
     * ----------------------------------------------------------------*/

    /**
     * Get all PHP source files in the watched directories.
     *
     * @return string[]
     */
    private function getSourceFiles(): array
    {
        $files = [];

        foreach (self::SOURCE_DIRS as $dir) {
            $path = base_path($dir);

            if (!is_dir($path)) {
                continue;
            }

            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($path, \RecursiveDirectoryIterator::SKIP_DOTS)
            );

            foreach ($iterator as $file) {
                if ($file->isFile() && $file->getExtension() === 'php') {
                    $files[] = $file->getRealPath();
                }
            }
        }

        return $files;
    }

    /**
     * Get the relative path from the project root.
     */
    private function relativePath(string $absolutePath): string
    {
        return str_replace(base_path() . DIRECTORY_SEPARATOR, '', $absolutePath);
    }
}
