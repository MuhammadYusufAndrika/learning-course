<?php

namespace App\Modules\Subscription\Events;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/** Periode hampir berakhir dan belum diperpanjang. */
final readonly class SubscriptionEnding implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(public int $userId, public string $planName, public CarbonImmutable $endsAt, public int $days) {}
}
