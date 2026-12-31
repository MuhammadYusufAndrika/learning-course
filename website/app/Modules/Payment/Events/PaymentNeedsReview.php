<?php

namespace App\Modules\Payment\Events;

use App\Modules\Payment\Enums\PaymentProblem;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/** Finance perlu memeriksa transaksi ini. */
final readonly class PaymentNeedsReview implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public string $paymentId,
        public string $orderId,
        public PaymentProblem $problem,
    ) {}
}
