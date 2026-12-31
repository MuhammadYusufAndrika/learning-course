<?php

namespace App\Modules\Notification\Jobs;

use App\Modules\Notification\Mail\NotificationEmail;
use App\Modules\Notification\Models\UserNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class SendNotificationEmail implements ShouldQueue
{
    use Queueable;

    public int $tries = 4;

    public int $timeout = 60;

    /** @var list<int> */
    public array $backoff = [30, 300, 1800];

    public function __construct(private readonly int $deliveryId) {}

    public function handle(): void
    {
        $delivery = UserNotification::with(['notification', 'user'])->find($this->deliveryId);

        // Penerimanya bisa sudah menghapus akunnya.
        if ($delivery === null || $delivery->user === null || $delivery->sent_at !== null) {
            return;
        }

        $delivery->user->notifyNow(new NotificationEmail($delivery->notification));
        $delivery->update(['status' => 'sent', 'sent_at' => now()]);
    }

    public function failed(?Throwable $e): void
    {
        UserNotification::whereKey($this->deliveryId)->whereNull('sent_at')->update(['status' => 'failed']);
    }
}
