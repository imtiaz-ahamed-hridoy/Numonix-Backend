<?php

use App\Models\Learning;
use App\Models\LearningPage;
use App\Models\LearningPageElement;
use App\Models\GuestDevice;
use App\Services\GuestFingerprintService;

// 1. Create learning WITH title and description
$l1 = Learning::create([
    'category' => 'lesson',
    'title' => 'Held With TD',
    'slug' => 'held-with-td-' . uniqid(),
    'status' => 'active',
    'is_published' => true,
]);
$p1 = LearningPage::create(['learning_id' => $l1->id, 'page_number' => 1, 'title' => 'Page 1']);
LearningPageElement::create([
    'learning_page_id' => $p1->id,
    'type' => 'sentence_visual',
    'data' => [
        'type' => 'sentence_visual',
        'label' => 'Held Test',
        'mode' => 'held',
        'title' => 'My Held Title',
        'description' => 'My Held Desc',
        'beats' => [
            ['label' => '1', 'strong' => true],
            ['label' => '2'],
            ['label' => '3'],
            ['label' => '4'],
        ],
        'tap_to_play' => false,
        'show_root_toggle' => false,
        'show_reframe_labels' => true,
        'rows' => [[
            'segments' => [
                ['world' => 'T', 'notes' => [], 'beat_from' => 0, 'beat_to' => 1, 'weight' => 2],
            ],
        ]],
    ],
]);
echo "WITH_ID=" . $l1->id . PHP_EOL;

// 2. Create learning WITHOUT title and description
$l2 = Learning::create([
    'category' => 'lesson',
    'title' => 'Held Without TD',
    'slug' => 'held-without-td-' . uniqid(),
    'status' => 'active',
    'is_published' => true,
]);
$p2 = LearningPage::create(['learning_id' => $l2->id, 'page_number' => 1, 'title' => 'Page 1']);
LearningPageElement::create([
    'learning_page_id' => $p2->id,
    'type' => 'sentence_visual',
    'data' => [
        'type' => 'sentence_visual',
        'label' => 'Held No Desc',
        'mode' => 'held',
        // NOTE: No 'title' or 'description' keys - should default to ""
        'beats' => [
            ['label' => '1', 'strong' => true],
            ['label' => '2'],
            ['label' => '3'],
            ['label' => '4'],
        ],
        'tap_to_play' => false,
        'show_root_toggle' => false,
        'show_reframe_labels' => true,
        'rows' => [[
            'segments' => [
                ['world' => 'D', 'notes' => [], 'beat_from' => 0, 'beat_to' => 3, 'weight' => 4],
            ],
        ]],
    ],
]);
echo "WITHOUT_ID=" . $l2->id . PHP_EOL;

// 3. Create guest device
$s = app(GuestFingerprintService::class);
$did = 'held_live_' . time();
$tok = 'htok_' . time();
$fp = $s->compute($did, $tok);
GuestDevice::create(['device_id' => $did, 'token' => $tok, 'guest_fingerprint' => $fp]);
echo "DEVICE_ID=" . $did . PHP_EOL;
echo "TOKEN=" . $tok . PHP_EOL;
echo "FINGERPRINT=" . $fp . PHP_EOL;
