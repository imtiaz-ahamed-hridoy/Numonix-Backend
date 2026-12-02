<?php

use Illuminate\Support\Facades\Route;
use Laravel\Paddle\Http\Controllers\WebhookController as PaddleWebhookController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| All Breeze scaffold (profile, welcome, /register) and maintenance routes
| (/run-seed, /run-migrate, /storage-link, /clear-config, /fix-server-issues)
| removed per Lee West's production instructions (Nov 2025).
|
| Maintenance operations must now run only via deploy.sh (SSH) or
| php artisan commands directly on the server.
|
*/

// Root → admin login
Route::get('/', function () {
    return redirect()->route('login');
});

// ── Founder Programme ────────────────────────────────────────────────────────
Route::get('/founder/activate/{token}', [\App\Http\Controllers\API\Founder\FounderController::class, 'activate'])
    ->middleware('throttle:10,1')
    ->name('web.founder.activate');

Route::middleware('auth')->prefix('founder')->group(function () {
    Route::get('/review', [\App\Http\Controllers\Web\Frontend\FounderReviewController::class, 'show'])
        ->name('founder.review.show');
    Route::post('/review', [\App\Http\Controllers\Web\Frontend\FounderReviewController::class, 'submit'])
        ->name('founder.review.submit');
    Route::get('/review/thank-you', [\App\Http\Controllers\Web\Frontend\FounderReviewController::class, 'thankyou'])
        ->name('founder.review.thankyou');
});

// ── Subscription success page ────────────────────────────────────────────────
Route::get('/subscription/success', function () {
    return view('frontend.subscription.success');
})->name('subscription.success');

// ── Auth routes (login, logout, password reset only — register removed) ──────
require __DIR__ . '/auth.php';

// ── Paddle Webhook ────────────────────────────────────────────────────────────
// Cashier registers its own route but we override it here to prepend our
// payload-validation middleware (prevents 500 on malformed/empty requests).
// CSRF is already excepted for this path in bootstrap/app.php.
Route::post('/paddle/webhook', PaddleWebhookController::class)
    ->middleware('paddle.payload.validate')
    ->name('cashier.webhook');

// ── Media / Storage Fallbacks ────────────────────────────────────────────────
// Secure file serving with realpath() path-traversal containment.
// Rejects: directory traversal (../%2e), null bytes, PHP files, paths that
// escape the allowed storage roots.
// The public_path($path) fallback was removed — it exposed arbitrary public/
// files (including index.php) through the /storage/ URL namespace.

Route::get('/storage/{path}', function (string $path) {
    // Reject immediately on suspicious patterns
    if (
        str_contains($path, '..') ||
        str_contains($path, "\0") ||
        str_contains(urldecode($path), '..') ||
        preg_match('/\.(php[0-9]?|phtml|phar|htaccess|env)$/i', $path)
    ) {
        abort(404);
    }

    $root = storage_path('app/public');

    // 1. Direct storage/app/public
    $candidate = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $path);
    $real = realpath($candidate);
    if ($real !== false && str_starts_with($real, realpath($root)) && is_file($real)) {
        return response()->file($real, ['Cache-Control' => 'public, max-age=86400']);
    }

    // 2. Sub-folder under uploads (storage/app/public/uploads/… then public/uploads/…)
    if (str_starts_with($path, 'uploads/')) {
        $sub = substr($path, strlen('uploads/'));
        $candidate2 = $root . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $sub);
        $real2 = realpath($candidate2);
        if ($real2 !== false && str_starts_with($real2, realpath($root)) && is_file($real2)) {
            return response()->file($real2, ['Cache-Control' => 'public, max-age=86400']);
        }

        $publicUploadsRoot = public_path('uploads');
        $candidate3 = $publicUploadsRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $sub);
        $real3 = realpath($candidate3);
        if ($real3 !== false && str_starts_with($real3, realpath($publicUploadsRoot)) && is_file($real3)) {
            return response()->file($real3, ['Cache-Control' => 'public, max-age=86400']);
        }
    }

    abort(404);
})->where('path', '.*');

Route::get('/uploads/{path}', function (string $path) {
    // Reject immediately on suspicious patterns
    if (
        str_contains($path, '..') ||
        str_contains($path, "\0") ||
        str_contains(urldecode($path), '..') ||
        preg_match('/\.(php[0-9]?|phtml|phar|htaccess|env)$/i', $path)
    ) {
        abort(404);
    }

    $uploadsRoot = public_path('uploads');
    $storageRoot = storage_path('app/public');

    // 1. public/uploads/…
    $candidate1 = $uploadsRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $path);
    $real1 = realpath($candidate1);
    if ($real1 !== false && str_starts_with($real1, realpath($uploadsRoot)) && is_file($real1)) {
        return response()->file($real1, ['Cache-Control' => 'public, max-age=86400']);
    }

    // 2. storage/app/public/uploads/…
    $candidate2 = $storageRoot . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $path);
    $real2 = realpath($candidate2);
    if ($real2 !== false && str_starts_with($real2, realpath($storageRoot)) && is_file($real2)) {
        return response()->file($real2, ['Cache-Control' => 'public, max-age=86400']);
    }

    // 3. storage/app/public/… (direct, no uploads/ prefix)
    $candidate3 = $storageRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $path);
    $real3 = realpath($candidate3);
    if ($real3 !== false && str_starts_with($real3, realpath($storageRoot)) && is_file($real3)) {
        return response()->file($real3, ['Cache-Control' => 'public, max-age=86400']);
    }

    abort(404);
})->where('path', '.*');
