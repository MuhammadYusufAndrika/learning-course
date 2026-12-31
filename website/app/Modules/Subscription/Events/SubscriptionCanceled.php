<?php

namespace App\Modules\Subscription\Events;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/** Pengguna berhenti memperpanjang. Aksesnya tetap sampai tanggal akhir. */
final readonly class SubscriptionCanceled implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(public int $userId, public string $planName, public CarbonImmutable $endsAt) {}
}
