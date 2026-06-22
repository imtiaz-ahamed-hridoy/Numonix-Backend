<?php

use App\Models\Learning;
use App\Models\LearningGroup;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Find all distinct group_label + category combos from existing learnings
        $grouped = Learning::whereNotNull('group_label')
            ->select('category', 'group_label', 'group_color', 'group_description', 'group_order')
            ->distinct()
            ->get();

        foreach ($grouped as $item) {
            // Check if this group already exists (in case migration runs twice)
            $existing = LearningGroup::where('category', $item->category)
                ->where('label', $item->group_label)
                ->first();

            if ($existing) {
                $group = $existing;
            } else {
                // Determine is_premium: if ANY learning in this group was premium, the group is premium
                $anyPremium = Learning::where('category', $item->category)
                    ->where('group_label', $item->group_label)
                    ->where('is_premium', true)
                    ->exists();

                $group = LearningGroup::create([
                    'category'    => $item->category,
                    'label'       => $item->group_label,
                    'color'       => $item->group_color,
                    'description' => $item->group_description,
                    'group_order' => $item->group_order ?? 0,
                    'is_premium'  => $anyPremium,
                ]);
            }

            // Link existing learnings to this group
            Learning::where('category', $item->category)
                ->where('group_label', $item->group_label)
                ->whereNull('group_id')
                ->update(['group_id' => $group->id]);
        }
    }

    public function down(): void
    {
        // Unlink learnings
        DB::table('learnings')->whereNotNull('group_id')->update(['group_id' => null]);
        // Delete all groups
        LearningGroup::query()->delete();
    }
};
