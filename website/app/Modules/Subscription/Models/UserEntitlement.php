<?php

namespace App\Modules\Subscription\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * @property bool|int|null $value
 * @property CarbonImmutable $starts_at
 * @property CarbonImmutable|null $ends_at
 * @property CarbonImmutable|null $revoked_at
 */
#[Unguarded]
class UserEntitlement extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['value' => 'json', 'starts_at' => 'datetime', 'ends_at' => 'datetime', 'revoked_at' => 'datetime'];
    }

    /** @param Builder<$this> $query */
    public function scopeCurrent(Builder $query): void
    {
        $query->whereNull('revoked_at')
            ->where('starts_at', '<=', now())
            ->where(fn (Builder $q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()));
    }
}
