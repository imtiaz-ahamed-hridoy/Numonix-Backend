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

// Create Storage Symlink Route
Route::get('/storage-link', function () {
    Artisan::call('storage:link');
    return 'Storage link created successfully!';
});

// Clear Config Cache Route
Route::get('/clear-config', function () {
    // Clear the config cache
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

// Route::middleware('auth')->get('/storage-link', function () {
//     Artisan::call('storage:link');
//     return 'Storage link created successfully!';
// });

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

Route::get('/route-list', function () {
    $routes = Route::getRoutes();
    return $routes;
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


Route::get('/fix-db-position', function () {
    if (!\Illuminate\Support\Facades\Schema::hasColumn('learning_page_elements', 'position')) {
        \Illuminate\Support\Facades\Schema::table('learning_page_elements', function ($table) {
            $table->unsignedInteger('position')->default(1);
        });
        return 'Column position added to learning_page_elements!';
    }
    return 'Column position already exists!';
});

require __DIR__ . '/auth.php';
