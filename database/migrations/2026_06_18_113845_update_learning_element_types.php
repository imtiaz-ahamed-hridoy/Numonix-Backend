<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Converts existing removed element types to valid ones, then changes
     * the column from enum to varchar so no future enum mismatches occur.
     */
    public function up(): void
    {
        // 1. Convert existing progress_check → checklist
        DB::table('learning_page_elements')
            ->where('type', 'progress_check')
            ->update(['type' => 'checklist']);

        // 2. Convert existing quote → text (preserve content)
        DB::table('learning_page_elements')
            ->where('type', 'quote')
            ->update(['type' => 'text']);

        // 3. Remove element types that no longer exist in the UI
        DB::table('learning_page_elements')
            ->whereIn('type', ['cycle_player', 'tabs', 'button', 'navigation', 'exercise'])
            ->delete();

        // 4. Change column from enum to varchar to avoid future enum issues
        DB::statement("ALTER TABLE learning_page_elements MODIFY COLUMN `type` VARCHAR(50) NOT NULL");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Restore the enum column with all original values
        DB::statement("ALTER TABLE learning_page_elements MODIFY COLUMN `type` ENUM(
            'title','subtitle','section_label','text','bullet_list','checklist',
            'table','info_box','key_insight','image','transparent_image','audio',
            'cycle_player','tabs','button','sentence_visual','quote','divider',
            'exercise','progress_check','navigation'
        ) NOT NULL");
    }
};
