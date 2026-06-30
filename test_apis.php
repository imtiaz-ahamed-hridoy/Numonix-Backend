<?php
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Http\Request;
use Illuminate\Contracts\Http\Kernel as HttpKernel;

$http = app(HttpKernel::class);

$endpoints = [
    '/api/learnings'                    => 'all learnings',
    '/api/learnings/lessons'            => 'lessons',
    '/api/learnings/core-theory'        => 'core theory',
    '/api/learnings/advanced-insights'  => 'advanced insights',
    '/api/learnings/case-studies'       => 'case studies',
    '/api/learnings/fnh-architecture'   => 'FNH architecture',
    '/api/ear-training/levels'          => 'ear training levels',
    '/api/home'                         => 'home page',
];

$allOk = true;
foreach ($endpoints as $path => $label) {
    $res = $http->handle(Request::create($path, 'GET'));
    $body = json_decode($res->getContent(), true);
    $status = $res->getStatusCode();
    echo "{$path}: HTTP {$status}";
    if ($status === 200) echo " ✅";
    else { echo " ❌"; $allOk = false; }
    if (isset($body['data']['learnings'])) {
        $c = count($body['data']['learnings']);
        $locked = count(array_filter($body['data']['learnings'], fn($l) => $l['is_locked'] ?? false));
        echo " ({$c} items, {$locked} locked)";
    }
    if (isset($body['data']['levels'])) {
        echo " (" . count($body['data']['levels']) . " levels)";
    }
    echo "\n";
}

echo "\n--- Tier1 Limits ---\n";
$settings = App\Models\GuestAccessSetting::allAsArray();
foreach (['tier1_limit_lesson','tier1_limit_core_theory','tier1_limit_case_study','tier1_limit_fnh_architecture','tier1_limit_advanced_insight'] as $k) {
    echo "{$k}: {$settings[$k]}\n";
}
echo "hidden_categories: {$settings['hidden_categories']}\n";

echo "\n" . ($allOk ? "ALL OK ✅" : "SOME FAILED ❌") . "\n";
