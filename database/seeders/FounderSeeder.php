<?php

namespace Database\Seeders;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

/**
 * Seeds realistic Founder Programme test records.
 *
 * Creates 3 founders covering all lifecycle states:
 *   1. Active trial   — in-progress (day 10 of 30), subscription_tier = tier_3, Tier 2 (Founder)
 *   2. Expired trial  — unconverted (trial ended, no payment), tier_1, Foundation (Free)
 *   3. Converted      — paid £25/month Founder rate, tier_3, Tier 2 (Founder)
 *
 * Wire slugs (tier_1 / tier_2 / tier_3) are fixed by the Flutter wire contract.
 * Display labels are resolved at runtime by App\Enums\SubscriptionTier::resolveLabel().
 */
class FounderSeeder extends Seeder
{
    use \Database\Seeders\Concerns\BlocksProductionSeeding;

    public function run(): void
    {
        $this->guardProduction();

        $founders = [
            // Founder 1 — Active trial (day 10 of 30)
            [
                'name'                      => 'Alice Founder',
                'email'                     => 'founder.active@numonix.test',
                'email_verified_at'         => now(),
                'password'                  => bcrypt('12345678'),
                'role'                      => 'User',
                'is_age_verified'           => true,
                'is_subscribed'             => true,
                'subscription_tier'         => 'tier_3',       // wire slug — matches Flutter contract
                'plan_name'                 => 'Tier 2 (Founder)',
                'is_founder'                => true,
                'founder_trial_ends_at'     => Carbon::now()->addDays(20),
                'founder_review_completed'  => false,
                'founder_converted_at'      => null,
                'founder_checkout_link'     => null,
                'founder_day25_sent_at'     => null,
                'founder_day30_sent_at'     => null,
            ],
            // Founder 2 — Expired trial (unconverted — reverted to Foundation (Free))
            [
                'name'                      => 'Bob Expired',
                'email'                     => 'founder.expired@numonix.test',
                'email_verified_at'         => now(),
                'password'                  => bcrypt('12345678'),
                'role'                      => 'User',
                'is_age_verified'           => true,
                'is_subscribed'             => false,
                'subscription_tier'         => 'tier_1',       // wire slug — downgraded per spec 3.15
                'plan_name'                 => 'Foundation (Free)',
                'is_founder'                => true,
                'founder_trial_ends_at'     => Carbon::now()->subDays(2),
                'founder_review_completed'  => true,
                'founder_converted_at'      => null,
                'founder_checkout_link'     => 'https://buy.paddle.com/test/placeholder',
                'founder_day25_sent_at'     => Carbon::now()->subDays(7),
                'founder_day30_sent_at'     => Carbon::now()->subDays(2),
            ],
            // Founder 3 — Converted (paid £25/month Founder rate)
            [
                'name'                      => 'Carol Converted',
                'email'                     => 'founder.converted@numonix.test',
                'email_verified_at'         => now(),
                'password'                  => bcrypt('12345678'),
                'role'                      => 'User',
                'is_age_verified'           => true,
                'is_subscribed'             => true,
                'subscription_tier'         => 'tier_3',       // wire slug — permanent founder access
                'plan_name'                 => 'Tier 2 (Founder)',
                'is_founder'                => true,
                'founder_trial_ends_at'     => Carbon::now()->subDays(1),
                'founder_review_completed'  => true,
                'founder_converted_at'      => Carbon::now()->subDays(1),
                'founder_checkout_link'     => 'https://buy.paddle.com/test/placeholder2',
                'founder_day25_sent_at'     => Carbon::now()->subDays(6),
                'founder_day30_sent_at'     => Carbon::now()->subDays(1),
            ],
        ];

        foreach ($founders as $data) {
            // updateOrCreate so seeder is safely re-runnable (idempotent)
            User::updateOrCreate(
                ['email' => $data['email']],
                $data
            );
        }

        $this->command->info('Seeded 3 Founder Programme test records (active trial, expired, converted).');
    }
}
