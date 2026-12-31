<?php

namespace App\Modules\Analytics\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

final readonly class AchievementEarned implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(public int $userId, public string $name, public string $description, public int $xp) {}
}
