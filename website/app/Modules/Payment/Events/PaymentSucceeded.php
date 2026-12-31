<?php

namespace App\Modules\Payment\Events;

use App\Modules\Subscription\Enums\PurchaseKind;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/** Pembayaran diterima dan paketnya sudah aktif atau terjadwal. */
final readonly class PaymentSucceeded implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public int $userId,
        public string $paymentId,
        public string $planName,
        public int $amount,
        public string $currency,
        public PurchaseKind $kind,
        public CarbonImmutable $startsAt,
        public CarbonImmutable $endsAt,
    ) {}
}
