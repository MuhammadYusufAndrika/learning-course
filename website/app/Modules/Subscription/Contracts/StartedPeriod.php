<?php

namespace App\Modules\Subscription\Contracts;

use App\Modules\Subscription\Enums\PurchaseKind;
use Carbon\CarbonImmutable;

final readonly class StartedPeriod
{
    public function __construct(
        public int $subscriptionId,
        public PurchaseKind $kind,
        public CarbonImmutable $startsAt,
        public CarbonImmutable $endsAt,
    ) {}
}
