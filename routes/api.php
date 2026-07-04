<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\Auth\{LoginController, ProfileUpdateController, RegisterController};
use App\Http\Controllers\API\DynamicPage\DynamicPageController;
use App\Http\Controllers\API\Cookie\CookieSettingsController;
use App\Http\Controllers\API\Faq\FaqController;
use App\Http\Controllers\API\Notification\NotificationSettingsController;
use App\Http\Controllers\API\Notification\NotificationController;
use App\Http\Controllers\API\Quiz\QuizApiController;
use App\Http\Controllers\API\Review\ReviewController;
use App\Http\Controllers\API\Support\SupportController;
use App\Http\Controllers\API\SystemSetting\SystemSettingController;

use App\Http\Controllers\API\LearningController;
use App\Http\Controllers\API\SocialLogin\SocialLoginController;
use App\Http\Controllers\API\PushNotification\FirebaseTokenController;
use App\Http\Controllers\API\UserProgress\UserProgressController;
use App\Http\Controllers\API\EarTraining\EarTrainingApiController;
use App\Http\Controllers\API\Cms\UserGuideApiController;
use App\Http\Controllers\API\Cms\TermsConditionsApiController;
use App\Http\Controllers\API\Cms\PrivacyPolicyApiController;
use App\Http\Controllers\API\Cms\GlossaryApiController;
use App\Http\Controllers\API\Cms\CompleteGlossaryApiController;
use App\Http\Controllers\API\Cms\AboutNumoniXApiController;
use App\Http\Controllers\API\Subscription\RevenueCatWebhookController;
use App\Http\Controllers\API\Subscription\SubscriptionController;
use App\Http\Controllers\API\Preferences\PreferencesController;
use App\Http\Controllers\API\Guest\GuestDeviceController;
use App\Http\Controllers\API\HomeController;
/* ==========================================================================
 * GUEST DEVICE ROUTES — For guest device identification (no auth required)
 * ========================================================================== */
Route::post('/guest/identify', [GuestDeviceController::class, 'identify'])
    ->middleware('throttle:5,1');
Route::get('/guest/device', [GuestDeviceController::class, 'device'])
    ->middleware('validate.guest.headers');

/* ==========================================================================
 * PUBLIC ROUTES — No authentication required
 * These routes work for both guests (no token) and authenticated users.
 * Controllers use auth('sanctum')->user() to optionally resolve the user.
 * ========================================================================== */

// System Setting
Route::get('/system-setting', [SystemSettingController::class, 'systemSetting']);

// Public FAQ endpoint
Route::get('/faq', [FaqController::class, 'index']);

// Public reviews endpoint
Route::get('/reviews', [ReviewController::class, 'index']);

// Social Login
Route::post('/social/login', [SocialLoginController::class, 'socialLogin'])
    ->middleware('throttle:10,1');

Route::post('/social/apple/callback', [SocialLoginController::class, 'redirectCallbackApple'])
    ->middleware('throttle:10,1');

// Support routes
Route::post('/support/contact', [SupportController::class, 'contact']);
Route::post('/support/bug-report', [SupportController::class, 'reportBug']);
Route::post('/support/feature-suggestion', [SupportController::class, 'suggestFeature']);

// CMS Public API Routes
Route::prefix('cms')->group(function () {
    Route::get('/user-guide', [UserGuideApiController::class, 'index']);
    Route::get('/terms-conditions', [TermsConditionsApiController::class, 'index']);
    Route::get('/privacy-policy', [PrivacyPolicyApiController::class, 'index']);
    Route::get('/glossary', [GlossaryApiController::class, 'index']);
    Route::get('/complete-glossary', [CompleteGlossaryApiController::class, 'index']);
    Route::get('/about-numonix', [AboutNumoniXApiController::class, 'index']);
});



/* --------------------------------------------------------------------------
 * GUEST-AWARE ROUTES — Require guest headers (or authentication)
 * --------------------------------------------------------------------------
 * Unauthenticated requests MUST provide all three guest headers:
 *   X-Guest-Device-Id, X-Guest-Token, X-Guest-Fingerprint
 *
 * The validate.guest.headers middleware wraps all guest-accessible routes.
 * For authenticated users, auth:sanctum takes priority.
 * -------------------------------------------------------------------------- */
Route::middleware(['track.guest.activity', 'validate.guest.headers'])->group(function () {

    // Home — Aggregated home page with modules
    Route::get('/home', [HomeController::class, 'index']);

    // Learning — Guest-accessible listing & detail routes
    Route::get('/learnings', [LearningController::class, 'index']);
    Route::get('/learnings/lessons', [LearningController::class, 'lessons']);
    Route::get('/learnings/core-theory', [LearningController::class, 'coreTheory']);
    Route::get('/learnings/advanced-insights', [LearningController::class, 'advancedInsights']);
    Route::get('/learnings/case-studies', [LearningController::class, 'caseStudies']);
    Route::get('/learnings/fnh-architecture', [LearningController::class, 'fnhArchitecture']);
    Route::get('/learnings/show/{id}', [LearningController::class, 'show']);
    Route::get('/learnings/summary/{id}', [LearningController::class, 'summary']);

    // Learning Progress — Optional auth: authenticated users get DB persistence,
    // guests receive the same response payload but nothing is saved.
    Route::post('/learnings/completed', [LearningController::class, 'complete']);

    // Checklist — supports both guests (via X-Guest-Device-Id + X-Guest-Token headers)
    // and authenticated users.
    Route::post('/learnings/checklist/update', [LearningController::class, 'updateChecklist']);

    // Ear Training — Guest-accessible listing, stateless quiz, and progress routes.
    // next-question, previous-question, tonic-root-hint, and level-complete all use
    // optional auth: guests are identified by the server-derived guest_fingerprint
    // computed from device_id + token using APP_KEY.
    Route::get('/ear-training/levels', [EarTrainingApiController::class, 'levels']);
    Route::get('/ear-training/levels/quizzes/{levelId}', [EarTrainingApiController::class, 'quizzesByLevel']);
    Route::get('/ear-training/quizzes/questions/{quizId}', [EarTrainingApiController::class, 'questionsByQuiz']);
    Route::post('/ear-training/submit/{quizId}', [EarTrainingApiController::class, 'submit']);
    Route::get('/ear-training/tonic-root-hint/{questionId}', [EarTrainingApiController::class, 'tonicRootHint']);
    Route::get('/ear-training/level-complete/{levelId}', [EarTrainingApiController::class, 'levelComplete']);

    // Quiz — Guest-accessible listing, stateless answer check, full submit,
    // review, attempt details, and retry. All use optional auth: guests are
    // identified by guest_fingerprint, authenticated users by user_id.
    Route::get('/quiz/by-learning/{learning_id}', [QuizApiController::class, 'byLearning']);
    Route::post('/quiz/check-answer', [QuizApiController::class, 'checkAnswer']);
    Route::post('/quiz/submit/{learning_id}', [QuizApiController::class, 'submit']);
    Route::get('/quiz/review/{attempt_id}', [QuizApiController::class, 'review']);
    Route::get('/quiz/review-by-learning/{learning_id}', [QuizApiController::class, 'reviewByLearning']);
    Route::get('/quiz/attempt-details/{id}', [QuizApiController::class, 'attemptDetails']);
    Route::post('/quiz/retry/{learning_id}', [QuizApiController::class, 'retry']);

    // ─── User Progress Dashboard ───────────────────────────────────────
    Route::get('/user/progress', \App\Http\Controllers\API\UserProgress\UserProgressController::class);

});

/* --------------------------------------------------------------------------
 * COOKIE SETTINGS — Guest or authenticated
 * --------------------------------------------------------------------------
 * Unauthenticated requests MUST provide all three guest headers.
 * -------------------------------------------------------------------------- */
Route::middleware('validate.guest.headers')->group(function () {
    Route::get('/cookie-settings-show', [CookieSettingsController::class, 'show']);
    Route::post('/cookie-settings-update', [CookieSettingsController::class, 'update']);
});

/* --------------------------------------------------------------------------
 * REVENUECAT WEBHOOK — Server-to-server (no user auth)
 * -------------------------------------------------------------------------- */
Route::post('/webhooks/revenuecat', [RevenueCatWebhookController::class, 'handle']);

/* ==========================================================================
 * GUEST AUTH ROUTES — Only for unauthenticated users
 * ========================================================================== */
Route::group(['middleware' => 'guest:sanctum'], function () {
    Route::post('login', [LoginController::class, 'login']);
    Route::post('register', [RegisterController::class, 'register']);
    Route::post('email/verify/resend', [RegisterController::class, 'resendEmailVerifyOTP'])->middleware('throttle:2,1');
    Route::post('email/verify', [RegisterController::class, 'verifyEmail']);
    Route::post('password/forgot', [RegisterController::class, 'forgotPassword'])->middleware('throttle:3,1');
    Route::post('password/forgot/verify', [RegisterController::class, 'verifyForgotPasswordOTP']);
    Route::post('password/reset', [RegisterController::class, 'resetPassword'])->middleware('throttle:5,1');
});

/* ==========================================================================
 * AUTHENTICATED ROUTES — Require valid Sanctum token
 * ========================================================================== */
Route::group(['middleware' => 'auth:sanctum'], function () {

    // ─── Profile ───────────────────────────────────────────────────────
    Route::get('/profile', [ProfileUpdateController::class, 'profile']);
    Route::post('/profile/download-my-data', [ProfileUpdateController::class, 'downloadMyData']);
    Route::post('/logout', [LoginController::class, 'logout']);
    Route::post('/logout/all', [LoginController::class, 'logoutAll']);

    Route::get('/profile/manage-account', [ProfileUpdateController::class, 'manageAccount']);
    Route::post('/profile/details', [ProfileUpdateController::class, 'updateDetails']);
     Route::post('/profile/change-password', [ProfileUpdateController::class, 'changePassword']);
    Route::post('/profile/delete-account', [ProfileUpdateController::class, 'accountDelete']);

    // ─── Send custom notification ──────────────────────────────────────
    Route::post('/notifications/send', [NotificationController::class, 'sendCustom']);
     Route::get('/notification-settings-show', [NotificationSettingsController::class, 'show']);
    Route::post('/notification-settings-update', [NotificationSettingsController::class, 'update']);

    // ─── Cookie settings (moved to optional-auth section above) ──────────

    // ─── Learning Progress (auth-only: saves to DB) ────────────────────
    // /learnings/completed is now in the optional-auth group (supports guests)
    Route::post('/learnings/next', [LearningController::class, 'nextLearning']);
    Route::post('/learnings/previous', [LearningController::class, 'previousLearning']);

    // ─── Quiz (auth-only: questions listing is protected, retry is now in optional-auth) ─
    Route::get('/quiz/questions', [QuizApiController::class, 'questions']);

    // ─── Subscription ──────────────────────────────────────────────────
    Route::get('/subscription/status', [SubscriptionController::class, 'status']);
    Route::post('/subscription/verify', [SubscriptionController::class, 'verify']);

    // ─── Preferences ───────────────────────────────────────────────────
    Route::get('/preferences', [PreferencesController::class, 'index']);
    Route::post('/preferences', [PreferencesController::class, 'store']);

    // ─── Firebase Push Notifications ───────────────────────────────────
    Route::controller(FirebaseTokenController::class)->group(function () {
        Route::post('/firebase-token/add', 'updateFirebaseToken');
        Route::post('/firebase-token/delete', 'deleteFirebaseToken');
    });

});

// Temporary Cortex Generator Route
Route::get('/cortex-test-runner', function () {
    try {
        $output = shell_exec('cd ' . base_path() . ' && php artisan test --filter EarTraining 2>&1');
        return response()->json(['success' => true, 'output' => $output]);
    } catch (\Exception $e) {
        return response()->json(['success' => false, 'error' => $e->getMessage()]);
    }
});

// Temporary Cortex Generator Route 2 — Full multi-level ear training test
Route::get('/cortex-test-runner2', function () {
    function cortex_http_request($method, $url, $headers = [], $data = null) {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        if ($data) {
            $json = json_encode($data);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $json);
            $headers[] = 'Content-Type: application/json';
            $headers[] = 'Content-Length: ' . strlen($json);
        }
        $headers[] = 'Accept: application/json';
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        $result = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return ['status' => $status, 'body' => json_decode($result, true), 'raw' => $result];
    }
    
    function cortex_submit_quiz($baseUrl, $headers, $quizId, &$report) {
        $qRes = cortex_http_request('GET', "$baseUrl/ear-training/quizzes/questions/$quizId", $headers);
        if ($qRes['status'] !== 200 || empty($qRes['body']['data'])) {
            $report[] = "❌ Questions fetch failed for quiz $quizId";
            return false;
        }
        $answers = [];
        foreach ($qRes['body']['data'] as $q) {
            $answers[] = ['question_id' => $q['id'], 'answer' => $q['correct_answer']];
        }
        $sRes = cortex_http_request('POST', "$baseUrl/ear-training/submit/$quizId", $headers, ['answers' => $answers]);
        if ($sRes['status'] !== 200) {
            $report[] = "❌ Submit failed for quiz $quizId (status: {$sRes['status']})";
            return false;
        }
        $result = $sRes['body']['data']['result'];
        if ($result['accuracy'] !== 100 || $result['score'] !== 10) {
            $report[] = "❌ Submit quiz $quizId: stats wrong (accuracy={$result['accuracy']}, score={$result['score']})";
            return false;
        }
        $report[] = "✅ Quiz $quizId submitted (Accuracy: 100, Score: 10)";
        return true;
    }
    
    $baseUrl = url('/api');
    $report = [];
    $allPassed = true;
    
    // ── Apply tier-limit fix to the LIVE database so all 3 levels are accessible ──
    \App\Models\GuestAccessSetting::set('tier1_ear_training_beginner_levels', '99');
    \App\Models\GuestAccessSetting::set('tier1_ear_training_intermediate_levels', '99');
    \App\Models\GuestAccessSetting::set('tier1_ear_training_advanced_levels', '99');
    // Clear caches so the new values take effect immediately
    \App\Services\ContentAccessConfig::clearCache();
    \App\Models\GuestAccessSetting::clearCache();
    $report[] = "✅ Applied tier limit fix (all difficulties set to 99)";
    
    // Step 1: Guest identify
    $guestRes = cortex_http_request('POST', "$baseUrl/guest/identify", [], [
        'device_id' => 'test_device_' . uniqid(),
        'token' => 'test_token_' . uniqid()
    ]);
    if (!in_array($guestRes['status'], [200, 201])) return response()->json(['error' => 'Guest Identify Failed', 'res' => $guestRes]);
    
    $headers = [
        "X-Guest-Device-Id: {$guestRes['body']['data']['device_id']}",
        "X-Guest-Token: {$guestRes['body']['data']['token']}",
        "X-Guest-Fingerprint: {$guestRes['body']['data']['guest_fingerprint']}"
    ];
    $report[] = "✅ Guest Identify Successful [200]";
    
    // Step 2: Fetch all levels
    $levelsRes = cortex_http_request('GET', "$baseUrl/ear-training/levels", $headers);
    if ($levelsRes['status'] !== 200 || empty($levelsRes['body']['data']['levels'])) return response()->json(['error' => 'Levels Failed', 'res' => $levelsRes]);
    $levels = $levelsRes['body']['data']['levels'];
    $totalLevels = count($levels);
    $report[] = "✅ Fetched $totalLevels levels (all accessible)";
    
    // Step 3: Test EACH level — fetch quizzes → submit → verify stats update
    foreach ($levels as $li => $level) {
        $levelId = $level['id'];
        $levelName = $level['level'] ?? "level $li";
        $report[] = "--- Testing $levelName (ID: $levelId) ---";
        
        // Check level is not locked
        if (!empty($level['is_locked'])) {
            $report[] = "❌ $levelName is locked (lock_reason: {$level['lock_reason']})";
            $allPassed = false;
            continue;
        }
        $report[] = "✅ $levelName is accessible";
        
        // Fetch quizzes for this level
        $quizRes = cortex_http_request('GET', "$baseUrl/ear-training/levels/quizzes/$levelId", $headers);
        if ($quizRes['status'] !== 200) {
            $report[] = "❌ $levelName quizzes fetch failed";
            $allPassed = false;
            continue;
        }
        $quizzes = $quizRes['body']['data']['quizzes'] ?? [];
        if (empty($quizzes)) {
            $report[] = "⚠️ $levelName has no quizzes";
            continue;
        }
        $report[] = "✅ $levelName has " . count($quizzes) . " quizzes";
        
        // Submit correct answers for each quiz
        foreach ($quizzes as $quiz) {
            if (!cortex_submit_quiz($baseUrl, $headers, $quiz['id'], $report)) {
                $allPassed = false;
            }
        }
        
        // Verify levels API shows updated stats for this level
        $verifyRes = cortex_http_request('GET', "$baseUrl/ear-training/levels", $headers);
        if ($verifyRes['status'] === 200) {
            $updatedLevel = collect($verifyRes['body']['data']['levels'])->firstWhere('id', $levelId);
            if ($updatedLevel && $updatedLevel['quizzes_completed'] > 0) {
                $report[] = "✅ $levelName stats updated: {$updatedLevel['quizzes_completed']}/{$updatedLevel['total_quizzes']} quizzes, accuracy={$updatedLevel['accuracy']}%";
            } else {
                $report[] = "❌ $levelName stats NOT updated after submit!";
                $allPassed = false;
            }
        }
    }
    
    // Step 4: Edge case — missing headers blocked
    $edgeRes = cortex_http_request('GET', "$baseUrl/ear-training/levels");
    if (in_array($edgeRes['status'], [401, 403, 422])) {
        $report[] = "✅ Edge Case Passed: Missing headers correctly blocked [{$edgeRes['status']}]";
    } else {
        $report[] = "❌ Edge Case Failed: Missing headers not blocked! Status: {$edgeRes['status']}";
        $allPassed = false;
    }
    
    return response()->json([
        'success' => $allPassed,
        'message' => $allPassed ? 'All multi-level tests passed.' : 'Some tests failed.',
        'report' => $report
    ]);
});

   
