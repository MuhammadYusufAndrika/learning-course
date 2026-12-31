<?php

namespace App\Modules\Ai\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class DailyCostReached extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly int $costMicros, private readonly int $limitMicros) {}

    /** @return list<string> */
    public function via(User $user): array
    {
        return ['mail'];
    }

    public function toMail(User $user): MailMessage
    {
        return (new MailMessage)
            ->subject(__('AI cost has reached the daily limit'))
            ->line(__('Estimated AI cost today: $:cost. Daily limit: $:limit.', [
                'cost' => number_format($this->costMicros / 1_000_000, 2),
                'limit' => number_format($this->limitMicros / 1_000_000, 2),
            ]))
            ->line(__('New conversations are still allowed. You can stop them on the AI settings page.'))
            ->action(__('Open AI settings'), route('admin.ai.settings'));
    }
}
