<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Web\Backend\{DashboardController, UserController};
use App\Http\Controllers\Web\Backend\Faq\FaqController;
use App\Http\Controllers\Web\Backend\Mail\MailController;
use App\Http\Controllers\Web\Backend\Review\ReviewController;
use App\Http\Controllers\Web\Backend\Stripe\StripeKeyController;
use App\Http\Controllers\Web\Backend\Activity\ActivityController;
use App\Http\Controllers\Web\Backend\Dynamic\DynamicPage;
use App\Http\Controllers\Web\Backend\EmailLog\EmailLogController;
use App\Http\Controllers\Web\Backend\Cities\CitiesController;
use App\Http\Controllers\Web\Backend\Categories\CategoryController;
use App\Http\Controllers\Web\Backend\Product\TempProductController;
use App\Http\Controllers\Web\Backend\Product\ProductController;
use App\Http\Controllers\Web\Backend\AvailabilityCheck\AvailabilityCheckController;

// Route for Dashboard
Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

// Route for Users Page
Route::get('/user', [UserController::class, 'index'])->name('user.index');
Route::get('/user/create', [UserController::class, 'create'])->name('user.create');
Route::get('/user/{id}', [UserController::class, 'show'])->name('user.show');
Route::post('/user/store', [UserController::class, 'store'])->name('user.store');
Route::get('/user/edit/{id}', [UserController::class, 'edit'])->name('user.edit');
Route::patch('/user/update/{id}', [UserController::class, 'update'])->name('user.update');
Route::delete('/user/destroy/{id}', [UserController::class, 'destroy'])->name('user.destroy');

// Route for Dynamic Page
Route::get('/page', [DynamicPage::class, 'index'])->name('page.index');
Route::get('/page/create', [DynamicPage::class, 'create'])->name('page.create');
Route::post('/page/store', [DynamicPage::class, 'store'])->name('page.store');
Route::get('/page/edit/{id}', [DynamicPage::class, 'edit'])->name('page.edit');
Route::patch('/page/update/{id}', [DynamicPage::class, 'update'])->name('page.update');
Route::delete('/page/destroy/{id}', [DynamicPage::class, 'destroy'])->name('page.destroy');

//backend mail send
Route::get('/mail/tempalte', [MailController::class, 'index'])->name('mail.index');
Route::get('/mail/tempalte/create', [MailController::class, 'create'])->name('mail.create');
Route::post('/mail/tempalte/create', [MailController::class, 'store'])->name('mail.store');
Route::get('/mail/tempalte/edit/{id}', [MailController::class, 'edit'])->name('mail.edit');
Route::post('/mail/tempalte/update/{id}', [MailController::class, 'update'])->name('mailTemp.update');
Route::delete('/mail/tempalte/delete/{id}', [MailController::class, 'destroy'])->name('mail.destroy');

// send email Log
Route::get('/mail', [EmailLogController::class, 'index'])->name('email.index');
Route::get('/mail/send', [EmailLogController::class, 'create'])->name('email.create');
Route::post('/mail/send', [EmailLogController::class, 'sendBulkMail'])->name('send.bulk.mail');
Route::delete('/mail/delete/{id}', [EmailLogController::class, 'destroy'])->name('email.destroy');


//faq
Route::get('/faq', [FaqController::class, 'index'])->name('faq.index');
Route::get('/faq/create', [FaqController::class, 'create'])->name('faq.create');
Route::post('/faq/create', [FaqController::class, 'store'])->name('faq.store');
Route::get('/faq/{id}', [FaqController::class, 'show'])->name('faq.show');
Route::get('/faq/edit/{id}', [FaqController::class, 'edit'])->name('faq.edit');
Route::put('/faq/update/{id}', [FaqController::class, 'update'])->name('faq.update');
Route::delete('/faq/delete/{id}', [FaqController::class, 'destroy'])->name('faq.destroy');


//review
Route::get('/review', [ReviewController::class, 'index'])->name('review.index');
Route::get('/review/edit/{id}', [ReviewController::class, 'edit'])->name('review.edit');
Route::put('/review/update/{id}', [ReviewController::class, 'update'])->name('review.update');
Route::delete('/review/delete/{id}', [ReviewController::class, 'destroy'])->name('review.destroy');
Route::get('/activity-logs', [ActivityController::class, 'index'])->name('activity.index');
Route::delete('/activity/delete/{id}', [ActivityController::class, 'destroy'])->name('activity.destroy');
Route::get('/stripe/edit', [StripeKeyController::class, 'edit'])->name('stripe.edit');
Route::put('/stripe/update', [StripeKeyController::class, 'update'])->name('stripe.update');

// Route for cities Resource Controller
Route::get('/cities', [CitiesController::class, 'index'])->name('cities.index');
Route::get('/cities/create', [CitiesController::class, 'create'])->name('cities.create');
Route::post('/cities/store', [CitiesController::class, 'store'])->name('cities.store');
Route::get('/cities/edit/{id}', [CitiesController::class, 'edit'])->name('cities.edit');
Route::put('/cities/update/{id}', [CitiesController::class, 'update'])->name('cities.update');
Route::delete('/cities/destroy/{id}', [CitiesController::class, 'destroy'])->name('cities.destroy');

//Route for category Resource Controller

Route::get('/category', [CategoryController::class, 'index'])->name('category.index');
Route::get('/category/create', [CategoryController::class, 'create'])->name('category.create');
Route::post('/category/store', [CategoryController::class, 'store'])->name('category.store');
Route::get('/category/edit/{id}', [CategoryController::class, 'edit'])->name('category.edit');
Route::put('/category/update/{id}', [CategoryController::class, 'update'])->name('category.update');
Route::delete('/category/destroy/{id}', [CategoryController::class, 'destroy'])->name('category.destroy');

//temp product bokun

Route::get('/temp-product', [TempProductController::class, 'index'])->name('tempProduct.index');
Route::get('/temp-products/{id}', [TempProductController::class, 'show'])->name('tempProduct.show');
Route::post('/temp-product/search', [TempProductController::class, 'search'])->name('tempProduct.search');
Route::post('/temp-products/bulk-import', [TempProductController::class, 'bulkImport'])->name('tempProduct.bulkImport');
Route::get('/temp-product/{id}', [TempProductController::class, 'getActivity'])->name('tempProduct.get');
Route::get('/temp-product/{id}/availability', [TempProductController::class, 'getAvailability'])->name('tempProduct.availability');
Route::get('/temp-product-list', [TempProductController::class, 'getAllProduct'])->name('tempProduct.list');
Route::delete('/temp-product/destroy/{id}', [TempProductController::class, 'destroy'])->name('tempProduct.destroy');
Route::delete('/temp-products/bulk-delete', [TempProductController::class, 'bulkDelete'])->name('tempProduct.bulkDelete');

//product

Route::get('/product', [ProductController::class, 'index'])->name('product.index');
Route::get('/product/create', [ProductController::class, 'create'])->name('product.create');
Route::post('/product/store', [ProductController::class, 'store'])->name('product.store');
Route::get('/product/edit/{id}', [ProductController::class, 'edit'])->name('product.edit');
Route::put('/product/update/{id}', [ProductController::class, 'update'])->name('product.update');
Route::delete('/product/destroy/{id}', [ProductController::class, 'destroy'])->name('product.destroy');

//availability check

Route::get('/availability', [AvailabilityCheckController::class, 'index'])->name('availability.index');

Route::get('/availability/create', [AvailabilityCheckController::class, 'create'])->name('availability.create');

Route::post('/availability/store', [AvailabilityCheckController::class, 'store'])->name('availability.store');

Route::get('/availability/edit/{id}', [AvailabilityCheckController::class, 'edit'])->name('availability.edit');

Route::put('/availability/update/{id}', [AvailabilityCheckController::class, 'update'])->name('availability.update');

Route::delete('/availability/delete/{id}', [AvailabilityCheckController::class, 'destroy'])->name('availability.destroy');
