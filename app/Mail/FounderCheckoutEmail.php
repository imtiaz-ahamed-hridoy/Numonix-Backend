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
 * Automated Day 30 Exclusive Founder Membership Offer (founder_conversion).
 */
class FounderCheckoutEmail extends Mailable
{
    use Queueable, SerializesModels;

    public User $user;
    public string $checkoutLink;
    public string $feedbackUrl;

    public function __construct(User $user, string $checkoutLink)
    {
        $this->user = $user;
        $this->checkoutLink = $checkoutLink;
        $token = $user->ensureFeedbackToken();
        $this->feedbackUrl = route('founder.feedback.show', ['token' => $token]);
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Continue Your NumoniX Journey at Your Exclusive Founder Rate',
            replyTo: [new Address('support@numonix.app', 'NumoniX Support')],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.founder.checkout',
            with: [
                'firstName'              => $this->user->firstName(),
                'checkoutLink'           => $this->checkoutLink,
                'feedbackUrl'            => $this->feedbackUrl,
                'showFeedbackInvitation' => ! (bool) $this->user->founder_review_completed,
                'offerValidityDays'      => (int) config('cashier.founder_offer_validity_days', 14),
            ],
        );
    }
}
