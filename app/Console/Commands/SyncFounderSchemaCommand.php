<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Idempotently add any Nov 30 Founder Programme & 6-section feedback columns
 * missing on already-migrated databases (without requiring extra migration files).
 */
class SyncFounderSchemaCommand extends Command
{
    protected $signature = 'founders:sync-schema';
    protected $description = 'Ensure users and founder_review_submissions tables contain all Nov 30 Founder & Feedback columns';

    public function handle(): int
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (! Schema::hasColumn('users', 'founder_feedback_token')) {
                    $table->string('founder_feedback_token', 80)->nullable()->unique()->after('activation_token');
                }
                if (! Schema::hasColumn('users', 'founder_checkout_token')) {
                    $table->string('founder_checkout_token', 80)->nullable()->unique()->after('founder_feedback_token');
                }
                if (! Schema::hasColumn('users', 'founder_offer_expires_at')) {
                    $table->timestamp('founder_offer_expires_at')->nullable()->after('founder_trial_ends_at');
                }
                if (! Schema::hasColumn('users', 'founder_rate_revoked_at')) {
                    $table->timestamp('founder_rate_revoked_at')->nullable()->after('founder_converted_at');
                }
            });
        }

        if (Schema::hasTable('founder_review_submissions')) {
            Schema::table('founder_review_submissions', function (Blueprint $table) {
                $stringCols = [
                    'role'                => 50,
                    'experience'          => 50,
                    'theory'              => 50,
                    'overall'             => 20,
                    'clarity'             => 20,
                    'click'               => 30,
                    'comparison'          => 30,
                    'usage'               => 30,
                    'application'         => 30,
                    'listening'           => 20,
                    'quiz_use'            => 20,
                    'case_use'            => 20,
                    'navigation'          => 20,
                    'bugs'                => 20,
                    'value'               => 20,
                    'disappointment'      => 30,
                    'subscription_intent' => 30,
                    'decision'            => 50,
                ];
                foreach ($stringCols as $col => $len) {
                    if (! Schema::hasColumn('founder_review_submissions', $col)) {
                        $table->string($col, $len)->nullable();
                    }
                }

                foreach (['click_detail', 'learning', 'most_valuable', 'difficulty', 'bug_details', 'improvement'] as $textCol) {
                    if (! Schema::hasColumn('founder_review_submissions', $textCol)) {
                        $table->text($textCol)->nullable();
                    }
                }

                foreach (['modules', 'responses'] as $jsonCol) {
                    if (! Schema::hasColumn('founder_review_submissions', $jsonCol)) {
                        $table->json($jsonCol)->nullable();
                    }
                }

                if (! Schema::hasColumn('founder_review_submissions', 'recommend')) {
                    $table->tinyInteger('recommend')->unsigned()->nullable();
                }
                if (! Schema::hasColumn('founder_review_submissions', 'consent')) {
                    $table->string('consent', 20)->default('no');
                }

                // Make rating nullable since all Nov 30 Founding Member feedback questions are optional
                if (Schema::hasColumn('founder_review_submissions', 'rating')) {
                    $table->tinyInteger('rating')->unsigned()->nullable()->change();
                }
            });
        }

        $this->info('Founder & feedback database schema synchronized cleanly.');
        return self::SUCCESS;
    }
}
