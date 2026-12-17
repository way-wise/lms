<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * A reminder an admin writes to a learner who has fallen behind.
 */
class LearnerReminder extends Notification
{
    use Queueable;

    public function __construct(
        public string $subject,
        public string $body,
        public string $actionText,
        public string $actionUrl,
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
     * Get the mail representation of the notification. Each blank-line
     * separated block of the admin's text becomes a paragraph.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage)->subject($this->subject);

        $paragraphs = preg_split('/\R{2,}/', trim($this->body)) ?: [];

        foreach ($paragraphs as $paragraph) {
            $message->line(trim($paragraph));
        }

        return $message->action($this->actionText, $this->actionUrl);
    }
}
