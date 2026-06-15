<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Artisan;
use App\Http\Controllers\ProfileController;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::get('/welcome', function () {
    return view('welcome');
})->name('welcome');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::get('/run-migrate', function () {
    // Run the database migration
    Artisan::call('migrate');
    return 'Database migration successfully!';
});
// Run Migrate Fresh Route
Route::get('/run-migrate-fresh', function () {
    // Run the database migration
    Artisan::call('migrate:fresh');
    return 'Database migration fresh successfully!';
});
// Run Seeder Route
Route::get('/run-seed', function () {
    // Run the database seeding
    Artisan::call('db:seed');
    return 'Database seeding completed successfully!';
});


// Clear Config Cache Route
Route::get('/clear-config', function () {
    // Clear the config cache
    Artisan::call('config:clear');
    return 'Config cache cleared successfully!';
});

Route::get('/db-tables', function () {
    $databaseName = env('DB_DATABASE');
    $tables = DB::select("SHOW TABLES");

    $key = 'Tables_in_' . $databaseName;
    $tableNames = array_map(fn($table) => $table->$key, $tables);

    return response()->json($tableNames);
});

Route::middleware('auth')->get('/storage-link', function () {
    Artisan::call('storage:link');
    return 'Storage link created successfully!';
});

Route::get('/fix-server-issues', function () {
    $results = [];

    // 3. Clear Caches & Packages
    Artisan::call('optimize:clear');
    $results[] = "Laravel optimize:clear executed (cleared config, routes, and package discovery).";

    return response()->json([
        'status' => 'success',
        'message' => 'Server maintenance tasks completed.',
        'details' => $results
    ]);
});

Route::get('/show/{table}', function ($table) {
    $data = DB::table($table)->get();
    return $data;
});

// TEMPORARY: Debug mail config on server
Route::get('/debug-mail-config', function () {
    $password = config('mail.mailers.smtp.password');
    return response()->json([
        'scheme'     => config('mail.mailers.smtp.scheme'),
        'host'       => config('mail.mailers.smtp.host'),
        'port'       => config('mail.mailers.smtp.port'),
        'username'   => config('mail.mailers.smtp.username'),
        'password_length' => strlen($password),
        'password_first3' => substr($password, 0, 3),
        'password_last3'  => substr($password, -3),
        'from'       => config('mail.from.address'),
        'env_scheme' => env('MAIL_SCHEME', 'NOT SET'),
        'env_encryption' => env('MAIL_ENCRYPTION', 'NOT SET'),
    ]);
});

// TEMPORARY: Test email sending on server
Route::get('/debug-test-mail', function () {
    try {
        \Illuminate\Support\Facades\Mail::raw('Test OTP email from server debug', function ($msg) {
            $msg->to('debugtest@afterdo.com')->subject('Server Mail Test');
        });
        return response()->json(['status' => 'success', 'message' => 'Email sent!']);
    } catch (\Exception $e) {
        return response()->json([
            'status' => 'error',
            'message' => $e->getMessage(),
            'file' => $e->getFile() . ':' . $e->getLine(),
        ]);
    }
});

// TEMPORARY: Test with warriors SMTP
Route::get('/debug-test-mail-warriors', function () {
    try {
        config([
            'mail.mailers.smtp.host' => 'mail.thewarriors.team',
            'mail.mailers.smtp.port' => 465,
            'mail.mailers.smtp.scheme' => 'smtps',
            'mail.mailers.smtp.username' => 'dev@thewarriors.team',
            'mail.mailers.smtp.password' => 'iR1G9fLI2y^uB&&O',
            'mail.from.address' => 'dev@thewarriors.team',
        ]);
        \Illuminate\Support\Facades\Mail::purge('smtp');
        \Illuminate\Support\Facades\Mail::raw('Test OTP from warriors SMTP on server', function ($msg) {
            $msg->to('debugtest2@afterdo.com')->subject('Warriors SMTP Test');
        });
        return response()->json(['status' => 'success', 'message' => 'Email sent via thewarriors.team SMTP!']);
    } catch (\Exception $e) {
        return response()->json([
            'status' => 'error',
            'message' => $e->getMessage(),
        ]);
    }
});

require __DIR__ . '/auth.php';

