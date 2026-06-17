<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guest_access_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value');
            $table->string('description')->nullable();
            $table->timestamps();
        });

        // Seed with defaults matching the current hardcoded ContentAccessConfig constants
        $now = now();
        DB::table('guest_access_settings')->insert([
            [
                'key'         => 'free_limit_lesson',
                'value'       => '5',
                'description' => 'Number of Lessons unlocked for free/guest users',
                'created_at'  => $now,
                'updated_at'  => $now,
            ],
            [
                'key'         => 'free_limit_core_theory',
                'value'       => '4',
                'description' => 'Number of Core Theory items unlocked for free/guest users',
                'created_at'  => $now,
                'updated_at'  => $now,
            ],
            [
                'key'         => 'free_limit_case_study',
                'value'       => '2',
                'description' => 'Number of Case Studies unlocked for free/guest users',
                'created_at'  => $now,
                'updated_at'  => $now,
            ],
            [
                'key'         => 'free_limit_fnh_architecture',
                'value'       => '1',
                'description' => 'Number of FNH Architecture items unlocked for free/guest users',
                'created_at'  => $now,
                'updated_at'  => $now,
            ],
            [
                'key'         => 'free_limit_advanced_insight',
                'value'       => '0',
                'description' => 'Number of Advanced Insights unlocked for free/guest users (0 = fully locked)',
                'created_at'  => $now,
                'updated_at'  => $now,
            ],
            [
                'key'         => 'free_ear_training_beginner_levels',
                'value'       => '2',
                'description' => 'Number of Beginner Ear Training levels unlocked for free/guest users',
                'created_at'  => $now,
                'updated_at'  => $now,
            ],
            [
                'key'         => 'hidden_categories',
                'value'       => json_encode(['advanced_insight']),
                'description' => 'Categories completely hidden from free/guest users',
                'created_at'  => $now,
                'updated_at'  => $now,
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('guest_access_settings');
    }
};
