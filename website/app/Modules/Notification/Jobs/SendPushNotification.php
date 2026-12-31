<?php

namespace App\Modules\Notification\Jobs;

use App\Modules\Identity\Contracts\Devices;
use App\Modules\Notification\Contracts\PushMessage;
use App\Modules\Notification\Contracts\PushSender;
use App\Modules\Notification\Models\UserNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/** Satu pemberitahuan ke satu perangkat. */
class SendPushNotification implements ShouldQueue
{
    use Queueable;

    public int $tries = 4;

    public int $timeout = 60;

    /** @var list<int> */
    public array $backoff = [60, 300, 1800];

    public function __construct(private readonly int $deliveryId, private readonly int $deviceId) {}

    public function handle(Devices $devices, PushSender $sender): void
    {
        $delivery = UserNotification::with('notification')->find($this->deliveryId);
        // Pengguna bisa sudah keluar dari perangkat itu sebelum giliran job ini.
        $device = $devices->find($this->deviceId);

        if ($delivery === null || $device === null) {
            return;
        }

        $notification = $delivery->notification;
        $isSent = $sender->send($device->token, new PushMessage($notification->title, $notification->body, $notification->type->channel(), [
            'type' => $notification->type->value,
            'path' => $notification->path(),
        ]));

        if (! $isSent) {
            $devices->forget($device->id);

            return;
        }

        $delivery->update(['status' => 'sent', 'sent_at' => $delivery->sent_at ?? now()]);
    }

    public function failed(?Throwable $e): void
    {
        UserNotification::whereKey($this->deliveryId)->whereNull('sent_at')->update(['status' => 'failed']);
    }
}
