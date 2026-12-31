<?php

namespace App\Modules\Payment\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/** Uang dikembalikan. Paketnya hanya dicabut jika pengembaliannya penuh. */
final readonly class PaymentRefunded implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public int $userId,
        public string $paymentId,
        public string $planName,
        public int $amount,
        public string $currency,
        public bool $isFull,
    ) {}
}
