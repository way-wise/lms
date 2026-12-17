<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LearnerInvitation extends Notification
{
    use Queueable;

    public function __construct(public string $invitedBy) {}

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
    public function toMail(User $notifiable): MailMessage
    {
        $appName = config('app.name');

        return (new MailMessage)
            ->subject("You're invited to {$appName}")
            ->greeting("Hello {$notifiable->name},")
            ->line("{$this->invitedBy} has added you as a learner on {$appName}.")
            ->line('Set a password to activate your account. Your courses will be waiting for you on your dashboard.')
            ->action('Set up my account', $notifiable->invitationUrl())
            ->line('This link expires in '.User::INVITATION_VALID_DAYS.' days. If it expires, ask your admin to send a new invitation.')
            ->line('Your login email is: '.$notifiable->email);
    }
}
