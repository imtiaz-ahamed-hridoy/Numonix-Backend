<?php

/**
 * Comprehensive Integration Test Script for Guest/User Management Feature.
 */

use App\Models\GuestAccessSetting;
use App\Models\GuestActivityLog;
use App\Models\Learning;
use App\Models\EarTrainingLevel;
use App\Models\User;
use App\Services\ContentAccessConfig;
use App\Services\GuestAnalyticsService;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

class TestRunner {
    public int $passed = 0;
    public int $failed = 0;
    public array $errors = [];

    public function check(string $name, callable $fn): void
    {
        try {
            $result = $fn();
            if ($result === false) {
                $this->failed++;
                $this->errors[] = "FAIL: {$name}";
                echo "  X {$name}\n";
            } else {
                $this->passed++;
                echo "  OK {$name}\n";
            }
        } catch (\Throwable $e) {
            $this->failed++;
            $this->errors[] = "ERROR: {$name} -- " . $e->getMessage() . " at " . basename($e->getFile()) . ":" . $e->getLine();
            echo "  X {$name} -- {$e->getMessage()}\n";
        }
    }
}

$t = new TestRunner();

echo "\n=== GUEST/USER MANAGEMENT -- INTEGRATION TEST SUITE ===\n\n";

// === 1. DATABASE TABLES ===
echo "--- 1. DATABASE TABLES ---\n";

$t->check('guest_access_settings table exists', fn() => Schema::hasTable('guest_access_settings'));
$t->check('guest_activity_logs table exists', fn() => Schema::hasTable('guest_activity_logs'));
$t->check('learnings.is_guest_accessible column exists', fn() => Schema::hasColumn('learnings', 'is_guest_accessible'));
$t->check('ear_training_levels.is_guest_accessible column exists', fn() => Schema::hasColumn('ear_training_levels', 'is_guest_accessible'));
$t->check('guest_activity_logs has all required columns', function () {
    foreach (['id','session_id','ip_address','user_agent','endpoint','content_type','content_id','was_locked','is_authenticated','user_subscription_tier','user_id','created_at'] as $col) {
        if (!Schema::hasColumn('guest_activity_logs', $col)) throw new \Exception("Missing: {$col}");
    }
    return true;
});

// === 2. GUEST ACCESS SETTINGS MODEL ===
echo "\n--- 2. GUEST ACCESS SETTINGS MODEL ---\n";

$t->check('Settings seeded correctly (7 records)', function () {
    $c = GuestAccessSetting::count();
    if ($c !== 7) throw new \Exception("Expected 7, got {$c}");
    return true;
});
$t->check('get() returns correct value', function () {
    Cache::flush();
    $v = GuestAccessSetting::get('tier1_limit_lesson');
    if ($v !== '5') throw new \Exception("Expected '5', got '{$v}'");
    return true;
});
$t->check('getInt() returns integer', function () {
    Cache::flush();
    $v = GuestAccessSetting::getInt('tier1_limit_lesson');
    if ($v !== 5) throw new \Exception("Expected 5, got {$v}");
    return true;
});
$t->check('getArray() returns array with advanced_insight', function () {
    Cache::flush();
    $v = GuestAccessSetting::getArray('hidden_categories');
    if (!is_array($v) || !in_array('advanced_insight', $v)) throw new \Exception("Bad value: " . json_encode($v));
    return true;
});
$t->check('getInt() returns default for missing key', function () {
    $v = GuestAccessSetting::getInt('nonexistent_key', 42);
    if ($v !== 42) throw new \Exception("Expected 42, got {$v}");
    return true;
});
$t->check('set() creates/updates correctly', function () {
    Cache::flush();
    GuestAccessSetting::set('_test_key', 'test_value', 'Test');
    $v = GuestAccessSetting::get('_test_key');
    GuestAccessSetting::where('key', '_test_key')->delete();
    Cache::flush();
    if ($v !== 'test_value') throw new \Exception("Expected 'test_value'");
    return true;
});
$t->check('Caching works', function () {
    Cache::flush();
    GuestAccessSetting::get('tier1_limit_lesson');
    return Cache::get('guest_access_setting:tier1_limit_lesson') !== null;
});

// === 3. CONTENT ACCESS CONFIG ===
echo "\n--- 3. CONTENT ACCESS CONFIG ---\n";

$t->check('getTier1Limits() returns all 5 categories', function () {
    Cache::flush();
    $limits = ContentAccessConfig::getTier1Limits();
    foreach (['lesson','core_theory','case_study','fnh_architecture','advanced_insight'] as $k) {
        if (!array_key_exists($k, $limits)) throw new \Exception("Missing: {$k}");
    }
    return true;
});
$t->check('getTier1Limits() values match seeds', function () {
    Cache::flush();
    $l = ContentAccessConfig::getTier1Limits();
    if ($l['lesson'] !== 5) throw new \Exception("lesson: {$l['lesson']}");
    if ($l['core_theory'] !== 4) throw new \Exception("core_theory: {$l['core_theory']}");
    if ($l['case_study'] !== 2) throw new \Exception("case_study: {$l['case_study']}");
    if ($l['fnh_architecture'] !== 1) throw new \Exception("fnh_architecture: {$l['fnh_architecture']}");
    if ($l['advanced_insight'] !== 0) throw new \Exception("advanced_insight: {$l['advanced_insight']}");
    return true;
});
$t->check('getTier1EarTrainingBeginnerLevels() = 2', function () {
    Cache::flush();
    return ContentAccessConfig::getTier1EarTrainingBeginnerLevels() === 2;
});
$t->check('getTier1HiddenCategories() contains advanced_insight', function () {
    Cache::flush();
    return in_array('advanced_insight', ContentAccessConfig::getTier1HiddenCategories());
});
$t->check('resolveUserTier(null) = tier_1', fn() => ContentAccessConfig::resolveUserTier(null) === 'tier_1');

// Per-item overrides
$t->check('isLearningAccessible() per-item override=true (force unlock)', function () {
    $l = new Learning(); $l->category = 'advanced_insight'; $l->is_guest_accessible = true;
    $a = ContentAccessConfig::isLearningAccessible($l, null, 999);
    if ($a['is_locked']) throw new \Exception("Should be unlocked");
    if (!$a['is_guest_accessible']) throw new \Exception("is_guest_accessible should be true");
    return true;
});
$t->check('isLearningAccessible() per-item override=false (force lock)', function () {
    $l = new Learning(); $l->category = 'lesson'; $l->is_guest_accessible = false;
    $a = ContentAccessConfig::isLearningAccessible($l, null, 1);
    if (!$a['is_locked']) throw new \Exception("Should be locked");
    if ($a['lock_reason'] !== 'admin_restricted') throw new \Exception("reason: {$a['lock_reason']}");
    return true;
});
$t->check('isLearningAccessible() category limit when override=null', function () {
    Cache::flush();
    $l = new Learning(); $l->category = 'lesson'; $l->is_guest_accessible = null;
    $a1 = ContentAccessConfig::isLearningAccessible($l, null, 1);
    $a6 = ContentAccessConfig::isLearningAccessible($l, null, 6);
    if ($a1['is_locked']) throw new \Exception("Pos 1 should be unlocked");
    if (!$a6['is_locked']) throw new \Exception("Pos 6 should be locked");
    if ($a6['lock_reason'] !== 'tier_limit_exceeded') throw new \Exception("reason: {$a6['lock_reason']}");
    return true;
});
$t->check('isLearningAccessible() limit=0 fully locks', function () {
    Cache::flush();
    $l = new Learning(); $l->category = 'advanced_insight'; $l->is_guest_accessible = null;
    $a = ContentAccessConfig::isLearningAccessible($l, null, 1);
    if (!$a['is_locked']) throw new \Exception("Should be locked (limit=0)");
    if ($a['lock_reason'] !== 'subscription_required') throw new \Exception("reason: {$a['lock_reason']}");
    return true;
});

// Ear Training
$t->check('EarTraining Beginner pos=1 unlocked', function () {
    Cache::flush();
    $l = new EarTrainingLevel(); $l->level = 'Beginner'; $l->is_guest_accessible = null;
    return !ContentAccessConfig::isEarTrainingLevelAccessible($l, null, 1)['is_locked'];
});
$t->check('EarTraining Beginner pos=3 locked (free tier limit logic)', function () {
    Cache::flush();
    $l = new EarTrainingLevel(); $l->level = 'Beginner'; $l->is_guest_accessible = null;
    return ContentAccessConfig::isEarTrainingLevelAccessible($l, null, 3)['is_locked'];
});
$t->check('EarTraining Intermediate locked + hide_sublisting', function () {
    Cache::flush();
    $l = new EarTrainingLevel(); $l->level = 'Intermediate'; $l->is_guest_accessible = null;
    $a = ContentAccessConfig::isEarTrainingLevelAccessible($l, null, 1);
    if (!$a['is_locked']) throw new \Exception("Should be locked");
    if (!$a['hide_sublisting']) throw new \Exception("Should hide sublisting");
    return true;
});

// === 4. GUEST ANALYTICS SERVICE ===
echo "\n--- 4. GUEST ANALYTICS SERVICE ---\n";

$t->check('GuestAnalyticsService instantiates', fn() => app(GuestAnalyticsService::class) instanceof GuestAnalyticsService);
$t->check('getOverviewStats() has required keys', function () {
    $s = app(GuestAnalyticsService::class)->getOverviewStats();
    foreach (['guest_sessions_today','guest_sessions_week','guest_sessions_month','unique_visitors_today','avg_pages_per_session','lock_hit_rate','total_requests_today'] as $k) {
        if (!array_key_exists($k, $s)) throw new \Exception("Missing: {$k}");
    }
    return true;
});
$t->check('getUserTierDistribution() has tier_1/tier_2/tier_3', function () {
    $d = app(GuestAnalyticsService::class)->getUserTierDistribution();
    foreach (['tier_1','tier_2','tier_3'] as $k) {
        if (!array_key_exists($k, $d)) throw new \Exception("Missing: {$k}");
    }
    return true;
});
$t->check('getDailySessionsChart(7) returns 7 days', function () {
    $c = app(GuestAnalyticsService::class)->getDailySessionsChart(7);
    if (count($c['dates']) !== 7) throw new \Exception("dates: " . count($c['dates']));
    if (count($c['guest_sessions']) !== 7) throw new \Exception("guest_sessions count mismatch");
    return true;
});
$t->check('getConversionFunnel() has required keys', function () {
    $f = app(GuestAnalyticsService::class)->getConversionFunnel();
    foreach (['guest_sessions','total_registered','tier1_users','subscribed_users','new_registrations','conversion_rate'] as $k) {
        if (!array_key_exists($k, $f)) throw new \Exception("Missing: {$k}");
    }
    return true;
});
$t->check('getRegistrationTrend(30) returns 30 days', function () {
    $r = app(GuestAnalyticsService::class)->getRegistrationTrend(30);
    if (count($r['dates']) !== 30) throw new \Exception("dates: " . count($r['dates']));
    return true;
});
$t->check('getContentEngagement() returns array', fn() => is_array(app(GuestAnalyticsService::class)->getContentEngagement(30, 10)));
$t->check('getTopLockedContent() returns array', fn() => is_array(app(GuestAnalyticsService::class)->getTopLockedContent(30, 10)));
$t->check('getActivityByTier() returns array', fn() => is_array(app(GuestAnalyticsService::class)->getActivityByTier(30)));

// === 5. GUEST ACTIVITY LOGGING ===
echo "\n--- 5. GUEST ACTIVITY LOGGING ---\n";

$t->check('GuestActivityLog can be created', function () {
    $log = GuestActivityLog::create([
        'session_id' => hash('sha256', 'test_ip|test_agent'), 'ip_address' => '127.0.0.1',
        'user_agent' => 'TestAgent/1.0', 'endpoint' => 'api/learnings', 'content_type' => 'learning',
        'content_id' => null, 'was_locked' => false, 'is_authenticated' => false,
        'user_subscription_tier' => null, 'user_id' => null, 'created_at' => now(),
    ]);
    return (bool) $log->id;
});
$t->check('Scopes: today()->guests()', fn() => GuestActivityLog::today()->guests()->count() >= 1);
$t->check('Scopes: thisWeek()->authenticated()', function () {
    GuestActivityLog::create([
        'session_id' => hash('sha256', 'auth|chrome'), 'ip_address' => '192.168.1.1',
        'user_agent' => 'Chrome/100', 'endpoint' => 'api/learnings/show/1', 'content_type' => 'learning',
        'content_id' => 1, 'was_locked' => false, 'is_authenticated' => true,
        'user_subscription_tier' => 'tier_1', 'user_id' => null, 'created_at' => now(),
    ]);
    return GuestActivityLog::thisWeek()->authenticated()->count() >= 1;
});
$t->check('Scopes: locked()', function () {
    GuestActivityLog::create([
        'session_id' => hash('sha256', 'locked|agent'), 'ip_address' => '10.0.0.1',
        'user_agent' => 'TestAgent', 'endpoint' => 'api/learnings/show/99', 'content_type' => 'learning',
        'content_id' => 99, 'was_locked' => true, 'is_authenticated' => false,
        'user_subscription_tier' => null, 'user_id' => null, 'created_at' => now(),
    ]);
    return GuestActivityLog::today()->locked()->count() >= 1;
});

// === 6. MIDDLEWARE URL PARSING ===
echo "\n--- 6. MIDDLEWARE URL PARSING ---\n";

$mw = new \App\Http\Middleware\TrackGuestActivity();
$parse = new \ReflectionMethod($mw, 'parseContentInfo');
$parse->setAccessible(true);

$t->check('Parses learnings/show/{id}', function () use ($mw, $parse) {
    [$type, $id] = $parse->invoke($mw, 'api/learnings/show/42');
    if ($type !== 'learning' || $id !== 42) throw new \Exception("{$type}:{$id}");
    return true;
});
$t->check('Parses ear-training/levels/quizzes/{id}', function () use ($mw, $parse) {
    [$type, $id] = $parse->invoke($mw, 'api/ear-training/levels/quizzes/7');
    if ($type !== 'ear_training' || $id !== 7) throw new \Exception("{$type}:{$id}");
    return true;
});
$t->check('Parses quiz/by-learning/{id}', function () use ($mw, $parse) {
    [$type, $id] = $parse->invoke($mw, 'api/quiz/by-learning/15');
    if ($type !== 'quiz' || $id !== 15) throw new \Exception("{$type}:{$id}");
    return true;
});
$t->check('Parses learnings/lessons listing', function () use ($mw, $parse) {
    [$type, $id] = $parse->invoke($mw, 'api/learnings/lessons');
    if ($type !== 'learning' || $id !== null) throw new \Exception("{$type}:{$id}");
    return true;
});
$t->check('Returns null for unknown paths', function () use ($mw, $parse) {
    [$type, $id] = $parse->invoke($mw, 'api/faq');
    return $type === null;
});

// === 7. ROUTE REGISTRATION ===
echo "\n--- 7. ROUTE REGISTRATION ---\n";

foreach (['guest-access.index','guest-access.update','guest-access.toggle-item','guest-access.preview','guest-analytics.index','guest-analytics.chart-data'] as $name) {
    $t->check("Route '{$name}' exists", function () use ($name) {
        return app('router')->getRoutes()->getByName($name) !== null;
    });
}

// === 8. DATA INTEGRITY ===
echo "\n--- 8. DATA INTEGRITY ---\n";

$t->check('All tier setting keys present', function () {
    $db = GuestAccessSetting::pluck('key')->toArray();
    $expected = [
        'tier1_limit_lesson','tier1_limit_core_theory','tier1_limit_case_study',
        'tier1_limit_fnh_architecture','tier1_limit_advanced_insight',
        'tier1_ear_training_beginner_levels','hidden_categories'
    ];
    foreach ($expected as $k) {
        if (!in_array($k, $db)) throw new \Exception("Missing: {$k}");
    }
    return true;
});
$t->check('guest_activity_logs has indexes', function () {
    $r = DB::select("SHOW INDEX FROM guest_activity_logs WHERE Key_name LIKE '%session%' OR Key_name LIKE '%created%'");
    return !empty($r);
});
$t->check('Learning::CATEGORIES has 5 values', fn() => Learning::CATEGORIES === ['lesson','core_theory','case_study','fnh_architecture','advanced_insight']);
$t->check('Learning fillable has is_guest_accessible', fn() => in_array('is_guest_accessible', (new Learning())->getFillable()));
$t->check('EarTrainingLevel fillable has is_guest_accessible', fn() => in_array('is_guest_accessible', (new EarTrainingLevel())->getFillable()));
$t->check('Learning casts is_guest_accessible as boolean', function () {
    $c = (new Learning())->getCasts();
    return isset($c['is_guest_accessible']) && $c['is_guest_accessible'] === 'boolean';
});
$t->check('User model has subscription methods', function () {
    $u = new User();
    return method_exists($u, 'getSubscriptionTier') && method_exists($u, 'hasActiveSubscription') && method_exists($u, 'hasTier');
});

// === 9. ANALYTICS WITH REAL TEST DATA ===
echo "\n--- 9. ANALYTICS WITH REAL TEST DATA ---\n";

$t->check('Analytics reflects test logs', function () {
    $s = app(GuestAnalyticsService::class)->getOverviewStats();
    if ($s['total_requests_today'] < 3) throw new \Exception("total_requests_today: {$s['total_requests_today']}");
    return true;
});
$t->check('Lock hit rate > 0', function () {
    $s = app(GuestAnalyticsService::class)->getOverviewStats();
    return $s['lock_hit_rate'] > 0;
});

// === CLEANUP ===
echo "\n--- CLEANUP ---\n";
$del = GuestActivityLog::whereIn('ip_address', ['127.0.0.1','192.168.1.1','10.0.0.1'])->delete();
echo "  Cleaned up {$del} test logs\n";
Cache::flush();
echo "  Flushed cache\n";

// === RESULTS ===
echo "\n=== TEST RESULTS ===\n";
echo "  Passed: {$t->passed}\n";
echo "  Failed: {$t->failed}\n";
echo "  Total:  " . ($t->passed + $t->failed) . "\n";

if (!empty($t->errors)) {
    echo "\n  Errors:\n";
    foreach ($t->errors as $err) echo "    -> {$err}\n";
}

echo "\n" . ($t->failed === 0 ? "  ALL TESTS PASSED!\n" : "  SOME TESTS FAILED!\n") . "\n";
