<?php

namespace App\Modules\Payment\Jobs;

use App\Modules\Payment\Actions\SyncStorePurchase;
use App\Modules\Payment\Models\PaymentWebhookEvent;
use App\Support\Api\ApiException;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Crypt;
use Throwable;

/** Pemberitahuan store hanya menjadi pemicu. Keadaannya selalu ditanyakan ulang. */
class ProcessStoreWebhook implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public int $timeout = 60;

    /** @var list<int> */
    public array $backoff = [10, 60, 300, 900];

    public function __construct(private readonly int $eventId) {}

    public function handle(SyncStorePurchase $sync): void
    {
        $event = PaymentWebhookEvent::find($this->eventId);

        if ($event === null || $event->processed_at !== null) {
            return;
        }

        $event->increment('attempts');

        try {
            $transaction = $sync->handle(Crypt::decryptString((string) $event->payload['token']), isVoided: (bool) $event->payload['is_voided']);
            // Pembelian yang belum dikenal dikirim sendiri oleh aplikasi begitu pengguna membukanya.
            $result = $transaction === null ? ['status' => 'ignored', 'error' => 'Unknown purchase.'] : ['status' => 'processed', 'error' => null];
        } catch (ApiException $e) {
            $result = ['status' => 'ignored', 'error' => $e->errorCode];
        }

        $event->update([...$result, 'processed_at' => now()]);
    }

    public function failed(?Throwable $e): void
    {
        PaymentWebhookEvent::whereKey($this->eventId)->whereNull('processed_at')
            ->update(['status' => 'failed', 'error' => mb_substr((string) $e?->getMessage(), 0, 500)]);
    }
}
