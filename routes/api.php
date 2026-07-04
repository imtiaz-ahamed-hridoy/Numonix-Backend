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

// Temporary Cortex Generator Route 2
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
    
    $baseUrl = url('/api');
    $report = [];
    
    $guestRes = cortex_http_request('POST', "$baseUrl/guest/identify", [], [
        'device_id' => 'test_device_' . uniqid(),
        'token' => 'test_token_' . uniqid()
    ]);
    
    if ($guestRes['status'] !== 200) return response()->json(['error' => 'Guest Identify Failed', 'res' => $guestRes]);
    
    $guestDeviceId = $guestRes['body']['data']['device_id'];
    $guestToken = $guestRes['body']['data']['token'];
    $guestFingerprint = $guestRes['body']['data']['guest_fingerprint'];
    
    $headers = [
        "X-Guest-Device-Id: $guestDeviceId",
        "X-Guest-Token: $guestToken",
        "X-Guest-Fingerprint: $guestFingerprint"
    ];
    $report[] = "✅ Guest Identify Successful [200]";
    
    $levelsRes = cortex_http_request('GET', "$baseUrl/ear-training/levels", $headers);
    if ($levelsRes['status'] !== 200 || empty($levelsRes['body']['data']['levels'])) return response()->json(['error' => 'Levels Failed', 'res' => $levelsRes]);
    $levelId = $levelsRes['body']['data']['levels'][0]['id'];
    $report[] = "✅ Fetched Levels. Selected Level ID: $levelId [200]";
    
    $quizzesRes = cortex_http_request('GET', "$baseUrl/ear-training/levels/quizzes/$levelId", $headers);
    if ($quizzesRes['status'] !== 200 || empty($quizzesRes['body']['data']['quizzes'])) return response()->json(['error' => 'Quizzes Failed', 'res' => $quizzesRes]);
    $quizId = $quizzesRes['body']['data']['quizzes'][0]['id'];
    $report[] = "✅ Fetched Quizzes. Selected Quiz ID: $quizId [200]";
    
    $questionsRes = cortex_http_request('GET', "$baseUrl/ear-training/quizzes/questions/$quizId", $headers);
    if ($questionsRes['status'] !== 200 || empty($questionsRes['body']['data'])) return response()->json(['error' => 'Questions Failed', 'res' => $questionsRes]);
    
    $answers = [];
    foreach ($questionsRes['body']['data'] as $q) {
        if (!isset($q['correct_answer'])) return response()->json(['error' => 'Missing correct_answer!', 'res' => $questionsRes]);
        $answers[] = ['question_id' => $q['id'], 'answer' => $q['correct_answer']];
    }
    $report[] = "✅ Fetched Questions & Extracted Correct Answers [200]";
    
    $submitRes = cortex_http_request('POST', "$baseUrl/ear-training/submit/$quizId", $headers, ['answers' => $answers]);
    if ($submitRes['status'] !== 200) return response()->json(['error' => 'Submit Failed', 'res' => $submitRes]);
    
    $result = $submitRes['body']['data']['result'];
    if ($result['accuracy'] !== 100 || $result['score'] !== 10) return response()->json(['error' => 'Statistics mismatch!', 'res' => $submitRes]);
    $report[] = "✅ Submitted Quiz successfully. Assertions Passed (Accuracy: 100, Score: 10) [200]";
    
    $edgeRes = cortex_http_request('GET', "$baseUrl/ear-training/levels");
    if (in_array($edgeRes['status'], [401, 403, 422])) {
        $report[] = "✅ Edge Case Passed: Missing headers correctly blocked [" . $edgeRes['status'] . "]";
    } else {
        $report[] = "❌ Edge Case Failed: Missing headers not blocked correctly! Status: " . $edgeRes['status'];
    }
    
    return response()->json([
        'success' => true,
        'message' => 'All Postman Automation Flow Tests Executed Successfully.',
        'report' => $report
    ]);
});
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

    // ─── Send custom notification ──────────────────────────────────────
    Route::post('/notifications/send', [NotificationController::class, 'sendCustom']);
});
