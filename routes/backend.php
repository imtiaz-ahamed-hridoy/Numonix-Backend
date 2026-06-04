<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Web\Backend\{DashboardController, UserController};
use App\Http\Controllers\Web\Backend\Faq\FaqController;
use App\Http\Controllers\Web\Backend\Mail\MailController;
use App\Http\Controllers\Web\Backend\Review\ReviewController;
use App\Http\Controllers\Web\Backend\Stripe\StripeKeyController;
use App\Http\Controllers\Web\Backend\Cms\PageController as CmsPageController;
use App\Http\Controllers\Web\Backend\EmailLog\EmailLogController;
use App\Http\Controllers\Web\Backend\Notification\CustomNotificationController;
use App\Http\Controllers\Web\Backend\Quiz\{QuestionController, QuizController};
use App\Http\Controllers\Web\Backend\EarTraining\{EarTrainingLevelController, EarTrainingQuizController, EarTrainingQuestionController};
use App\Http\Controllers\Web\Backend\LearningController;
// Route for Dashboard
Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

// Route for Users Page
Route::get('/user', [UserController::class, 'index'])->name('user.index');
Route::get('/user/create', [UserController::class, 'create'])->name('user.create');
Route::get('/user/{id}', [UserController::class, 'show'])->name('user.show');
Route::post('/user/store', [UserController::class, 'store'])->name('user.store');
Route::get('/user/edit/{id}', [UserController::class, 'edit'])->name('user.edit');
Route::post('/user/update/{id}', [UserController::class, 'update'])->name('user.update');
Route::delete('/user/destroy/{id}', [UserController::class, 'destroy'])->name('user.destroy');



// Custom Notifications
Route::get('/custom-notifications', [CustomNotificationController::class, 'index'])->name('custom-notifications.index');
Route::post('/custom-notifications/send', [CustomNotificationController::class, 'send'])->name('custom-notifications.send');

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
Route::get('/review/create', [ReviewController::class, 'create'])->name('review.create');
Route::post('/review/store', [ReviewController::class, 'store'])->name('review.store');
Route::get('/review/edit/{id}', [ReviewController::class, 'edit'])->name('review.edit');
Route::post('/review/update/{id}', [ReviewController::class, 'update'])->name('review.update');
Route::delete('/review/delete/{id}', [ReviewController::class, 'destroy'])->name('review.destroy');

//stripe
Route::get('/stripe/edit', [StripeKeyController::class, 'edit'])->name('stripe.edit');
Route::post('/stripe/update', [StripeKeyController::class, 'update'])->name('stripe.update');



//Learning
Route::get('/learning', [LearningController::class, 'index'])->name('learning.index');
Route::get('/learning/create', [LearningController::class, 'create'])->name('learning.create');
Route::post('/learning/store', [LearningController::class, 'store'])->name('learning.store');
Route::get('/learning/{id}', [LearningController::class, 'show'])->name('learning.show');
Route::get('/learning/edit/{id}', [LearningController::class, 'edit'])->name('learning.edit');
Route::post('/learning/update/{id}', [LearningController::class, 'update'])->name('learning.update');
Route::delete('/learning/delete/{id}', [LearningController::class, 'destroy'])->name('learning.destroy');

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

// Ear Training Level
Route::get('/ear-training/levels', [EarTrainingLevelController::class, 'index'])->name('ear-training.levels.index');
Route::get('/ear-training/levels/create', [EarTrainingLevelController::class, 'create'])->name('ear-training.levels.create');
Route::post('/ear-training/levels/store', [EarTrainingLevelController::class, 'store'])->name('ear-training.levels.store');
Route::get('/ear-training/levels/edit/{id}', [EarTrainingLevelController::class, 'edit'])->name('ear-training.levels.edit');
Route::post('/ear-training/levels/update/{id}', [EarTrainingLevelController::class, 'update'])->name('ear-training.levels.update');
Route::delete('/ear-training/levels/delete/{id}', [EarTrainingLevelController::class, 'destroy'])->name('ear-training.levels.destroy');

// Ear Training Quiz
Route::get('/ear-training/levels/{levelId}/quizzes', [EarTrainingQuizController::class, 'index'])->name('ear-training.quizzes.index');
Route::post('/ear-training/levels/{levelId}/quizzes/store', [EarTrainingQuizController::class, 'store'])->name('ear-training.quizzes.store');
Route::get('/ear-training/quizzes/edit/{id}', [EarTrainingQuizController::class, 'edit'])->name('ear-training.quizzes.edit');
Route::post('/ear-training/quizzes/update/{id}', [EarTrainingQuizController::class, 'update'])->name('ear-training.quizzes.update');
Route::delete('/ear-training/quizzes/delete/{id}', [EarTrainingQuizController::class, 'destroy'])->name('ear-training.quizzes.destroy');

// Ear Training Question
Route::get('/ear-training/quizzes/{quizId}/questions', [EarTrainingQuestionController::class, 'index'])->name('ear-training.questions.index');
Route::get('/ear-training/quizzes/{quizId}/questions/create', [EarTrainingQuestionController::class, 'create'])->name('ear-training.questions.create');
Route::post('/ear-training/quizzes/{quizId}/questions/store', [EarTrainingQuestionController::class, 'store'])->name('ear-training.questions.store');
Route::get('/ear-training/quizzes/{quizId}/questions/edit/{id}', [EarTrainingQuestionController::class, 'edit'])->name('ear-training.questions.edit');
Route::post('/ear-training/quizzes/{quizId}/questions/update/{id}', [EarTrainingQuestionController::class, 'update'])->name('ear-training.questions.update');
Route::delete('/ear-training/quizzes/{quizId}/questions/delete/{id}', [EarTrainingQuestionController::class, 'destroy'])->name('ear-training.questions.destroy');

// CMS Pages management (with rich section builder)
Route::get('/cms/pages', [CmsPageController::class, 'index'])->name('cms.pages.index');
Route::get('/cms/pages/create', [CmsPageController::class, 'create'])->name('cms.pages.create');
Route::post('/cms/pages/store', [CmsPageController::class, 'store'])->name('cms.pages.store');
Route::get('/cms/pages/edit/{id}', [CmsPageController::class, 'edit'])->name('cms.pages.edit');
Route::post('/cms/pages/update/{id}', [CmsPageController::class, 'update'])->name('cms.pages.update');
Route::delete('/cms/pages/delete/{id}', [CmsPageController::class, 'destroy'])->name('cms.pages.destroy');

// Activity Logs
Route::get('/activity-logs', [\App\Http\Controllers\Web\Backend\ActivityLog\ActivityLogController::class, 'index'])->name('activity.index');
Route::delete('/activity-logs/delete/{id}', [\App\Http\Controllers\Web\Backend\ActivityLog\ActivityLogController::class, 'destroy'])->name('activity.destroy');

