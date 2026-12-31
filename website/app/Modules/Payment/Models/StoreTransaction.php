<?php

namespace App\Modules\Payment\Models;

use App\Models\User;
use App\Modules\Payment\Enums\StoreState;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu purchase token dari store. Perpanjangan memakai token yang sama, pergantian paket membuat yang baru.
 *
 * @property StoreState $state
 * @property CarbonImmutable|null $expires_at
 * @property CarbonImmutable|null $acknowledged_at
 * @property CarbonImmutable $checked_at
 * @property bool $is_renewing
 * @property bool $is_test
 * @property string|null $problem `conflict` jika uangnya dibiarkan kembali karena paket lain sedang berjalan
 */
#[Unguarded]
#[Hidden(['purchase_token', 'raw'])]
class StoreTransaction extends Model
{
    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    /** @return BelongsTo<StoreProduct, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(StoreProduct::class, 'store_product_id');
    }

    public static function hash(string $token): string
    {
        return hash('sha256', $token);
    }

    public static function forToken(string $store, string $token): ?self
    {
        return self::where('store', $store)->where('purchase_token_hash', self::hash($token))->first();
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'purchase_token' => 'encrypted',
            'state' => StoreState::class,
            'expires_at' => 'datetime',
            'is_renewing' => 'boolean',
            'is_test' => 'boolean',
            'acknowledged_at' => 'datetime',
            'checked_at' => 'datetime',
            'raw' => 'array',
        ];
    }
}
