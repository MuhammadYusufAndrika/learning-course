<?php

namespace App\Modules\Payment\Jobs;

use App\Modules\Payment\Actions\SyncStorePurchase;
use App\Modules\Payment\Models\StoreTransaction;
use App\Support\Api\ApiException;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class CheckStorePurchase implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $timeout = 60;

    public int $backoff = 60;

    public int $uniqueFor = 300;

    public function __construct(private readonly int $transactionId) {}

    public function uniqueId(): string
    {
        return (string) $this->transactionId;
    }

    public function handle(SyncStorePurchase $sync): void
    {
        $transaction = StoreTransaction::find($this->transactionId);

        if ($transaction === null) {
            return;
        }

        try {
            $known = $sync->handle($transaction->purchase_token);
        } catch (ApiException) {
            // Paket lain sedang berjalan. Keadaannya sudah dicatat.
            return;
        }

        if ($known === null) {
            $transaction->update(['checked_at' => now()]);
        }
    }
}
