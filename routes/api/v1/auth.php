<?php

use App\Http\Controllers\API\Auth\LoginController;
use App\Http\Controllers\API\Auth\RegisterController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\Auth\ProfileUpdateController;
use App\Http\Controllers\API\Review\ReviewController;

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


});
