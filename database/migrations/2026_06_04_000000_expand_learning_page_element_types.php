<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $expandedTypes = [
        'title',
        'subtitle',
        'section_label',
        'text',
        'rich_text',
        'highlight_text',
        'bullet_list',
        'checklist',
        'table',
        'info_box',
        'key_insight',
        'image',
        'transparent_image',
        'audio',
        'cycle_player',
        'tabs',
        'button',
        'card_list',
        'glossary_list',
        'sentence_visual',
        'quote',
        'divider',
        'exercise',
        'progress_check',
        'navigation',
    ];

    private array $originalTypes = [
        'title',
        'subtitle',
        'section_label',
        'text',
        'rich_text',
        'highlight_text',
        'bullet_list',
        'checklist',
        'table',
        'info_box',
        'key_insight',
        'image',
        'transparent_image',
        'audio',
        'cycle_player',
        'tabs',
        'button',
    ];

    public function up(): void
    {
        if (!Schema::hasTable('learning_page_elements')) {
            return;
        }

        $this->modifyEnum($this->expandedTypes);
    }

    public function down(): void
    {
        if (!Schema::hasTable('learning_page_elements')) {
            return;
        }

        DB::table('learning_page_elements')
            ->whereNotIn('type', $this->originalTypes)
            ->delete();

        $this->modifyEnum($this->originalTypes);
    }

    private function modifyEnum(array $types): void
    {
        $values = collect($types)
            ->map(fn (string $type) => "'" . str_replace("'", "''", $type) . "'")
            ->implode(',');

        DB::statement("ALTER TABLE learning_page_elements MODIFY type ENUM({$values}) NOT NULL");
    }
};
