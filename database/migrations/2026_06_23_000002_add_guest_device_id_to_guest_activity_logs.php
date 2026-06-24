<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('guest_activity_logs', function (Blueprint $table) {
            $table->unsignedBigInteger('guest_device_id')->nullable()->index()->after('id');
            $table->foreign('guest_device_id')
                ->references('id')
                ->on('guest_devices')
                ->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::table('guest_activity_logs', function (Blueprint $table) {
            $table->dropForeign(['guest_device_id']);
            $table->dropColumn('guest_device_id');
        });
    }
};
