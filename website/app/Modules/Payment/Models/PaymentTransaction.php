<?php

namespace App\Modules\Payment\Models;

use App\Models\User;
use App\Modules\Payment\Enums\PaymentProblem;
use App\Modules\Payment\Enums\PaymentStatus;
use App\Modules\Payment\Enums\RefundStatus;
use App\Modules\Subscription\Enums\PurchaseKind;
use App\Support\HasPublicId;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property PurchaseKind $kind
 * @property PaymentStatus $status
 * @property PaymentProblem|null $problem
 * @property int $amount
 * @property int $refunded_amount
 * @property CarbonImmutable $expires_at
 * @property CarbonImmutable|null $paid_at
 * @property CarbonImmutable $created_at
 */
#[Unguarded]
class PaymentTransaction extends Model
{
    use HasPublicId;

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    /** @return HasMany<Refund, $this> */
    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class)->orderBy('id');
    }

    /** @return HasMany<PaymentWebhookEvent, $this> */
    public function webhookEvents(): HasMany
    {
        return $this->hasMany(PaymentWebhookEvent::class, 'order_id', 'order_id')->orderBy('id');
    }

    /** Masih bisa dibayar lewat halaman pembayaran yang sama. */
    public function isPayable(): bool
    {
        return $this->status === PaymentStatus::Pending && $this->checkout_url !== null && $this->expires_at->isFuture();
    }

    /** Jumlah yang belum dikembalikan dan belum diajukan untuk dikembalikan. */
    public function refundable(): int
    {
        return $this->status->isPaid()
            ? max(0, $this->amount - (int) $this->refunds()->whereIn('status', RefundStatus::counted())->sum('amount'))
            : 0;
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'kind' => PurchaseKind::class,
            'status' => PaymentStatus::class,
            'problem' => PaymentProblem::class,
            'expires_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }
}
