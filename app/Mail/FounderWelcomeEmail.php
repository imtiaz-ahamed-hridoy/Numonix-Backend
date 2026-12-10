<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Password;

/**
 * Founder Invitation / Early-Access Welcome Email (Email 02 — founder_invitation).
 */
class FounderWelcomeEmail extends Mailable
{
    use Queueable, SerializesModels;

    public User $user;

    public string $setupUrl;

    public ?string $activationUrl = null;

    public function __construct(User $user, ?string $setupUrl = null)
    {
        $this->user = $user;
        if (! empty($user->activation_token)) {
            $this->activationUrl = route('web.founder.activate', ['token' => $user->activation_token]);
        }

        if ($setupUrl) {
            $this->setupUrl = $setupUrl;
        } else {
            try {
                $token = Password::broker()->createToken($user);
                $this->setupUrl = route('password.reset', ['token' => $token, 'email' => $user->email]);
            } catch (\Throwable) {
                $this->setupUrl = route('password.request');
            }
        }
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "You've Been Selected \u{2013} NumoniX Founder's Programme",
            replyTo: [new Address('support@numonix.app', 'NumoniX Support')],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.founder.welcome',
            with: [
                'firstName' => $this->user->firstName(),
                'activationUrl' => $this->activationUrl,
                'setupUrl' => $this->setupUrl,
            ],
        );
    }
}
