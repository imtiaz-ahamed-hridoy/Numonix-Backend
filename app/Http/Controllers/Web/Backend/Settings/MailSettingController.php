<?php

namespace App\Http\Controllers\Web\Backend\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Web\Backend\Settings\UpdateMailSettingRequest;
use Exception;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\File;

class MailSettingController extends Controller
{
    /**
     * Display mail settings page without exposing the stored SMTP password in HTML.
     */
    public function index(): View
    {
        $settings = [
            'mail_mailer'       => config('mail.default', ''),
            'mail_host'         => config('mail.mailers.smtp.host', ''),
            'mail_port'         => config('mail.mailers.smtp.port', ''),
            'mail_username'     => config('mail.mailers.smtp.username', ''),
            'has_mail_password' => ! empty(config('mail.mailers.smtp.password')),
            'mail_encryption'   => config('mail.mailers.smtp.encryption', ''),
            'mail_from_address' => config('mail.from.address', ''),
        ];

        return view('backend.layouts.settings.mail_settings', compact('settings'));
    }

    /**
     * Update mail settings safely, preventing .env newline injection and
     * preserving the existing password when left blank.
     */
    public function update(UpdateMailSettingRequest $request): RedirectResponse
    {
        try {
            $envContent = File::get(base_path('.env'));
            $sanitize = fn (?string $val): string => str_replace(["\r", "\n", '"'], '', trim((string) $val));

            $replacements = [
                'MAIL_MAILER'       => $sanitize($request->mail_mailer),
                'MAIL_HOST'         => $sanitize($request->mail_host),
                'MAIL_PORT'         => $sanitize((string) $request->mail_port),
                'MAIL_USERNAME'     => $sanitize($request->mail_username),
                'MAIL_ENCRYPTION'   => $sanitize($request->mail_encryption),
                'MAIL_FROM_ADDRESS' => '"' . $sanitize($request->mail_from_address) . '"',
            ];

            if ($request->filled('mail_password')) {
                $replacements['MAIL_PASSWORD'] = '"' . $sanitize($request->mail_password) . '"';
            }

            foreach ($replacements as $key => $value) {
                $envContent = (string) preg_replace(
                    '/^' . preg_quote($key, '/') . '=.*$/m',
                    $key . '=' . $value,
                    $envContent
                );
            }

            File::put(base_path('.env'), $envContent);

            return back()->with('t-success', 'Updated successfully');
        } catch (Exception) {
            return back()->with('t-error', 'Failed to update');
        }
    }
}
