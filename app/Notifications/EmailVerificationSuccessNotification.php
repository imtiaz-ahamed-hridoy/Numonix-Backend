<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
     * Notification sent to a user after their email address has been successfully verified.
     */
    class EmailVerificationSuccessNotification extends Notification
{
    

    /**
     * Create a new notification instance.
     */
    public function __construct()
    {
        //
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(mixed $notifiable): \App\Mail\VerificationSuccessMail
    {
        return (new \App\Mail\VerificationSuccessMail($notifiable))
            ->to($notifiable->email);
    }

    /**
     * Get the array representation of the notification.
     */
    public function toArray(mixed $notifiable): array
    {
        return [
            'message' => 'Your email has been successfully verified. Thank you!',
            'user_id' => $notifiable->id,
        ];
    }
}
