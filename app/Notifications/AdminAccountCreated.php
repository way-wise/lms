<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Emails a new admin their login details. Sent immediately (never queued)
 * so the password is not stored anywhere on the way.
 */
class AdminAccountCreated extends Notification
{
    use Queueable;

    public function __construct(
        public string $createdBy,
        #[\SensitiveParameter] public string $password,
    ) {}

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
    public function toMail(object $notifiable): MailMessage
    {
        $appName = config('app.name');

        return (new MailMessage)
            ->subject("Your admin account on {$appName}")
            ->greeting("Hello {$notifiable->name},")
            ->line("{$this->createdBy} has created an admin account for you on {$appName}.")
            ->line('**Email:** '.$notifiable->email)
            ->line('**Password:** '.$this->password)
            ->action('Log in', route('login'))
            ->line('For your security, please change this password from your Profile page after you log in, and delete this email.');
    }
}
