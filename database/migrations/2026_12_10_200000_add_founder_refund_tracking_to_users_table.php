<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('paddle_subscription_id')->nullable()->index()
                ->comment('Current or most recent Paddle subscription ID');
            $table->timestamp('founder_full_refund_approved_at')->nullable()
                ->comment('Approved full Founder refund awaiting or matching subscription termination');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['paddle_subscription_id']);
            $table->dropColumn(['paddle_subscription_id', 'founder_full_refund_approved_at']);
        });
    }
};
