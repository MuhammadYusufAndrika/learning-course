<?php

namespace App\Modules\Subscription\Events;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/** Store gagal menagih perpanjangan. Aksesnya masih terbuka sampai `endsAt`. */
final readonly class SubscriptionPastDue implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(public int $userId, public string $planName, public CarbonImmutable $endsAt) {}
}
