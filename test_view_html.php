<?php
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$response = $kernel->handle($request = Illuminate\Http\Request::capture());

$ctrl = $app->make(\App\Http\Controllers\Web\Backend\GuestAccess\GuestAccessController::class);
$view = $ctrl->index();
$html = $view->render();

// Extract the Group-Level Premium Control section
$start = strpos($html, 'Group-Level Premium Control');
$section = substr($html, $start, 5000);
$end = strpos($section, 'Ear Training');
$section = substr($section, 0, $end);

echo "=== Group-Level Premium Control Section HTML ===\n\n";
echo $section;
