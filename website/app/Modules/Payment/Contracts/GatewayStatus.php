<?php

namespace App\Modules\Payment\Contracts;

use App\Modules\Payment\Enums\PaymentProblem;
use App\Modules\Payment\Enums\PaymentStatus;
use Carbon\CarbonImmutable;

final readonly class GatewayStatus
{
    /** @param list<array{key: string, amount: int}> $refunds */
    public function __construct(
        public PaymentStatus $status,
        public string $transactionId,
        public ?string $method,
        public int $amount,
        public string $currency,
        public ?CarbonImmutable $paidAt = null,
        public ?PaymentProblem $problem = null,
        public array $refunds = [],
    ) {}
}
