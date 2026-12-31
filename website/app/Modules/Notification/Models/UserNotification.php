<?php

namespace App\Modules\Notification\Models;

use App\Models\User;
use App\Support\HasPublicId;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu pengiriman ke satu pengguna lewat satu saluran.
 *
 * @property string $channel `in_app`, `email`, atau `push`
 * @property string $status `pending`, `sent`, atau `failed`
 * @property CarbonImmutable|null $read_at
 * @property Notification $notification
 */
#[Unguarded]
class UserNotification extends Model
{
    use HasPublicId;

    /** @return BelongsTo<Notification, $this> */
    public function notification(): BelongsTo
    {
        return $this->belongsTo(Notification::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @param Builder<$this> $query */
    public function scopeInboxOf(Builder $query, User $user): void
    {
        $query->with('notification')->where('user_id', $user->id)->where('channel', 'in_app')->latest('id');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['sent_at' => 'datetime', 'read_at' => 'datetime'];
    }
}
