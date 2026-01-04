<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\Auth\{LoginController, ProfileUpdateController, RegisterController};
use App\Http\Controllers\API\DynamicPage\DynamicPageController;
use App\Http\Controllers\API\Faq\FaqController;
use App\Http\Controllers\API\Review\ReviewController;
use App\Http\Controllers\API\SystemSetting\SystemSettingController;

// Route for System Setting
Route::get('/system-setting', [SystemSettingController::class, 'systemSetting']);

// Dynamic Pages routes
Route::get('/terms-and-conditions', [DynamicPageController::class, 'terms']);
Route::get('/privacy-policy', [DynamicPageController::class, 'privacy']);


Route::middleware(['guest'])->group(function () {

    //  Authentication routes
    Route::post('login', [LoginController::class, 'login']);
    Route::post('register', [RegisterController::class, 'register']);
    Route::post('resend_otp', [RegisterController::class, 'resend_otp']);
    Route::post('verify_otp', [RegisterController::class, 'verify_otp']);
    Route::post('forgot-password', [RegisterController::class, 'forgot_password']);
    Route::post('forgot-verify-otp', [RegisterController::class, 'forgot_verify_otp']);
    Route::post('reset-password', [RegisterController::class, 'reset_password']);

});

Route::group(['middleware' => 'auth:sanctum'], function ($router) {
    // common routes
    Route::get('/user-detail', [LoginController::class, 'userDetails']);
    Route::post('/logout', [LoginController::class, 'logout']);

    // profile update routes
    Route::post('/change-password', [ProfileUpdateController::class, 'changePassword']);
    Route::post('/account-delete', [ProfileUpdateController::class, 'accountDelete']);


    Route::post('/profile-avatar-upload', [ProfileUpdateController::class, 'profileAvatarUpload']);
    Route::post('/profile-avatar-remove', [ProfileUpdateController::class, 'profileAvatarRemove']);

    //review related controller
    Route::get('/reviews', [ReviewController::class, 'index']);
    Route::post('/reviews', [ReviewController::class, 'store']); //logged in user can add store
    Route::post('/reviews/{reviews}', [ReviewController::class, 'update']); //only creator can update
    Route::delete('/reviews/{reviews}', [ReviewController::class, 'destroy']);//only creator can delete

    //faq related controller
    Route::get('/faq', [FaqController::class, 'index']);

});

Route::prefix('v1')->middleware('api')->group(function () {
    require base_path('routes/api/v1/public.php');
    require base_path('routes/api/v1/auth.php');
});

Route::middleware(['auth:sanctum', 'verified'])->group(function () {
    require base_path('routes/api/v1/private.php');
});
