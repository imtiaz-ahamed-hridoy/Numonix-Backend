<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\AvailabilityCheck\AvailabilityCheckController;
use App\Http\Controllers\API\Product\ProductController;
use App\Http\Controllers\API\Booking\{BookingController, CartController};
use App\Http\Controllers\API\DynamicPage\DynamicPageController;
use App\Http\Controllers\API\SystemSetting\SystemSettingController;
use App\Http\Controllers\API\Faq\FaqController;
use App\Http\Controllers\API\Search\SearchController;
use App\Http\Controllers\Web\Backend\Activity\ActivityController;

// Route for System Setting
Route::get('/system-setting', [SystemSettingController::class, 'systemSetting']);

//faq related controller
Route::get('/faq', [FaqController::class, 'index']);

// Dynamic Pages routes
Route::get('/terms-and-conditions', [DynamicPageController::class, 'terms']);
Route::get('/privacy-policy', [DynamicPageController::class, 'privacy']);

// route for products
Route::get('/product/list', [ProductController::class, 'index']);
Route::get('/product/show/{id}', [ProductController::class, 'show']);

// product search
Route::get('/search', [SearchController::class, 'search']);
Route::get('/search/experience', [SearchController::class, 'searchByExperience']);
Route::get('/search/activity', [SearchController::class, 'searchByActivity']);
Route::post('/search/all-activitys', [SearchController::class, 'allActivitys']);


// route for booking
Route::get('/booking-check', [BookingController::class, 'bookingCheck']);
Route::get('/booking-store', [BookingController::class, 'bookingStore']);
//product avialability check
Route::post('/check-availability', [AvailabilityCheckController::class, 'checkAvailability']);

Route::get('/product/details', [BookingController::class, 'show']);
Route::get('/product/raw-data', [BookingController::class, 'rawData']);
Route::post('/book', [BookingController::class, 'book']);



// Cart Routes
Route::get('/cart', [CartController::class, 'getCart']);
Route::post('/cart/add', [CartController::class, 'addToCart']);
Route::post('/cart/remove', [CartController::class, 'removeFromCart']);
Route::post('/cart/apply-promo', [CartController::class, 'applyPromoCode']);
Route::post('/cart/apply-gift', [CartController::class, 'applyGiftCard']);
Route::get('/cart/questions', [CartController::class, 'getCartQuestions']);
Route::post('/cart/save-answers', [CartController::class, 'saveCartAnswers']);

// Booking Routes (Unified Cart + Direct)
Route::post('/bookings/create', [BookingController::class, 'create']);
Route::get('/bookings/index', [BookingController::class, 'index']);
Route::get('/bookings/show/{id}', [BookingController::class, 'show']);