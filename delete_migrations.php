<?php
$files = [
    '2026_06_18_145700_add_group_columns_to_learnings.php',
    '2026_06_22_000002_add_group_id_to_learnings.php',
    '2026_06_22_000008_rename_guest_accessible_to_is_guest_accessible.php',
    '2026_06_22_000009_make_is_guest_accessible_nullable.php',
    '2026_06_18_113845_update_learning_element_types.php',
    '2026_06_22_000003_drop_group_order_from_learning_groups_and_learnings.php',
    '2026_06_18_140000_add_last_viewed_page_to_learning_user_progress.php',
    '2026_06_21_000001_make_quiz_attempts_user_id_nullable_and_add_guest_cookie_support.php',
    '2026_06_21_000002_add_guest_fingerprint_to_quiz_attempts.php',
    '2026_06_22_000006_add_is_premium_to_ear_training_levels.php',
    '2026_06_22_000007_make_is_premium_nullable_in_ear_training_levels.php',
    '2026_06_21_000003_add_guest_fingerprint_to_ear_training_quiz_attempts.php',
    '2026_06_22_000005_drop_sort_order_from_home_modules.php',
    '2026_06_22_000001_create_learning_groups_table.php'
];

$count = 0;
foreach ($files as $file) {
    $path = __DIR__ . '/database/migrations/' . $file;
    if (file_exists($path)) {
        if (unlink($path)) {
            echo "Deleted: $file\n";
            $count++;
        } else {
            echo "Failed to delete: $file\n";
        }
    } else {
        echo "File not found: $file\n";
    }
}

echo "Total deleted: $count\n";
