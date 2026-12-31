<?php

namespace App\Modules\Subscription\Models;

use App\Models\User;
use App\Modules\Subscription\Enums\LedgerType;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Hanya ditambah, tidak pernah diubah atau dihapus.
 *
 * @property LedgerType $type
 * @property CarbonImmutable $created_at
 */
#[Unguarded]
class AiQuotaLedger extends Model
{
    public const UPDATED_AT = null;

    /** @return BelongsTo<User, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id')->withTrashed();
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['type' => LedgerType::class];
    }
}
