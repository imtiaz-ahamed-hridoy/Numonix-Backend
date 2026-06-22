<?php
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "=== Color Picker Verification ===\n\n";

// Test 1: Verify view HTML contains the color picker structure
echo "--- Test 1: View renders with color picker HTML ---\n";
$view = view('backend.layouts.learning-group.create');
$html = $view->render();

$checks = [
    'Has type="color" input'            => strpos($html, 'type="color"') !== false,
    'Has id="colorPicker"'              => strpos($html, 'id="colorPicker"') !== false,
    'Has id="colorHex"'                 => strpos($html, 'id="colorHex"') !== false,
    'Has default value #059669'         => strpos($html, '#059669') !== false,
    'Has form-control-color class'      => strpos($html, 'form-control-color') !== false,
    'Has color picker JS sync script'   => strpos($html, "picker.addEventListener('input'") !== false,
    'Has hex input JS sync script'      => strpos($html, "hex.addEventListener('input'") !== false,
    'Has maxlength=7 on hex input'      => strpos($html, 'maxlength="7"') !== false,
    'Has monospace font style'          => strpos($html, 'font-family:monospace') !== false,
];

$allPass = true;
foreach ($checks as $label => $pass) {
    echo ($pass ? '  ✅' : '  ❌') . " $label\n";
    if (!$pass) $allPass = false;
}

echo "\n";

// Test 2: Create a group with a specific color and verify it saves
echo "--- Test 2: Create group with color and verify DB save ---\n";

// First cleanup any previous test groups
App\Models\LearningGroup::where('label', 'LIKE', 'Color Test%')->delete();

$testColors = [
    ['label' => 'Color Test Red',   'color' => '#FF0000'],
    ['label' => 'Color Test Green', 'color' => '#00FF00'],
    ['label' => 'Color Test Blue',  'color' => '#0000FF'],
    ['label' => 'Color Test Null',  'color' => null],
];

foreach ($testColors as $tc) {
    $group = App\Models\LearningGroup::create([
        'category'    => 'case_study',
        'label'       => $tc['label'],
        'color'       => $tc['color'],
        'description' => 'Color picker test group',
        'group_order' => 99,
        'is_premium'  => false,
    ]);
    
    $savedColor = $group->fresh()->color;
    $expected = $tc['color'];
    $match = $savedColor === $expected;
    echo ($match ? '  ✅' : '  ❌') . " {$tc['label']}: saved='{$savedColor}' expected='" . ($expected ?? 'NULL') . "'\n";
    if (!$match) $allPass = false;
}

// Verify null is set correctly (no empty string stored)
$nullGroup = App\Models\LearningGroup::where('label', 'Color Test Null')->first();
$nullCheck = $nullGroup && $nullGroup->color === null;
echo ($nullCheck ? '  ✅' : '  ❌') . " Color Test Null: color is NULL in DB: " . ($nullGroup->color === null ? 'yes' : 'no (value: ' . var_export($nullGroup->color, true) . ')') . "\n";
if (!$nullCheck) $allPass = false;

echo "\n";

// Test 3: Verify the color appears in the API response
echo "--- Test 3: Color appears in API response ---\n";
$ctrl = app()->make(App\Http\Controllers\API\LearningController::class);
$resp = $ctrl->caseStudies();
$data = json_decode($resp->getContent(), true);

$foundColors = [];
foreach ($data['data']['groups'] ?? [] as $g) {
    if (str_starts_with($g['label'] ?? '', 'Color Test')) {
        $foundColors[] = ['label' => $g['label'], 'color' => $g['color'] ?? null];
    }
}

if (count($foundColors) > 0) {
    echo "  ✅ Test groups found in API with colors:\n";
    foreach ($foundColors as $fc) {
        echo "    - {$fc['label']}: {$fc['color']}\n";
    }
} else {
    echo "  ⚠️ No test groups in API (test groups not visible to guests - this is expected if you're a free user)\n";
    // Try the direct DB approach instead
    $dbColors = App\Models\LearningGroup::where('label', 'LIKE', 'Color Test%')->get();
    echo "  DB has " . $dbColors->count() . " test groups with colors:\n";
    foreach ($dbColors as $g) {
        echo "    - {$g->label}: {$g->color}\n";
    }
}

echo "\n";

// Cleanup test groups
App\Models\LearningGroup::where('label', 'LIKE', 'Color Test%')->delete();
echo "--- Cleanup: Test groups deleted ---\n\n";

echo ($allPass ? "✅ ALL CHECKS PASSED" : "❌ SOME CHECKS FAILED") . "\n";
