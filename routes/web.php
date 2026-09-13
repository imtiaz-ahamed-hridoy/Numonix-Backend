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

// ─── Local Development & Maintenance Routes (Disabled in Production) ───────
if (app()->environment('local')) {
    Route::get('/run-migrate', function () {
        Artisan::call('migrate');
        return 'Database migration successfully!';
    });

    Route::get('/run-migrate-fresh', function () {
        Artisan::call('migrate:fresh');
        return 'Database migration fresh successfully!';
    });

    Route::get('/run-seed', function () {
        Artisan::call('db:seed');
        return 'Database seeding completed successfully!';
    });

    Route::get('/storage-link', function () {
        Artisan::call('storage:link');
        return 'Storage link created successfully!';
    });

    Route::get('/clear-config', function () {
        Artisan::call('optimize:clear');
        Artisan::call('config:clear');
        Artisan::call('cache:clear');
        Artisan::call('route:clear');
        Artisan::call('view:clear');
        return 'Config cache cleared successfully!';
    });

    Route::get('/db-tables', function () {
        $databaseName = env('DB_DATABASE');
        $tables = DB::select("SHOW TABLES");

        $key = 'Tables_in_' . $databaseName;
        $tableNames = array_map(fn($table) => $table->$key, $tables);

        return response()->json($tableNames);
    });

    Route::get('/fix-server-issues', function () {
        Artisan::call('optimize:clear');
        return response()->json([
            'status' => 'success',
            'message' => 'Server maintenance tasks completed.',
            'details' => ["Laravel optimize:clear executed."]
        ]);
    });

    Route::get('/show/{table}', function ($table) {
        $data = DB::table($table)->get();
        return $data;
    });

    Route::get('/route-list', function () {
        return Route::getRoutes();
    });

    Route::get('/api-route-list', function () {
        $routes = Route::getRoutes();
        $apiRoutes = [];
        foreach ($routes as $route) {
            if (strpos($route->uri, 'api') !== false) {
                $apiRoutes[] = $route;
            }
        }
        return $apiRoutes;
    });
}


Route::middleware('auth')->prefix('founder')->group(function () {
    Route::get('/review', [\App\Http\Controllers\Web\Frontend\FounderReviewController::class, 'show'])->name('founder.review.show');
    Route::post('/review', [\App\Http\Controllers\Web\Frontend\FounderReviewController::class, 'submit'])->name('founder.review.submit');
    Route::get('/review/thank-you', [\App\Http\Controllers\Web\Frontend\FounderReviewController::class, 'thankyou'])->name('founder.review.thankyou');
});

Route::get('/subscription/success', function () {
    return view('frontend.subscription.success');
})->name('subscription.success');

require __DIR__ . '/auth.php';
