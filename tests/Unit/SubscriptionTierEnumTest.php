<?php

namespace Tests\Unit;

use App\Enums\SubscriptionTier;
use Tests\TestCase;

/**
 * SubscriptionTierEnumTest
 * ========================
 *
 * Full truth-table coverage of App\Enums\SubscriptionTier.
 *
 * These tests act as the REGRESSION GUARD for the tier label system.
 * If a deprecated string ('Tier 3', 'Tier 2 Pass', 'Founder Trial', etc.)
 * ever re-enters the codebase, one of these tests will catch it at CI time.
 *
 * HOW THIS WORKS:
 *   The Flutter wire contract (subscription_status_res_model.dart, commit 41d03c1)
 *   hardcodes checks against tier_1 / tier_2 / tier_3 as the JSON field values.
 *   SubscriptionTier keeps those wire slugs FIXED and maps them to 4 canonical
 *   display labels. If the mapping ever drifts, these tests fail.
 */
class SubscriptionTierEnumTest extends TestCase
{
    // ── 1. Enum value sanity ─────────────────────────────────────────────────

    public function test_enum_wire_values_are_fixed(): void
    {
        // These string values are the Flutter wire contract — NEVER change them
        $this->assertSame('tier_1', SubscriptionTier::Foundation->value);
        $this->assertSame('tier_2', SubscriptionTier::Tier1->value);
        $this->assertSame('tier_3', SubscriptionTier::Tier2->value);
    }

    // ── 2. Base label() method ───────────────────────────────────────────────

    public function test_base_labels_are_canonical(): void
    {
        $this->assertSame('Foundation (Free)', SubscriptionTier::Foundation->label());
        $this->assertSame('Tier 1',            SubscriptionTier::Tier1->label());
        $this->assertSame('Tier 2',            SubscriptionTier::Tier2->label());
    }

    // ── 3. resolveLabel() truth table ───────────────────────────────────────
    #[\PHPUnit\Framework\Attributes\DataProvider('resolveLabelProvider')]
    public function test_resolve_label(?string $slug, bool $isFounder, bool $isActive, string $expected): void
    {
        $this->assertSame($expected, SubscriptionTier::resolveLabel($slug, $isFounder, $isActive));
    }

    public static function resolveLabelProvider(): array
    {
        return [
            // slug,      isFounder, isActive, expected
            ['tier_1',   false,     false,    'Foundation (Free)'],
            ['tier_1',   true,      false,    'Foundation (Free)'],   // expired founder drops to Foundation
            ['tier_2',   false,     false,    'Tier 1'],
            ['tier_2',   true,      false,    'Tier 1'],
            ['tier_3',   false,     false,    'Tier 2'],
            ['tier_3',   true,      false,    'Tier 2'],              // inactive founder → Tier 2
            ['tier_3',   true,      true,     'Tier 2 (Founder)'],   // active founder → Tier 2 (Founder)
            [null,       false,     false,    'Foundation (Free)'],   // null → safe fallback
            ['',         false,     false,    'Foundation (Free)'],   // empty → safe fallback
            ['unknown',  false,     false,    'Foundation (Free)'],   // unknown slug → safe fallback
            ['TIER_3',   true,      true,     'Foundation (Free)'],   // wrong-case → fallback (not found)
        ];
    }

    // ── 4. fromSlugOrDefault() ───────────────────────────────────────────────

    public function test_from_slug_or_default_returns_foundation_on_null(): void
    {
        $this->assertSame(SubscriptionTier::Foundation, SubscriptionTier::fromSlugOrDefault(null));
        $this->assertSame(SubscriptionTier::Foundation, SubscriptionTier::fromSlugOrDefault(''));
        $this->assertSame(SubscriptionTier::Foundation, SubscriptionTier::fromSlugOrDefault('garbage'));
    }

    public function test_from_slug_or_default_resolves_valid_slugs(): void
    {
        $this->assertSame(SubscriptionTier::Foundation, SubscriptionTier::fromSlugOrDefault('tier_1'));
        $this->assertSame(SubscriptionTier::Tier1,      SubscriptionTier::fromSlugOrDefault('tier_2'));
        $this->assertSame(SubscriptionTier::Tier2,      SubscriptionTier::fromSlugOrDefault('tier_3'));
    }

    // ── 5. No deprecated strings in display output ───────────────────────────

    public function test_no_legacy_strings_in_any_resolved_label(): void
    {
        $forbiddenSubstrings = ['Tier 3', 'Founder Trial', 'Tier 2 Founder', 'Tier 2 Pass', 'Tier 2 Annual'];
        $exactCanonical      = ['Foundation (Free)', 'Tier 1', 'Tier 2', 'Tier 2 (Founder)'];

        $allPermutations = [
            SubscriptionTier::resolveLabel(null,     false, false),
            SubscriptionTier::resolveLabel('',       false, false),
            SubscriptionTier::resolveLabel('tier_1', false, false),
            SubscriptionTier::resolveLabel('tier_1', true,  false),
            SubscriptionTier::resolveLabel('tier_2', false, false),
            SubscriptionTier::resolveLabel('tier_2', true,  false),
            SubscriptionTier::resolveLabel('tier_3', false, false),
            SubscriptionTier::resolveLabel('tier_3', true,  false),
            SubscriptionTier::resolveLabel('tier_3', true,  true),
            SubscriptionTier::Foundation->label(),
            SubscriptionTier::Tier1->label(),
            SubscriptionTier::Tier2->label(),
        ];

        foreach ($allPermutations as $label) {
            // Every resolved label must be strictly one of the 4 canonical labels (never standalone 'Free')
            $this->assertContains(
                $label,
                $exactCanonical,
                "Label \"{$label}\" is not one of the 4 canonical tier labels"
            );
            foreach ($forbiddenSubstrings as $bad) {
                $this->assertStringNotContainsString(
                    $bad,
                    $label,
                    "Label \"{$label}\" contains forbidden string \"{$bad}\""
                );
            }
        }
    }

    // ── 6. Forbidden string scan: Blade views ────────────────────────────────

    public function test_no_legacy_tier_strings_in_blade_views(): void
    {
        $forbidden = [
            'Tier 3',
            'Tier 2 Pass',
            'Tier 2 Founder',       // correct form is 'Tier 2 (Founder)'
            'Founder Trial (Tier 2 Pass)',
            'Tier 2 Annual',
            'Grandsave',
            'NID card',
            '£24.99',
            '&pound;24.99',
        ];

        $viewPath = resource_path('views');
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($viewPath)
        );

        $violations = [];
        foreach ($iterator as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }
            $content = file_get_contents($file->getRealPath());
            foreach ($forbidden as $bad) {
                if (stripos($content, $bad) !== false) {
                    $violations[] = $file->getPathname() . " contains \"{$bad}\"";
                }
            }
        }

        $this->assertEmpty(
            $violations,
            "Legacy strings found in Blade views:\n" . implode("\n", $violations)
        );
    }

    // ── 7. Forbidden string scan: app/ PHP files ─────────────────────────────

    public function test_no_legacy_tier_strings_in_app_php(): void
    {
        $forbidden = [
            "'Tier 3'",
            "'Tier 2 Founder'",
            "'Tier 2 Pass'",
            "'Founder Trial (Tier 2 Pass)'",
        ];

        $appPath  = app_path();
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($appPath)
        );

        $violations = [];
        foreach ($iterator as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }
            $content = file_get_contents($file->getRealPath());
            foreach ($forbidden as $bad) {
                if (strpos($content, $bad) !== false) {
                    $violations[] = $file->getPathname() . " contains {$bad}";
                }
            }
        }

        $this->assertEmpty(
            $violations,
            "Legacy tier strings found in app/ PHP files:\n" . implode("\n", $violations)
        );
    }

    // ── 8. Unexpected value logging ──────────────────────────────────────────

    public function test_unexpected_subscription_tier_logs_warning_and_falls_back_safely(): void
    {
        \Illuminate\Support\Facades\Log::shouldReceive('warning')
            ->once()
            ->withArgs(fn ($message, $context) => str_contains($message, 'Unexpected subscription_tier')
                && ($context['slug'] ?? null) === 'corrupted_tier');

        $label = SubscriptionTier::resolveLabel('corrupted_tier', true, true);
        $this->assertSame('Foundation (Free)', $label);
    }
}
