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

// Personalised feedback links remain accessible during and after the 30-day trial
Route::get('/founder/feedback/{token}', [\App\Http\Controllers\Web\Frontend\FounderReviewController::class, 'showByToken'])
    ->middleware('throttle:30,1')
    ->name('founder.feedback.show');
Route::post('/founder/feedback/{token}', [\App\Http\Controllers\Web\Frontend\FounderReviewController::class, 'submitByToken'])
    ->middleware('throttle:15,1')
    ->name('founder.feedback.submit');

// Exclusive 14-day Founder checkout redirect enforced via Laravel & Paddle
Route::get('/founder/checkout/{token}', [\App\Http\Controllers\API\Founder\FounderController::class, 'checkoutRedirect'])
    ->middleware('throttle:20,1')
    ->name('founder.checkout.redirect');

Route::middleware('auth')->prefix('founder')->group(function () {
    Route::get('/review', [\App\Http\Controllers\Web\Frontend\FounderReviewController::class, 'show'])
        ->name('founder.review.show');
    Route::post('/review', [\App\Http\Controllers\Web\Frontend\FounderReviewController::class, 'submit'])
        ->name('founder.review.submit');
    Route::get('/review/thank-you', [\App\Http\Controllers\Web\Frontend\FounderReviewController::class, 'thankyou'])
        ->name('founder.review.thankyou');
});

// ── Subscription success & Paddle checkout pages ───────────────────────────
Route::get('/paddle/checkout', function (\Illuminate\Http\Request $request) {
    $rawTxn = (string) $request->query('_ptxn', '');
    $transactionId = preg_match('/^txn_[A-Za-z0-9]+$/', $rawTxn) ? $rawTxn : null;
    $summary = null;

    if ($transactionId && ! empty(config('cashier.api_key'))) {
        try {
            $tx = \Laravel\Paddle\Cashier::api('GET', "transactions/{$transactionId}")->json('data') ?? null;
            if (is_array($tx)) {
                $totalMinor = (int) ($tx['details']['totals']['total'] ?? 0);
                $currency = (string) ($tx['currency_code'] ?? 'GBP');
                $priceId = (string) ($tx['items'][0]['price_id'] ?? $tx['items'][0]['price']['id'] ?? '');
                $label = match ($priceId) {
                    (string) config('cashier.founder_price_id') => 'Tier 2 (Founder)',
                    (string) config('cashier.tier_3_price_id')  => 'Tier 2',
                    (string) config('cashier.tier_2_price_id')  => 'Tier 1',
                    default => (string) ($tx['items'][0]['price']['description'] ?? 'NumoniX Membership'),
                };
                $symbol = $currency === 'GBP' ? '£' : $currency . ' ';
                $summary = [
                    'label'  => $label,
                    'amount' => $symbol . number_format($totalMinor / 100, 2) . ' / month',
                ];
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::debug('Could not fetch Paddle transaction preview: ' . $e->getMessage());
        }
    }

    return view('frontend.subscription.paddle-checkout', compact('transactionId', 'summary'));
})->name('paddle.checkout.page');

Route::get('/subscription/success', function () {
    return view('frontend.subscription.success');
})->name('subscription.success');

Route::middleware('auth')->get('/staging/membership', function () {
    $user = auth()->user();
    $canTestFounderRate = $user->isEligibleForFounderRate() || strtolower((string) $user->role) === 'admin';

    return view('frontend.subscription.staging-checkout', compact('user', 'canTestFounderRate'));
})->name('staging.membership');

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
