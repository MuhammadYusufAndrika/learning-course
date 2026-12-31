<?php

namespace App\Modules\Payment\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/** Tagihan ditolak, dibatalkan, atau kedaluwarsa. Tidak ada paket yang berubah. */
final readonly class PaymentFailed implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public int $userId,
        public string $paymentId,
        public string $planName,
        public bool $isExpired,
    ) {}
}
