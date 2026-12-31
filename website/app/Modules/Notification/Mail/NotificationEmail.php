<?php

namespace App\Modules\Notification\Mail;

use App\Models\User;
use App\Modules\Notification\Models\Notification;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification as MailNotification;

class NotificationEmail extends MailNotification
{
    public function __construct(private readonly Notification $content) {}

    /** @return list<string> */
    public function via(User $user): array
    {
        return ['mail'];
    }

    public function toMail(User $user): MailMessage
    {
        $mail = (new MailMessage)
            ->subject($this->content->title)
            ->greeting(__('Hello :name,', ['name' => $user->name]))
            ->line($this->content->body)
            ->action(__('Open'), url($this->content->path()));

        return $this->content->type->isOptional()
            ? $mail->line(__('You can turn off this kind of email in Settings > Notifications.'))
            : $mail;
    }
}
