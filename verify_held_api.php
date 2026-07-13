<?php
/**
 * Creates two held-mode sentence visual learnings:
 * 1. With title/description explicitly set
 * 2. Without title/description (should default to "")
 *
 * Then outputs curl commands to verify the API response.
 */

require __DIR__ . '/vendor/autoload.php';

$app = require __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$kernel->bootstrap();

use App\Models\Learning;
use App\Models\LearningPage;
use App\Models\LearningPageElement;
use App\Models\GuestDevice;
use App\Services\GuestFingerprintService;

// ── 1. Create learning with title/description set ─────────────────────
$learningWith = Learning::create([
    'category'      => 'lesson',
    'title'         => 'Held Mode WITH Title Desc',
    'slug'          => 'held-with-td-' . uniqid(),
    'status'        => 'active',
    'is_published'  => true,
]);

$pageWith = LearningPage::create([
    'learning_id' => $learningWith->id,
    'page_number' => 1,
    'title'       => 'Page 1',
]);

$heldDataWith = [
    'type'        => 'sentence_visual',
    'label'       => 'Held Pedal',
    'mode'        => 'held',
    'title'       => 'My Held Title',
    'description' => 'This is a held mode description',
    'beats'       => [
        ['label' => '1', 'strong' => true],
        ['label' => '2'],
        ['label' => '3'],
        ['label' => '4'],
    ],
    'tap_to_play'        => false,
    'show_root_toggle'   => false,
    'show_reframe_labels'=> true,
    'rows' => [[
        'segments' => [
            ['world' => 'T', 'notes' => [], 'beat_from' => 0, 'beat_to' => 1, 'weight' => 2],
            ['world' => 'S', 'notes' => [], 'beat_from' => 2, 'beat_to' => 3, 'weight' => 2],
        ],
    ]],
];

LearningPageElement::create([
    'learning_page_id' => $pageWith->id,
    'type'             => 'sentence_visual',
    'data'             => $heldDataWith,
]);

echo "LEARNING_WITH_ID=" . $learningWith->id . "\n";

// ── 2. Create learning WITHOUT title/description (should default to "") ──
$learningWithout = Learning::create([
    'category'      => 'lesson',
    'title'         => 'Held Mode WITHOUT Title Desc',
    'slug'          => 'held-without-td-' . uniqid(),
    'status'        => 'active',
    'is_published'  => true,
]);

$pageWithout = LearningPage::create([
    'learning_id' => $learningWithout->id,
    'page_number' => 1,
    'title'       => 'Page 1',
]);

$heldDataWithout = [
    'type'        => 'sentence_visual',
    'label'       => 'Held Pedal No Desc',
    'mode'        => 'held',
    // NOTE: No 'title' or 'description' keys - should default to ""
    'beats'       => [
        ['label' => '1', 'strong' => true],
        ['label' => '2'],
        ['label' => '3'],
        ['label' => '4'],
    ],
    'tap_to_play'        => false,
    'show_root_toggle'   => false,
    'show_reframe_labels'=> true,
    'rows' => [[
        'segments' => [
            ['world' => 'T', 'notes' => [], 'beat_from' => 0, 'beat_to' => 1, 'weight' => 2],
            ['world' => 'D', 'notes' => [], 'beat_from' => 2, 'beat_to' => 3, 'weight' => 2],
        ],
    ]],
];

LearningPageElement::create([
    'learning_page_id' => $pageWithout->id,
    'type'             => 'sentence_visual',
    'data'             => $heldDataWithout,
]);

echo "LEARNING_WITHOUT_ID=" . $learningWithout->id . "\n";

// ── 3. Create guest device for API auth ─────────────────────────────────
$fingerprintService = app(GuestFingerprintService::class);
$deviceId = 'held_verify_' . time();
$token    = 'htok_' . time();
$fp       = $fingerprintService->compute($deviceId, $token);

GuestDevice::create([
    'device_id'         => $deviceId,
    'token'             => $token,
    'guest_fingerprint' => $fp,
]);

echo "DEVICE_ID=" . $deviceId . "\n";
echo "TOKEN=" . $token . "\n";
echo "FINGERPRINT=" . $fp . "\n";
