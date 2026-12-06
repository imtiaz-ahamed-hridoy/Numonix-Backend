<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Automated Day 25 Founder Trial Ending Reminder (founder_trial_reminder).
 */
class FounderDay25ReminderEmail extends Mailable
{
    use Queueable, SerializesModels;

    public User $user;
    public string $feedbackUrl;
    public string $trialExpiryDate;

    public function __construct(User $user)
    {
        $this->user = $user;
        $token = $user->ensureFeedbackToken();
        $this->feedbackUrl = route('founder.feedback.show', ['token' => $token]);
        $this->trialExpiryDate = $user->founder_trial_ends_at
            ? $user->founder_trial_ends_at->format('j F Y')
            : now()->addDays(5)->format('j F Y');
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Your NumoniX Founder Trial \u{2013} 5 Days Remaining",
            replyTo: [new Address('support@numonix.app', 'NumoniX Support')],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.founder.day25',
            with: [
                'firstName'              => $this->user->firstName(),
                'trialExpiryDate'        => $this->trialExpiryDate,
                'feedbackUrl'            => $this->feedbackUrl,
                'showFeedbackInvitation' => ! (bool) $this->user->founder_review_completed,
            ],
        );
    }
}
