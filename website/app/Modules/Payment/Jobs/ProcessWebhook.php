<?php

namespace App\Modules\Payment\Jobs;

use App\Modules\Payment\Actions\SyncPayment;
use App\Modules\Payment\Contracts\GatewayFailure;
use App\Modules\Payment\Models\PaymentTransaction;
use App\Modules\Payment\Models\PaymentWebhookEvent;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class ProcessWebhook implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public int $timeout = 60;

    /** @var list<int> */
    public array $backoff = [10, 60, 300, 900];

    public function __construct(private readonly int $eventId) {}

    public function handle(SyncPayment $sync): void
    {
        $event = PaymentWebhookEvent::find($this->eventId);

        if ($event === null || $event->processed_at !== null) {
            return;
        }

        $event->increment('attempts');
        $transaction = PaymentTransaction::where('order_id', $event->order_id)->first();

        if ($transaction === null) {
            // Misalnya tombol uji coba di dashboard Midtrans.
            $event->update(['status' => 'ignored', 'error' => 'Unknown order.', 'processed_at' => now()]);

            return;
        }

        if (! $sync->handle($transaction)) {
            throw new GatewayFailure('The gateway sent a notification but does not know this order yet.');
        }

        $event->update(['status' => 'processed', 'error' => null, 'processed_at' => now()]);
    }

    public function failed(?Throwable $e): void
    {
        PaymentWebhookEvent::whereKey($this->eventId)->whereNull('processed_at')
            ->update(['status' => 'failed', 'error' => mb_substr((string) $e?->getMessage(), 0, 500)]);
    }
}
