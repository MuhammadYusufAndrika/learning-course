<?php

namespace App\Modules\Subscription\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/** Tidak ada lagi periode berbayar yang berjalan. */
final readonly class SubscriptionEnded implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(public int $userId, public string $planName) {}
}
