<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Web\Backend\{DashboardController, UserController};
use App\Http\Controllers\Web\Backend\Faq\FaqController;
use App\Http\Controllers\Web\Backend\Mail\MailController;
use App\Http\Controllers\Web\Backend\Review\ReviewController;
use App\Http\Controllers\Web\Backend\Stripe\StripeKeyController;
use App\Http\Controllers\Web\Backend\Dynamic\DynamicPage;
use App\Http\Controllers\Web\Backend\EmailLog\EmailLogController;
use App\Http\Controllers\Web\Backend\Quiz\{QuestionController, QuizController};

use App\Http\Controllers\Web\Backend\Lesson\LessonController;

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
Route::post('/faq/update/{id}', [FaqController::class, 'update'])->name('faq.update');
Route::delete('/faq/delete/{id}', [FaqController::class, 'destroy'])->name('faq.destroy');


//review
Route::get('/review', [ReviewController::class, 'index'])->name('review.index');
Route::get('/review/edit/{id}', [ReviewController::class, 'edit'])->name('review.edit');
Route::post('/review/update/{id}', [ReviewController::class, 'update'])->name('review.update');
Route::delete('/review/delete/{id}', [ReviewController::class, 'destroy'])->name('review.destroy');

//stripe
Route::get('/stripe/edit', [StripeKeyController::class, 'edit'])->name('stripe.edit');
Route::post('/stripe/update', [StripeKeyController::class, 'update'])->name('stripe.update');



//Lesson
Route::get('/lesson', [LessonController::class, 'index'])->name('lesson.index');
Route::get('/lesson/create', [LessonController::class, 'create'])->name('lesson.create');
Route::post('/lesson/store', [LessonController::class, 'store'])->name('lesson.store');
Route::get('/lesson/{id}', [LessonController::class, 'show'])->name('lesson.show');
Route::get('/lesson/edit/{id}', [LessonController::class, 'edit'])->name('lesson.edit');
Route::post('/lesson/update/{id}', [LessonController::class, 'update'])->name('lesson.update');
Route::delete('/lesson/delete/{id}', [LessonController::class, 'destroy'])->name('lesson.destroy');

//Quiz
Route::get('/quiz', [QuizController::class, 'index'])->name('quiz.index');
Route::get('/quiz/create', [QuizController::class, 'create'])->name('quiz.create');
Route::post('/quiz/store', [QuizController::class, 'store'])->name('quiz.store');
Route::get('/quiz/edit/{id}', [QuizController::class, 'edit'])->name('quiz.edit');
Route::post('/quiz/update/{id}', [QuizController::class, 'update'])->name('quiz.update');
Route::delete('/quiz/delete/{id}', [QuizController::class, 'destroy'])->name('quiz.destroy');

//Question
Route::get('/quiz/{quizId}/questions', [QuestionController::class, 'index'])->name('quiz.questions.index');
Route::get('/quiz/{quizId}/questions/create', [QuestionController::class, 'create'])->name('quiz.questions.create');
Route::post('/quiz/{quizId}/questions/store', [QuestionController::class, 'store'])->name('quiz.questions.store');
Route::get('/quiz/{quizId}/questions/edit/{id}', [QuestionController::class, 'edit'])->name('quiz.questions.edit');
Route::post('/quiz/{quizId}/questions/update/{id}', [QuestionController::class, 'update'])->name('quiz.questions.update');
Route::delete('/quiz/{quizId}/questions/delete/{id}', [QuestionController::class, 'destroy'])->name('quiz.questions.destroy');
