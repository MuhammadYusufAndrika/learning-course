<?php

namespace App\Modules\Identity\Models;

use App\Models\User;
use App\Support\HasPublicId;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu perangkat mobile yang masuk. Session web memakai tabel `sessions`.
 *
 * @property CarbonImmutable|null $rotated_at
 * @property CarbonImmutable $expires_at
 * @property CarbonImmutable|null $last_used_at
 * @property CarbonImmutable|null $revoked_at
 */
#[Fillable(['device_name', 'platform', 'refresh_token_hash', 'previous_token_hash', 'rotated_at', 'access_token_id', 'expires_at', 'last_used_at', 'revoked_at', 'revoke_reason'])]
#[Hidden(['refresh_token_hash', 'previous_token_hash'])]
class UserSession extends Model
{
    use HasPublicId;

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @param Builder<UserSession> $query */
    public function scopeActive(Builder $query): void
    {
        $query->whereNull('revoked_at')->where('expires_at', '>', now());
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'rotated_at' => 'datetime',
            'expires_at' => 'datetime',
            'last_used_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }
}
