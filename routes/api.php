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

// Route for System Setting
Route::get('/system-setting', [SystemSettingController::class, 'systemSetting']);

// Public FAQ endpoint — single endpoint, sections as keys with items
Route::get('/faq', [FaqController::class, 'index']);

// Public reviews endpoint
Route::get('/reviews', [ReviewController::class, 'index']);

// Social Login
Route::post('/social/login', [SocialLoginController::class, 'socialLogin'])
    ->middleware('throttle:10,1'); // prevent brute-force abuse

Route::post('/social/apple/callback', [SocialLoginController::class, 'redirectCallbackApple'])
    ->middleware('throttle:10,1'); // prevent brute-force abuse

// support routes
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
    // New main profile endpoint
    Route::get('/profile', [ProfileUpdateController::class, 'profile']);
    // New data download request endpoint
    Route::post('/profile/download-my-data', [ProfileUpdateController::class, 'downloadMyData']);
    Route::post('/logout', [LoginController::class, 'logout']);
    Route::post('/logout/all', [LoginController::class, 'logoutAll']);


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
    Route::get('/ear-training/level-complete/{levelId}', [EarTrainingApiController::class, 'levelComplete']);

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::post('/notifications/read/{id}', [NotificationController::class, 'markAsRead']);
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead']);

    // profile update routes
    Route::get('/profile/manage-account', [ProfileUpdateController::class, 'manageAccount']);
    Route::post('/profile/details', [ProfileUpdateController::class, 'updateDetails']);
    Route::post('/profile/change-password', [ProfileUpdateController::class, 'changePassword']);
    Route::post('/profile/delete-account', [ProfileUpdateController::class, 'accountDelete']);


    // Learning related controller
    Route::get('/learnings', [LearningController::class, 'index']);
    Route::get('/learnings/lessons', [LearningController::class, 'lessons']);
    Route::get('/learnings/core-theory', [LearningController::class, 'coreTheory']);
    Route::get('/learnings/advanced-insights', [LearningController::class, 'advancedInsights']);
    Route::get('/learnings/show/{id}', [LearningController::class, 'show']);
    Route::get('/learnings/summary/{id}', [LearningController::class, 'summary']);

    // Progress + Complete learnings
    Route::post('/learnings/completed', [LearningController::class, 'complete']);
    Route::post('/learnings/next', [LearningController::class, 'nextLearning']);
    Route::post('/learnings/previous', [LearningController::class, 'previousLearning']);

    // review related controller (store/update/delete stay protected)
    Route::post('/reviews-store', [ReviewController::class, 'store']); 
    Route::post('/reviews-update/{reviews}', [ReviewController::class, 'update']); 
    Route::delete('/reviews-delete/{reviews}', [ReviewController::class, 'destroy']); 

    // Quiz Routes
    Route::get('/quiz/questions', [QuizApiController::class, 'questions']);
    Route::get('/quiz/by-learning/{learning_id}', [QuizApiController::class, 'byLearning']);
    Route::post('/quiz/submit/{learning_id}', [QuizApiController::class, 'submit']);
    Route::post('/quiz/check-answer', [QuizApiController::class, 'checkAnswer']);
    Route::get('/quiz/review/{attempt_id}', [QuizApiController::class, 'review']);
    Route::get('/quiz/review-by-learning/{learning_id}', [QuizApiController::class, 'reviewByLearning']);
    Route::post('/quiz/retry/{learning_id}', [QuizApiController::class, 'retry']);
    Route::get('/quiz/attempt-details/{id}', [QuizApiController::class, 'attemptDetails']);

    // User Progress
    Route::get('/user/progress', UserProgressController::class);

    // push notification
    Route::controller(FirebaseTokenController::class)->group(function () {
        Route::post('/firebase-token/add', 'updateFirebaseToken');
        Route::post('/firebase-token/delete', 'deleteFirebaseToken');
    });

    // Send custom notification
    Route::post('/notifications/send', [NotificationController::class, 'sendCustom']);
});
