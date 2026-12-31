<?php

namespace App\Modules\Subscription\Models;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Ringkasan saldo satu periode. Hanya diubah oleh QuotaLedger, bersama baris ledger-nya.
 *
 * @property int $granted_seconds
 * @property int $reserved_seconds
 * @property int $used_seconds
 * @property string $status `active`, `suspended`, atau `ended`
 * @property CarbonImmutable $starts_at
 * @property CarbonImmutable|null $ends_at
 */
#[Unguarded]
class AiQuotaPeriod extends Model
{
    /** @return HasMany<AiQuotaLedger, $this> */
    public function ledgers(): HasMany
    {
        return $this->hasMany(AiQuotaLedger::class);
    }

    public function available(): int
    {
        return $this->granted_seconds - $this->used_seconds - $this->reserved_seconds;
    }

    /** @param Builder<$this> $query */
    public function scopeCurrentFor(Builder $query, User $user): void
    {
        $query->where('user_id', $user->id)->where('status', 'active')
            ->where('starts_at', '<=', now())
            ->where(fn (Builder $q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()))
            // Kuota paket dipakai lebih dulu. Sisa kuota Free tetap ada sesudahnya karena tidak punya tanggal akhir.
            ->orderByRaw('subscription_id IS NULL')->orderByDesc('starts_at')->orderByDesc('id');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime'];
    }
}
