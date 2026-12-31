<?php

namespace App\Modules\Payment\Jobs;

use App\Modules\Payment\Actions\SyncPayment;
use App\Modules\Payment\Models\PaymentTransaction;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Satu pemeriksaan rekonsiliasi. Tidak diulang, karena jadwal berikutnya memeriksanya lagi. */
class CheckPayment implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 60;

    public int $uniqueFor = 600;

    public function __construct(private readonly int $transactionId) {}

    public function uniqueId(): string
    {
        return (string) $this->transactionId;
    }

    public function handle(SyncPayment $sync): void
    {
        $transaction = PaymentTransaction::find($this->transactionId);

        if ($transaction !== null) {
            $sync->handle($transaction);
        }
    }
}
