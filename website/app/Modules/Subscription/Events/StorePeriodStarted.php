<?php

namespace App\Modules\Subscription\Events;

use App\Modules\Subscription\Enums\PurchaseKind;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/** Store sudah menagih, dan satu periode baru terbuka. */
final readonly class StorePeriodStarted implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public int $userId,
        public string $planName,
        public PurchaseKind $kind,
        public CarbonImmutable $endsAt,
        public bool $isRenewing,
    ) {}
}
