<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\Auth\{LoginController, ProfileUpdateController, RegisterController};
use App\Http\Controllers\API\DynamicPage\DynamicPageController;
use App\Http\Controllers\API\Cookie\CookieSettingsController;
use App\Http\Controllers\API\Faq\FaqController;
use App\Http\Controllers\API\Notification\NotificationSettingsController;
use App\Http\Controllers\API\Quiz\QuizApiController;
use App\Http\Controllers\API\Review\ReviewController;
use App\Http\Controllers\API\Support\SupportController;
use App\Http\Controllers\API\SystemSetting\SystemSettingController;

use App\Http\Controllers\API\Lesson\LessonController;
use App\Http\Controllers\API\SocialLogin\SocialLoginController;
use App\Http\Controllers\API\PushNotification\FirebaseTokenController;
use App\Http\Controllers\API\UserProgress\UserProgressController;
use App\Http\Controllers\API\EarTraining\EarTrainingApiController;

// Route for System Setting
Route::get('/system-setting', [SystemSettingController::class, 'systemSetting']);

// Social Login
Route::post('/social/login', [SocialLoginController::class, 'socialLogin'])
    ->middleware('throttle:10,1'); // prevent brute-force abuse

Route::post('/social/apple/callback', [SocialLoginController::class, 'redirectCallbackApple'])
    ->middleware('throttle:10,1'); // prevent brute-force abuse

// Dynamic Pages routes
Route::get('/terms-of-use', [DynamicPageController::class, 'terms']);
Route::get('/privacy-policy', [DynamicPageController::class, 'privacy']);
Route::get('/welcome-guide', [DynamicPageController::class, 'welcome']);
Route::get('/tier-2-composition', [DynamicPageController::class, 'tier2Composition']);
Route::get('/glossary', [DynamicPageController::class, 'glossary']);
Route::get('/complete-glossary', [DynamicPageController::class, 'completeGlossary']);
Route::get('/about-fht', [DynamicPageController::class, 'aboutFHT']);
Route::get('/learning-fht', [DynamicPageController::class, 'learningFHT']);
Route::get('/membership-billing', [DynamicPageController::class, 'membershipBilling']);
Route::get('/app-usage-learning', [DynamicPageController::class, 'appUsageLearning']);
Route::get('/technical-issues', [DynamicPageController::class, 'technicalIssues']);
Route::get('/app-management', [DynamicPageController::class, 'appManagement']);

// support routes
Route::post('/support/contact', [SupportController::class, 'contact']);
Route::post('/support/bug-report', [SupportController::class, 'reportBug']);
Route::post('/support/feature-suggestion', [SupportController::class, 'suggestFeature']);

// Guest Routes
Route::group(['middleware' => 'guest:sanctum'], function () {
    Route::post('login', [LoginController::class, 'login']);
    Route::post('register', [RegisterController::class, 'register']);
    Route::post('email/verify/resend', [RegisterController::class, 'resendEmailVerifyOTP'])->middleware('throttle:2,1');
    Route::post('email/verify', [RegisterController::class, 'verifyEmail']);
    Route::post('password/forgot', [RegisterController::class, 'forgotPassword'])->middleware('throttle:3,1');
    Route::post('password/forgot/verify', [RegisterController::class, 'verifyForgotPasswordOTP']);
    Route::post('password/reset', [RegisterController::class, 'resetPassword'])->middleware('throttle:5,1');
});

Route::group(['middleware' => 'auth:sanctum'], function () {
    Route::post('/logout', [LoginController::class, 'logout']);
    Route::post('/logout/all', [LoginController::class, 'logoutAll']);
    Route::post('/profile', [LoginController::class, 'profileUpdate']);
    Route::post('/password/change', [LoginController::class, 'changePassword']);
    Route::get('/profile', [LoginController::class, 'profile']);

    // notification settings
    Route::get('/notification-settings-show', [NotificationSettingsController::class, 'show']);
    Route::post('/notification-settings-update', [NotificationSettingsController::class, 'update']);

    // cookie settings
    Route::get('/cookie-settings-show', [CookieSettingsController::class, 'show']);
    Route::post('/cookie-settings-update', [CookieSettingsController::class, 'update']);

    // Ear Training routes
    Route::get('/ear-training/levels', [EarTrainingApiController::class, 'levels']);
    Route::get('/ear-training/levels/quizzes/{levelId}', [EarTrainingApiController::class, 'quizzesByLevel']);
    Route::get('/ear-training/quizzes/questions/{quizId}', [EarTrainingApiController::class, 'questionsByQuiz']);
    Route::get('/ear-training/tonic-root-hint/{questionId}', [EarTrainingApiController::class, 'tonicRootHint']);
    Route::post('/ear-training/check-answer', [EarTrainingApiController::class, 'checkAnswer']);
    Route::post('/ear-training/next-question', [EarTrainingApiController::class, 'nextQuestion']);
    Route::post('/ear-training/previous-question', [EarTrainingApiController::class, 'previousQuestion']);

    Route::get('/notifications', [\App\Http\Controllers\API\Notification\NotificationController::class, 'index']);
    Route::post('/notifications/read/{id}', [\App\Http\Controllers\API\Notification\NotificationController::class, 'markAsRead']);
    Route::post('/notifications/read-all', [\App\Http\Controllers\API\Notification\NotificationController::class, 'markAllAsRead']);

    // profile update routes
    Route::get('/profile/manage-account', [ProfileUpdateController::class, 'manageAccount']);
    Route::post('/profile/details', [ProfileUpdateController::class, 'updateDetails']);
    Route::post('/profile/change-password', [ProfileUpdateController::class, 'changePassword']);
    Route::post('/profile/delete-account', [ProfileUpdateController::class, 'accountDelete']);




    // Lesson related controller
    Route::get('/lessons', [LessonController::class, 'index']);
    Route::get('/lessons/show/{lesson_id}', [LessonController::class, 'show']);
    Route::get('/lessons/summary/{lesson_id}', [LessonController::class, 'summary']);

    // Progress + Complete lessons
    Route::post('/lessons/completed', [LessonController::class, 'complete']);
    Route::post('/lessons/next', [LessonController::class, 'nextLesson']);
    Route::post('/lessons/previous', [LessonController::class, 'previousLesson']);
    Route::get('/lesson/summary/{lesson_id}', [LessonController::class, 'summary']);

    // faq related controller
    Route::get('/faq', [FaqController::class, 'index']);

    // review related controller
    Route::get('/reviews', [ReviewController::class, 'index']);
    Route::post('/reviews-store', [ReviewController::class, 'store']); // logged in user can add store
    Route::post('/reviews-update/{reviews}', [ReviewController::class, 'update']); // only creator can update
    Route::delete('/reviews-delete/{reviews}', [ReviewController::class, 'destroy']); // only creator can delete

    // quiz related controller (Simplified 3-table schema)
    // Quiz Routes

    Route::get('/quiz/questions', [QuizApiController::class, 'questions']);
    Route::get('/quiz/by-lesson/{lesson_id}', [QuizApiController::class, 'byLesson']);
    Route::post('/quiz/submit/{lesson_id}', [QuizApiController::class, 'submit']);
    Route::post('/quiz/check-answer', [QuizApiController::class, 'checkAnswer']);
    Route::get('/quiz/attempt-details/{id}', [QuizApiController::class, 'attemptDetails']);
    Route::post('/quiz/attempt-details/{id}', [QuizApiController::class, 'attemptDetails']);

    // User Progress
    Route::get('/user/progress', UserProgressController::class);

    // push notification
    // push notification
    Route::controller(FirebaseTokenController::class)->group(function () {
        Route::post('/firebase-token/add', 'updateFirebaseToken');
        Route::post('/firebase-token/delete', 'deleteFirebaseToken');
    });

    // Send custom notification
    Route::post('/notifications/send', [\App\Http\Controllers\API\Notification\NotificationController::class, 'sendCustom']);
});
