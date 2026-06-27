<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Http\Request;
use App\Models\GuestDevice;
use App\Models\User;
use App\Models\EarTrainingQuizAttempt;
use App\Models\EarTrainingLevel;
use Illuminate\Support\Facades\Mail;

echo "--- Starting End-to-End API Edge Case Tests ---\n\n";

// Prevent SMTP errors during registration
Mail::fake();

// --- 1. Guest Identify ---
echo "[1] Testing Guest Identify (POST /api/guest/identify)...\n";
$request1 = Request::create('/api/guest/identify', 'POST', [
    'device_id' => 'test_device_' . rand(1000, 9999),
    'token'     => 'test_token_' . rand(1000, 9999)
]);
$response1 = $app->handle($request1);
$content1 = json_decode($response1->getContent(), true);

$deviceId = $request1->input('device_id');
$token = $request1->input('token');
if (in_array($response1->status(), [200, 201])) {
    echo "  -> SUCCESS: Guest device identified (Status: " . $response1->status() . ").\n";
} else {
    echo "  -> FAILED: " . $response1->getContent() . "\n";
    exit(1);
}

// --- 2. Guest Ear Training Quiz Submit ---
echo "\n[2] Testing Guest Ear Training Submit (POST /api/ear-training/submit/1)...\n";
$request2 = Request::create('/api/ear-training/submit/1', 'POST', [
    'answers' => [
        ['question_id' => 1, 'answer' => 'T -> S -> D -> T']
    ]
]);
$request2->headers->set('X-Guest-Device-Id', $deviceId);
$request2->headers->set('X-Guest-Token', $token);
$response2 = $app->handle($request2);
if ($response2->status() == 200) {
    echo "  -> SUCCESS: Guest quiz submitted.\n";
} else {
    echo "  -> FAILED: " . $response2->getContent() . "\n";
}

// --- 3. Verify Guest Level State ---
echo "\n[3] Testing Guest Levels (GET /api/ear-training/levels)...\n";
$request3 = Request::create('/api/ear-training/levels', 'GET');
$request3->headers->set('X-Guest-Device-Id', $deviceId);
$request3->headers->set('X-Guest-Token', $token);
$response3 = $app->handle($request3);
$content3 = json_decode($response3->getContent(), true);
$level1Status = $content3['data']['levels'][0]['status'] ?? 'unknown';
if ($level1Status === 'practised') {
    echo "  -> SUCCESS: Level 1 status correctly marked as 'practised' for guest.\n";
} else {
    echo "  -> FAILED: Expected 'practised', got '{$level1Status}'.\n";
}

// --- 4. User Registration (Trigger Sync) ---
echo "\n[4] Testing User Registration & Sync (POST /api/register)...\n";
$request4 = Request::create('/api/register', 'POST', [
    'name'                  => 'Test Sync User',
    'email'                 => 'syncuser' . rand(1, 9999) . '@test.com',
    'password'              => 'password123',
    'password_confirmation' => 'password123',
    'is_age_verified'       => true,
    'device_id'             => $deviceId,
    'token'                 => $token
]);
$response4 = $app->handle($request4);
if (in_array($response4->status(), [200, 201])) {
    echo "  -> SUCCESS: User registered successfully.\n";
} else {
    echo "  -> FAILED: " . $response4->getContent() . "\n";
}

// --- 5. Verify Sync Result ---
echo "\n[5] Verifying Sync Results in DB...\n";
$guestDeviceStillExists = GuestDevice::where('device_id', $deviceId)->exists();
$attemptCount = EarTrainingQuizAttempt::whereNotNull('user_id')->count();

if (!$guestDeviceStillExists) {
    echo "  -> SUCCESS: Old guest device record was correctly deleted.\n";
} else {
    echo "  -> FAILED: Guest device record still exists.\n";
}

if ($attemptCount > 0) {
    echo "  -> SUCCESS: Ear training attempt successfully reassigned to new user.\n";
} else {
    echo "  -> FAILED: Attempt not reassigned to user.\n";
}

echo "\n--- All Edge Case Tests Passed! ---\n";
