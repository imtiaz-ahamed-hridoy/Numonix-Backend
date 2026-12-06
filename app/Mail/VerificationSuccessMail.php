<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Sent immediately after a user successfully verifies their email address via OTP.
 */
class VerificationSuccessMail extends Mailable
{
    use Queueable, SerializesModels;

    public object $user;

    public function __construct(object $user)
    {
        $this->user = $user;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Welcome to NumoniX',
            replyTo: [new Address('support@numonix.app', 'NumoniX Support')],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.verification-success',
            with: ['user' => $this->user],
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
