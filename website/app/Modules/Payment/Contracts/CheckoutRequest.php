<?php

namespace App\Modules\Payment\Contracts;

use Carbon\CarbonImmutable;

final readonly class CheckoutRequest
{
    public function __construct(
        public string $orderId,
        public int $amount,
        public string $itemCode,
        public string $itemName,
        public string $customerName,
        public string $customerEmail,
        public CarbonImmutable $createdAt,
        public int $hours,
        public string $returnUrl,
    ) {}
}
