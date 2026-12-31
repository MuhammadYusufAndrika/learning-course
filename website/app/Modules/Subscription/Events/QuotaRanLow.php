<?php

namespace App\Modules\Subscription\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/** Sisa kuota AI tinggal sedikit, atau tidak cukup lagi untuk satu percakapan. */
final readonly class QuotaRanLow implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(public int $userId, public int $secondsLeft, public bool $isEmpty) {}
}
