<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('learning_user_progress', function (Blueprint $table) {
            $table->unsignedInteger('last_viewed_page')->default(1)->after('is_completed');
        });
    }

    public function down(): void
    {
        Schema::table('learning_user_progress', function (Blueprint $table) {
            $table->dropColumn('last_viewed_page');
        });
    }
};
