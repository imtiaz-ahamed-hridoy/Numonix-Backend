<?php

/**
 * Quick API smoke test script using Laravel's built-in test client.
 * Run with: php artisan tinker < tests/api_smoke_test.php
 */

use App\Models\User;
use App\Models\Learning;
use App\Models\EarTrainingLevel;
use App\Models\EarTrainingQuestion;
use App\Models\Quiz;
use App\Services\ContentAccessConfig;

echo "\n==================================================================\n";
echo "  GUEST USER FUNCTIONALITY — API SMOKE TEST\n";
echo "==================================================================\n\n";

$passed = 0;
$failed = 0;
$skipped = 0;

// ─── 1. ContentAccessConfig Unit Tests ──────────────────────────────
echo "── ContentAccessConfig Tests ──\n";

// Test free tier for lesson position 1 (should be accessible)
$lesson1 = Learning::where('is_published', true)->where('category', 'lesson')
    ->orderBy('sort_order')->orderBy('id')->first();

if ($lesson1) {
    $result = ContentAccessConfig::isLearningAccessible($lesson1, null, 1);
    if ($result['is_locked'] === false && $result['is_guest_accessible'] === true) {
        echo "✅ Lesson position 1: unlocked for guest\n"; $passed++;
    } else {
        echo "❌ Lesson position 1: expected unlocked, got locked=" . var_export($result['is_locked'], true) . "\n"; $failed++;
    }

    $result6 = ContentAccessConfig::isLearningAccessible($lesson1, null, 6);
    if ($result6['is_locked'] === true && $result6['lock_reason'] === 'free_tier_limit') {
        echo "✅ Lesson position 6: locked with free_tier_limit\n"; $passed++;
    } else {
        echo "❌ Lesson position 6: expected locked\n"; $failed++;
    }
} else {
    echo "⚠️ No lessons found - skipping\n"; $skipped++;
}

// Test advanced insight (always locked for free)
$advanced = Learning::where('is_published', true)->where('category', 'advanced_insight')->first();
if ($advanced) {
    $result = ContentAccessConfig::isLearningAccessible($advanced, null, 1);
    if ($result['is_locked'] === true && $result['is_hidden'] === true) {
        echo "✅ Advanced Insight: locked + hidden for guest\n"; $passed++;
    } else {
        echo "❌ Advanced Insight: expected locked+hidden\n"; $failed++;
    }
} else {
    echo "⚠️ No advanced insights found - skipping\n"; $skipped++;
}

// Test with subscribed user
$user = User::where('role', 'User')->first();
if ($user && $lesson1) {
    $user->subscription_tier = 'tier_1';
    $result = ContentAccessConfig::isLearningAccessible($lesson1, $user, 99);
    if ($result['is_locked'] === false) {
        echo "✅ Subscribed user: position 99 unlocked\n"; $passed++;
    } else {
        echo "❌ Subscribed user: expected unlocked\n"; $failed++;
    }
    $user->subscription_tier = 'free'; // reset in-memory
}

// Test ear training levels
$beginnerLevel = EarTrainingLevel::where('status', 'published')->where('level', 'beginner')->first();
if ($beginnerLevel) {
    $result = ContentAccessConfig::isEarTrainingLevelAccessible($beginnerLevel, null, 1);
    if ($result['is_locked'] === false && $result['is_guest_accessible'] === true) {
        echo "✅ Beginner ET Level 1: unlocked for guest\n"; $passed++;
    } else {
        echo "❌ Beginner ET Level 1: expected unlocked\n"; $failed++;
    }

    $result3 = ContentAccessConfig::isEarTrainingLevelAccessible($beginnerLevel, null, 3);
    if ($result3['is_locked'] === true) {
        echo "✅ Beginner ET Level 3: locked for guest\n"; $passed++;
    } else {
        echo "❌ Beginner ET Level 3: expected locked\n"; $failed++;
    }
} else {
    echo "⚠️ No beginner ET levels found - skipping\n"; $skipped++;
}

$intermediateLevel = EarTrainingLevel::where('status', 'published')->where('level', 'intermediate')->first();
if ($intermediateLevel) {
    $result = ContentAccessConfig::isEarTrainingLevelAccessible($intermediateLevel, null, 1);
    if ($result['is_locked'] === true && $result['hide_sublisting'] === true) {
        echo "✅ Intermediate ET: locked + hide_sublisting for guest\n"; $passed++;
    } else {
        echo "❌ Intermediate ET: expected locked+hide_sublisting\n"; $failed++;
    }
} else {
    echo "⚠️ No intermediate ET levels found - skipping\n"; $skipped++;
}

// ─── 2. User Model Tests ──────────────────────────────────────────
echo "\n── User Model Tests ──\n";

if ($user) {
    // Test free tier
    $user->subscription_tier = 'free';
    $user->is_subscribed = false;
    if ($user->getSubscriptionTier() === 'free' && $user->hasActiveSubscription() === false) {
        echo "✅ Free user: tier=free, not subscribed\n"; $passed++;
    } else {
        echo "❌ Free user: unexpected tier\n"; $failed++;
    }

    // Test tier 1
    $user->subscription_tier = 'tier_1';
    $user->is_subscribed = true;
    if ($user->getSubscriptionTier() === 'tier_1' && $user->hasActiveSubscription() === true) {
        echo "✅ Tier 1 user: tier=tier_1, subscribed\n"; $passed++;
    } else {
        echo "❌ Tier 1 user: unexpected\n"; $failed++;
    }

    // Test hasTier hierarchy
    $user->subscription_tier = 'tier_2';
    if ($user->hasTier('free') && $user->hasTier('tier_1') && $user->hasTier('tier_2')) {
        echo "✅ Tier 2 user: has access to all tiers\n"; $passed++;
    } else {
        echo "❌ Tier 2 hasTier check failed\n"; $failed++;
    }

    // Test legacy fallback
    $user->subscription_tier = 'free';
    $user->is_subscribed = true;
    if ($user->getSubscriptionTier() === 'tier_1') {
        echo "✅ Legacy fallback: is_subscribed=true → tier_1\n"; $passed++;
    } else {
        echo "❌ Legacy fallback failed\n"; $failed++;
    }

    // Reset
    $user->subscription_tier = 'free';
    $user->is_subscribed = false;
} else {
    echo "⚠️ No user found - skipping model tests\n"; $skipped += 4;
}

// ─── 3. GuestDataMigrationService Tests ────────────────────────────
echo "\n── GuestDataMigrationService Tests ──\n";

$migrationService = app(\App\Services\GuestDataMigrationService::class);

if ($user && $lesson1) {
    // Test migrate learning progress
    $migrationService->migrate($user, [
        'learning_progress' => [
            ['learning_id' => $lesson1->id, 'is_completed' => true],
        ],
        'preferences' => [
            'test_bpm' => '140',
            'test_theme' => 'dark',
        ],
    ]);

    $progress = \App\Models\LearningUserProgress::where('user_id', $user->id)
        ->where('learning_id', $lesson1->id)->first();

    if ($progress && $progress->is_completed) {
        echo "✅ Learning progress migrated successfully\n"; $passed++;
    } else {
        echo "❌ Learning progress migration failed\n"; $failed++;
    }

    $prefs = \App\Models\UserPreference::where('user_id', $user->id)
        ->pluck('value', 'key')->toArray();

    if (($prefs['test_bpm'] ?? null) === '140' && ($prefs['test_theme'] ?? null) === 'dark') {
        echo "✅ Preferences migrated successfully\n"; $passed++;
    } else {
        echo "❌ Preferences migration failed\n"; $failed++;
    }

    // Clean up
    \App\Models\LearningUserProgress::where('user_id', $user->id)
        ->where('learning_id', $lesson1->id)->delete();
    \App\Models\UserPreference::where('user_id', $user->id)
        ->whereIn('key', ['test_bpm', 'test_theme'])->delete();

    echo "✅ Test data cleaned up\n"; $passed++;
} else {
    echo "⚠️ Cannot test migration - missing data\n"; $skipped++;
}

// ─── 4. Database Schema Tests ──────────────────────────────────────
echo "\n── Database Schema Tests ──\n";

if (\Illuminate\Support\Facades\Schema::hasColumn('users', 'subscription_tier')) {
    echo "✅ users.subscription_tier column exists\n"; $passed++;
} else {
    echo "❌ users.subscription_tier column missing\n"; $failed++;
}

if (\Illuminate\Support\Facades\Schema::hasColumn('users', 'rc_customer_id')) {
    echo "✅ users.rc_customer_id column exists\n"; $passed++;
} else {
    echo "❌ users.rc_customer_id column missing\n"; $failed++;
}

if (\Illuminate\Support\Facades\Schema::hasColumn('users', 'rc_entitlement')) {
    echo "✅ users.rc_entitlement column exists\n"; $passed++;
} else {
    echo "❌ users.rc_entitlement column missing\n"; $failed++;
}

if (\Illuminate\Support\Facades\Schema::hasTable('user_preferences')) {
    echo "✅ user_preferences table exists\n"; $passed++;
} else {
    echo "❌ user_preferences table missing\n"; $failed++;
}

// ─── 5. Route Existence Tests ──────────────────────────────────────
echo "\n── Route Existence Tests ──\n";

$router = app('router');
$routes = collect($router->getRoutes()->getRoutes())->map(fn($r) => $r->uri())->toArray();

$requiredRoutes = [
    'api/learnings',
    'api/learnings/lessons',
    'api/learnings/core-theory',
    'api/learnings/advanced-insights',
    'api/learnings/show/{id}',
    'api/learnings/summary/{id}',
    'api/learnings/completed',
    'api/ear-training/levels',
    'api/ear-training/levels/quizzes/{levelId}',
    'api/ear-training/quizzes/questions/{quizId}',
    'api/ear-training/submit/{quizId}',
    'api/ear-training/next-question',
    'api/ear-training/tonic-root-hint/{questionId}',
    'api/ear-training/level-complete/{levelId}',
    'api/quiz/by-learning/{learning_id}',
    'api/quiz/check-answer',
    'api/quiz/submit/{learning_id}',
    'api/subscription/status',
    'api/subscription/verify',
    'api/webhooks/revenuecat',
    'api/preferences',
    'api/user/progress',
];

foreach ($requiredRoutes as $route) {
    if (in_array($route, $routes)) {
        echo "✅ Route exists: {$route}\n"; $passed++;
    } else {
        echo "❌ Route missing: {$route}\n"; $failed++;
    }
}

// ─── Summary ───────────────────────────────────────────────────────
echo "\n==================================================================\n";
echo "  RESULTS: {$passed} passed, {$failed} failed, {$skipped} skipped\n";
echo "==================================================================\n\n";

if ($failed === 0) {
    echo "🎉 ALL TESTS PASSED! APIs are ready for Flutter integration.\n\n";
} else {
    echo "⚠️ Some tests failed. Review the output above.\n\n";
}
