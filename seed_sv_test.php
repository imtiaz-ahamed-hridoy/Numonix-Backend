<?php

use App\Models\Learning;
use App\Models\LearningPage;
use App\Models\LearningPageElement;
use App\Models\GuestDevice;
use App\Services\GuestFingerprintService;

// Create learning WITH title and description (held mode)
$l1 = Learning::create([
    'category' => 'lesson',
    'title' => 'Held With TD',
    'slug' => 'held-with-td-' . uniqid(),
    'status' => 'active',
    'is_published' => true,
]);
$p1 = LearningPage::create(['learning_id' => $l1->id, 'page_number' => 1, 'title' => 'SV Page']);
LearningPageElement::create([
    'learning_page_id' => $p1->id,
    'type' => 'sentence_visual',
    'data' => [
        'type' => 'sentence_visual',
        'label' => 'Held Test',
        'mode' => 'held',
        'title' => 'My Held Title',
        'description' => 'My Held Description',
        'beats' => [['label' => '1', 'strong' => true], ['label' => '2']],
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
echo "WITH_ID=" . $l1->id . "\n";

// Create learning WITHOUT title and description (held mode)
$l2 = Learning::create([
    'category' => 'lesson',
    'title' => 'Held Without TD',
    'slug' => 'held-without-td-' . uniqid(),
    'status' => 'active',
    'is_published' => true,
]);
$p2 = LearningPage::create(['learning_id' => $l2->id, 'page_number' => 1, 'title' => 'SV Page 2']);
LearningPageElement::create([
    'learning_page_id' => $p2->id,
    'type' => 'sentence_visual',
    'data' => [
        'type' => 'sentence_visual',
        'label' => 'Held No Desc',
        'mode' => 'held',
        'beats' => [['label' => '1', 'strong' => true], ['label' => '2']],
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
echo "WITHOUT_ID=" . $l2->id . "\n";

// Guest device
$s = app(GuestFingerprintService::class);
$did = 'curl_live_' . time();
$tok = 'ctok_' . time();
$fp = $s->compute($did, $tok);
GuestDevice::create(['device_id' => $did, 'token' => $tok, 'guest_fingerprint' => $fp]);
echo "DEVICE_ID=" . $did . "\n";
echo "TOKEN=" . $tok . "\n";
echo "FINGERPRINT=" . $fp . "\n";
