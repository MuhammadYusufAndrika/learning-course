<?php

namespace App\Modules\Subscription\Models;

use App\Models\User;
use App\Modules\Subscription\Enums\SubscriptionStatus;
use App\Support\HasPublicId;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Satu baris adalah satu periode yang dibayar. Hanya diubah oleh SubscriptionLifecycle.
 *
 * @property SubscriptionStatus $status
 * @property string $source `web`, `google`, atau `apple`
 * @property string|null $next_plan_code
 * @property CarbonImmutable $starts_at
 * @property CarbonImmutable $ends_at
 * @property CarbonImmutable|null $canceled_at
 * @property SubscriptionPlan $plan
 */
#[Unguarded]
class Subscription extends Model
{
    use HasPublicId;

    public const string WEB = 'web';

    /** @var array<string, mixed> */
    protected $attributes = ['source' => self::WEB];

    /** Tagihan dan tanggalnya diatur oleh store, bukan oleh aplikasi ini. */
    public function isFromStore(): bool
    {
        return $this->source !== self::WEB;
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    /** @return BelongsTo<SubscriptionPlan, $this> */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'subscription_plan_id');
    }

    /** @return HasMany<SubscriptionEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(SubscriptionEvent::class)->orderBy('id');
    }

    /**
     * Periode yang mencakup saat ini. Tanggalnya yang menentukan, jadi jawabannya
     * benar walau scheduler belum sempat memperbarui statusnya.
     *
     * @param  Builder<$this>  $query
     */
    public function scopeCovering(Builder $query): void
    {
        $query->whereIn('status', [SubscriptionStatus::Pending, ...SubscriptionStatus::running()])
            ->where('starts_at', '<=', now())->where('ends_at', '>', now());
    }

    /**
     * Sudah dibayar dan belum mulai.
     *
     * @param  Builder<$this>  $query
     */
    public function scopeUpcoming(Builder $query): void
    {
        $query->where('status', SubscriptionStatus::Pending)->where('starts_at', '>', now())->orderBy('starts_at');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => SubscriptionStatus::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'canceled_at' => 'datetime',
        ];
    }
}
