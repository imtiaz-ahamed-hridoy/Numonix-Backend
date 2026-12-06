<?php

namespace App\Console\Commands;

use App\Enums\SubscriptionTier;
use App\Mail\FounderWelcomeEmail;
use App\Models\EmailLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Import accepted founders from a Tally CSV export.
 *
 * Supports both new and existing app users without duplicating accounts.
 * Generates unique single-use activation links and persistent feedback links.
 * 30-day complimentary Tier 2 (Founder) trial starts upon activation link click.
 *
 * Usage: php artisan founders:import /path/to/tally-export.csv
 */
class ImportFoundersCommand extends Command
{
    protected $signature = 'founders:import {file : Path to the Tally CSV export file}';
    protected $description = 'Import accepted founders from a Tally CSV file and send their activation invitation';

    public function handle()
    {
        $filePath = $this->argument('file');

        if (! file_exists($filePath)) {
            $this->error("File not found: {$filePath}");
            return 1;
        }

        $file = fopen($filePath, 'r');
        $header = array_map('trim', array_map('strtolower', fgetcsv($file) ?: []));

        if (! $header || ! in_array('email', $header, true)) {
            $this->error('CSV must have an "email" column.');
            fclose($file);
            return 1;
        }

        $emailIndex = array_search('email', $header, true);
        $nameIndex = array_search('name', $header, true);

        $imported = 0;
        $skipped = 0;
        $errors = 0;

        while (($row = fgetcsv($file)) !== false) {
            $email = trim($row[$emailIndex] ?? '');
            if (! $email || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors++;
                continue;
            }

            $name = ($nameIndex !== false) ? trim($row[$nameIndex] ?? '') : '';
            if (! $name) {
                $name = ucfirst(explode('@', $email)[0]);
            }

            try {
                $user = User::firstOrCreate(
                    ['email' => $email],
                    [
                        'name'     => $name,
                        'password' => Hash::make(Str::random(24)),
                        'role'     => 'User',
                        'status'   => 'active',
                    ]
                );

                if ($user->is_founder) {
                    $this->warn("Skipped (already founder): {$email}");
                    $skipped++;
                    continue;
                }

                // 30-day trial starts upon activation link click
                $user->is_founder = true;
                $user->imported_at = Carbon::now();
                $user->activated_at = null;
                $user->founder_trial_ends_at = null;
                $user->activation_token = Str::random(64);
                $user->founder_feedback_token = $user->founder_feedback_token ?: Str::random(64);
                $user->subscription_tier = SubscriptionTier::Foundation->value;
                $user->is_subscribed = false;
                $user->plan_name = SubscriptionTier::Foundation->label();
                $user->save();

                try {
                    $activationUrl = route('web.founder.activate', ['token' => $user->activation_token]);
                    $mailable = new FounderWelcomeEmail($user, $activationUrl);
                    Mail::to($user->email)->send($mailable);

                    EmailLog::create([
                        'user_id' => $user->id,
                        'type'    => 'founder_welcome',
                        'status'  => 'sent',
                        'sent_at' => now(),
                        'subject' => "You've Been Selected \u{2013} NumoniX Founder's Programme",
                        'body'    => $mailable->render(),
                    ]);
                } catch (\Exception $emailEx) {
                    Log::error("FounderWelcomeEmail failed for {$email}: " . $emailEx->getMessage());
                    $this->warn("Founder imported but email failed: {$email}");
                }

                $this->info("Imported: {$email}");
                $imported++;
            } catch (\Exception $e) {
                Log::error("ImportFounders error for {$email}: " . $e->getMessage());
                $this->error("Error processing {$email}: " . $e->getMessage());
                $errors++;
            }
        }

        fclose($file);
        $this->info("Done. Imported: {$imported}, Skipped: {$skipped}, Errors: {$errors}");
        return 0;
    }
}
