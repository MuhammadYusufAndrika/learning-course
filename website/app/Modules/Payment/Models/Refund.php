<?php

namespace App\Modules\Payment\Models;

use App\Models\User;
use App\Modules\Payment\Enums\RefundStatus;
use App\Support\HasPublicId;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property RefundStatus $status
 * @property int $amount
 * @property bool $is_manual
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable|null $processed_at
 */
#[Unguarded]
class Refund extends Model
{
    use HasPublicId;

    /** @return BelongsTo<PaymentTransaction, $this> */
    public function transaction(): BelongsTo
    {
        return $this->belongsTo(PaymentTransaction::class, 'payment_transaction_id');
    }

    /** @return BelongsTo<User, $this> */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by')->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by')->withTrashed();
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['status' => RefundStatus::class, 'is_manual' => 'boolean', 'processed_at' => 'datetime'];
    }
}
